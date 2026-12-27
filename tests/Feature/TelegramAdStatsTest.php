<?php

namespace Tests\Feature;

use App\Models\AdCampaign;
use App\Models\TelegramAdsAd;
use App\Models\TelegramUser;
use App\Services\TelegramAdStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class TelegramAdStatsTest extends TestCase
{
    use RefreshDatabase;

    private bool $broken = false;

    private AdCampaign $campaign;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now('UTC')->startOfDay()->addMinutes(15));
        config(['services.telegram_ads.token' => 'test', 'services.telegram.admin_id' => '111', 'services.telegram.bot_token' => 'fake']);
        $u = TelegramUser::create(['telegram_id' => 222]);
        $this->campaign = AdCampaign::create(['telegram_user_id' => $u->id, 'title' => 'test', 'target_type' => 'channel', 'destination_url' => 'https://t.me/demo_bot', 'ad_text' => 'متن', 'status' => 'active']);
        $ad = TelegramAdsAd::create(['ad_campaign_id' => $this->campaign->id, 'telegram_ad_id' => '77', 'placement' => 'channel_post', 'status' => 'stopped']);
        $ad->created_at = now()->subDays(4);
        $ad->save();
        Http::preventStrayRequests();
        Http::fake(function ($request) {
            $rows = [];
            $step = $request['interval'];
            $sample = [[377, 3, 1], [3233, 36, 12], [1262, 14, 3], [1048, 9, 3]];
            for ($t = $request['from_time']; $t < $request['to_time']; $t += $step) {
                [$v,$c,$a] = $step === 86400 ? ($sample[count($rows)] ?? [0, 0, 0]) : [0, 0, 0];
                $rows[] = ['from_time' => $t, 'to_time' => $t + $step, 'views' => $v, 'clicks' => $c, 'actions' => $a, 'spent_budget' => 'excluded'];
            }
            if ($this->broken && $step === 300) {
                array_pop($rows);
            }

            return Http::response(['ok' => true, 'result' => $rows]);
        });
    }

    private function auth(): array
    {
        $fields = ['auth_date' => time(), 'user' => '{"id":111}'];
        $fields['hash'] = hash_hmac('sha256', 'auth_date='.$fields['auth_date']."\nuser=".$fields['user'], hash_hmac('sha256', 'fake', 'WebAppData', true));

        return ['X-Telegram-Init-Data' => http_build_query($fields)];
    }

    public function test_totals_are_private_and_replaced_on_repeat(): void
    {
        $id = $this->campaign->id;
        for ($i = 0; $i < 2; $i++) {
            $this->artisan('ads:sync-stats', ['--campaign' => $id])->assertSuccessful();
        }
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/getAdStats') && $r['ad_id'] === 77);
        $this->assertDatabaseCount('telegram_ad_days', 5);
        $this->withSession(['telegram_user_id' => $this->campaign->telegram_user_id])->postJson('/api/telegram/mini-app/campaigns/list')->assertOk()
            ->assertJsonPath('campaigns.0.report.views', 5920)->assertJsonPath('campaigns.0.report.clicks', 62)->assertJsonPath('campaigns.0.report.actions', 19)
            ->assertJsonPath('campaigns.0.report.ctr', 1.05)->assertJsonPath('campaigns.0.report.cvr', 30.65)
            ->assertJsonPath('campaigns.0.report.label', 'استارت ربات')->assertJsonPath('campaigns.0.report.days.4.ctr', null)
            ->assertDontSee('spent_budget')->assertDontSee('excluded');
        $other = TelegramUser::create(['telegram_id' => 333]);
        $this->withSession(['telegram_user_id' => $other->id])->postJson('/api/telegram/mini-app/campaigns/list')->assertJsonCount(0, 'campaigns');
        $this->assertSame('active', $this->campaign->fresh()->status);
        Http::assertSentCount(4);
    }

    public function test_admin_refresh_and_override(): void
    {
        $id = $this->campaign->id;
        $this->postJson('/api/admin-desk/syncStats', ['id' => $id])->assertForbidden();
        $this->postJson('/api/admin-desk/statDestination', ['id' => $id, 'kind' => 'channel'])->assertForbidden();
        $this->postJson('/api/admin-desk/syncStats', ['id' => $id], $this->auth())->assertOk()->assertJsonPath('campaign.report.views', 5920);
        $this->postJson('/api/admin-desk/statDestination', ['id' => $id, 'kind' => 'channel'], $this->auth())->assertOk()->assertJsonPath('report.label', 'عضویت کانال');
    }

    public function test_partial_response_preserves_previous_data_and_manual_link(): void
    {
        $id = $this->campaign->id;
        $this->campaign->report()->create(['views' => 10, 'clicks' => 1, 'actions' => 1, 'telegram_ads_live_url' => 'https://example.test/']);
        $s = app(TelegramAdStats::class);
        $this->assertSame('waiting', $s->reports([$this->campaign])[$id]['source']);
        $this->assertSame('ok', $s->sync($id));
        $before = DB::table('telegram_ad_days')->get()->toJson();
        $this->broken = true;
        $this->assertStringStartsWith('failed', $s->sync($id, true));
        $this->assertSame($before, DB::table('telegram_ad_days')->get()->toJson());
        $this->assertSame('https://example.test/', $s->reports([$this->campaign])[$id]['telegram_ads_live_url']);
        $this->assertSame(10, $this->campaign->report->views);
    }

    public function test_schedule_filters_and_final_pass(): void
    {
        $this->campaign->update(['status' => 'pending']);
        $this->artisan('ads:sync-stats')->assertSuccessful();
        Http::assertNothingSent();
        $this->campaign->update(['status' => 'completed']);
        $this->artisan('ads:sync-stats')->assertSuccessful();
        $this->artisan('ads:sync-stats')->assertSuccessful();
        Http::assertSentCount(2);
        $this->travel(25)->hours();
        $this->artisan('ads:sync-stats')->assertSuccessful();
        Http::assertSentCount(4);
        $this->travel(25)->hours();
        $this->artisan('ads:sync-stats')->assertSuccessful();
        Http::assertSentCount(4);
    }

    public function test_admin_switches_sources_without_data_loss(): void
    {
        $id = $this->campaign->id;
        $this->campaign->report()->create(['views' => 10, 'clicks' => 2, 'actions' => 1, 'cvr' => 50, 'telegram_ads_live_url' => 'https://example.test/']);
        $api = '/api/admin-desk/reportMode';
        $this->postJson($api, ['id' => $id, 'mode' => 'manual'])->assertForbidden();
        $this->postJson($api, ['id' => $id, 'mode' => 'other'], $this->auth())->assertStatus(422);
        $this->postJson('/api/admin-desk/detail', ['id' => $id], $this->auth())->assertJsonPath('report.mode', 'auto')->assertJsonPath('report.source', 'waiting');
        $set = fn ($mode) => $this->postJson($api, ['id' => $id, 'mode' => $mode], $this->auth())->assertOk()->assertJsonPath('report.mode', $mode);
        $set('manual')->assertJsonPath('report.views', 10)->assertJsonPath('report.cvr', 50)->assertJsonPath('report.can_sync', false);
        $s = app(TelegramAdStats::class);
        $this->assertSame('manual', $s->sync($id, true));
        $this->artisan('ads:sync-stats')->assertSuccessful();
        Http::assertNothingSent();
        $set('hybrid')->assertJsonPath('report.source', 'manual');
        $this->assertSame('ok', $s->sync($id));
        $set('hybrid')->assertJsonPath('report.source', 'api')->assertJsonPath('report.views', 5920);
        $this->broken = true;
        $this->assertStringStartsWith('failed', $s->sync($id, true));
        $set('hybrid')->assertJsonPath('report.source', 'manual')->assertJsonPath('report.days', []);
        $set('auto')->assertJsonPath('report.source', 'api')->assertJsonPath('report.views', 5920);
        $set('manual')->assertJsonPath('report.views', 10)->assertJsonPath('report.telegram_ads_live_url', 'https://example.test/');
        $this->assertDatabaseCount('telegram_ad_days', 5);
        $this->assertSame('active', $this->campaign->fresh()->status);
    }

    public function test_live_link_is_not_a_manual_report_and_zero_is_valid(): void
    {
        $id = $this->campaign->id;
        $this->campaign->report()->create(['telegram_ads_live_url' => 'https://example.test/']);
        DB::table('telegram_ad_syncs')->insert(['campaign_id' => $id, 'report_mode' => 'hybrid']);
        $s = app(TelegramAdStats::class);
        $this->assertSame('waiting', $s->reports([$this->campaign])[$id]['source']);
        DB::table('telegram_ad_syncs')->update(['manual_saved_at' => now()]);
        $this->assertSame('manual', $s->reports([$this->campaign])[$id]['source']);
        $this->assertSame('ok', $s->sync($id));
        DB::table('telegram_ad_days')->update(['views' => 0, 'clicks' => 0, 'actions' => 0]);
        $this->assertSame('api', $s->reports([$this->campaign])[$id]['source']);
    }

    public function test_active_and_approved_schedule(): void
    {
        $s = app(TelegramAdStats::class);
        $id = $this->campaign->id;
        $this->assertSame('ok', $s->sync($id));
        $this->travel(4)->minutes();
        $this->assertSame('skipped', $s->sync($id));
        $this->travel(1)->minutes();
        $this->assertSame('ok', $s->sync($id));
        $this->campaign->update(['status' => 'approved']);
        $this->assertSame('ok', $s->sync($id));
        $this->travel(5)->minutes();
        $this->assertSame('skipped', $s->sync($id));
        $this->travel(5)->minutes();
        $this->assertSame('ok',$s->sync($id));
    }
}
