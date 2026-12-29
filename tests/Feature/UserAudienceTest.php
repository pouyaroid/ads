<?php

namespace Tests\Feature;

use App\Models\AdCampaign;
use App\Models\PaymentSetting;
use App\Models\TelegramUser;
use App\Models\Wallet;
use App\Services\TelegramAdsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class UserAudienceTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/api/telegram/mini-app/campaigns';

    private const BODY = ['target_type' => 'users', 'title' => 'تبلیغ تست', 'ad_text' => 'متن تست', 'destination_url' => '@testbot', 'targets' => ['@firstChannel', '@secondChannel'], 'audience' => ['country_codes' => ['DE', 'FR', 'GB', 'US', 'TR', 'FI', 'CA'], 'language_codes' => ['fa', 'en'], 'device' => 'all']];

    private TelegramUser $user;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['services.telegram_ads.token' => 'test', 'services.telegram.bot_token' => 'test', 'services.telegram.admin_id' => null]);
        $this->user = TelegramUser::create(['telegram_id' => 9981]);
        $this->withSession(['telegram_user_id' => $this->user->id]);
    }

    public function test_draft_roundtrip_and_paused_users_payload(): void
    {
        $id = $this->postJson(self::API, self::BODY)->assertCreated()->json('campaign.id');
        $this->postJson(self::API.'/show', ['campaign_id' => $id])->assertOk()->assertJsonPath('campaign.audience', self::BODY['audience']);
        $service = app(TelegramAdsService::class);
        $this->assertArrayNotHasKey('device', $service->buildCreateAdPayload(AdCampaign::findOrFail($id))['target']);
        $body = self::BODY + ['campaign_id' => $id];
        $body['audience'] = ['country_codes' => ['FI'], 'language_codes' => ['fa'], 'device' => 'android'];
        $this->postJson(self::API.'/update', $body)->assertOk();
        $payload = $service->buildCreateAdPayload(AdCampaign::findOrFail($id));
        Http::fake(['*/createAd' => Http::response(['ok' => true, 'result' => ['ad_id' => 99]])]);
        $this->assertSame(99, $service->request('createAd', $payload, 'ads-bama-campaign-'.$id)['ad_id']);
        Http::assertSent(fn ($r) => $r['placement'] === 'channel_post' && $r['is_paused'] === true && $r['target'] === ['type' => 'users', 'channel_ids' => ['@firstchannel', '@secondchannel']] + $body['audience'] && $r['promote_url'] === 'https://t.me/testbot');
        $this->withSession(['telegram_user_id' => TelegramUser::create(['telegram_id' => 9982])->id]);
        $this->postJson(self::API.'/update', $body)->assertNotFound();
    }

    public function test_invalid_audience_and_missing_channels_are_rejected(): void
    {
        $body = self::BODY;
        $body['audience'] = ['country_codes' => ['NL'], 'language_codes' => ['de'], 'device' => 'windows', 'by_phone' => true];
        $body['targets'] = [];
        $this->postJson(self::API, $body)->assertUnprocessable()->assertJsonValidationErrors(['targets', 'audience', 'audience.country_codes.0', 'audience.language_codes.0', 'audience.device']);
        $body['audience'] = ['country_codes' => [], 'language_codes' => [], 'device' => 'all'];
        $body['targets'] = ['@firstchannel', '@FIRSTCHANNEL'];
        $this->postJson(self::API, $body)->assertJsonValidationErrors(['targets.0', 'audience.country_codes', 'audience.language_codes']);
        $this->assertDatabaseCount('ad_campaigns', 0);
    }

    public function test_photo_is_uploaded_then_can_be_removed(): void
    {
        Storage::fake('public');
        Http::fake(['*/uploadAdPhoto' => Http::response(['ok' => true, 'result' => ['photo_id' => 'test-photo']])]);
        $this->post(self::API, self::BODY + ['image' => UploadedFile::fake()->image('tiny.png', 300, 180)], ['Accept' => 'application/json'])->assertJsonValidationErrors('image');
        $id = $this->post(self::API, self::BODY + ['image' => UploadedFile::fake()->image('cover.png', 640, 360)], ['Accept' => 'application/json'])->assertCreated()->json('campaign.id');
        $ad = AdCampaign::findOrFail($id);
        $this->assertSame('test-photo', app(TelegramAdsService::class)->buildCreateAdPayload($ad)['photo_id']);
        $this->postJson(self::API.'/update', self::BODY + ['campaign_id' => $id, 'remove_image' => true])->assertOk();
        Storage::disk('public')->assertMissing($ad->image_path);
        $this->assertNull($ad->refresh()->image_path);
    }

    public function test_dynamic_minimum_and_single_wallet_debit(): void
    {
        PaymentSetting::create(['card_number' => '1111111111111111', 'card_holder' => 'Test', 'minimum_amount' => 701000, 'is_active' => true]);
        $wallet = Wallet::create(['telegram_user_id' => $this->user->id, 'balance' => 1500000, 'reserved_balance' => 0]);
        $id = $this->postJson(self::API, self::BODY)->assertCreated()->json('campaign.id');
        $this->postJson(self::API.'/publish', ['campaign_id' => $id, 'budget' => 700000])->assertUnprocessable()->assertJsonPath('minimum_amount', 701000);
        foreach ([1, 2] as $attempt) {
            $this->postJson(self::API.'/publish', ['campaign_id' => $id, 'budget' => 701000])->assertSuccessful();
        }
        $this->assertSame(799000, $wallet->fresh()->balance);
        $this->assertDatabaseCount('wallet_transactions', 1);
    }

    public function test_channel_ad_keeps_its_original_targeting(): void
    {
        $body = self::BODY;
        unset($body['audience']);
        $body['target_type'] = 'channel';
        $id = $this->postJson(self::API, $body)->assertCreated()->json('campaign.id');
        $this->assertSame(['type' => 'channels', 'channel_ids' => ['@firstchannel', '@secondchannel']], app(TelegramAdsService::class)->buildCreateAdPayload(AdCampaign::findOrFail($id))['target']);
    }

    public function test_admin_registers_once_and_only_after_approval(): void
    {
        config(['services.telegram.admin_id' => '8888', 'services.telegram.webhook_secret' => 'test-secret']);
        $id = $this->postJson(self::API, self::BODY)->assertCreated()->json('campaign.id');
        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'test-secret');
        Http::fake(['*/createAd' => Http::response(['ok' => true, 'result' => ['ad_id' => 911, 'status' => 'stopped']]), 'https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => true])]);
        $click = fn ($user, $seq) => $this->postJson('/api/telegram/webhook', ['update_id' => $seq, 'callback_query' => ['id' => (string) $seq, 'from' => ['id' => $user], 'message' => ['message_id' => 55, 'chat' => ['id' => $user, 'type' => 'private']], 'data' => 'telegram_ads_register_'.$id]])->assertOk();
        $click(8888, 1);
        AdCampaign::findOrFail($id)->update(['status' => 'approved']);
        $click(1000, 2);
        Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/createAd'));
        $click(8888, 3);
        $click(8888, 4);
        $this->assertDatabaseHas('telegram_ads_ads', ['ad_campaign_id' => $id, 'telegram_ad_id' => '911', 'status' => 'stopped']);
        $this->assertCount(1, Http::recorded(fn ($r) => str_ends_with($r->url(), '/createAd') && $r['target']['type'] === 'users' && $r['is_paused'] === true));
    }
}
