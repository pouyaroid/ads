<?php

namespace Tests\Feature;

use App\Models\AdCampaign;
use App\Models\DepositRequest;
use App\Models\TelegramUser;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AdminDeskTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.telegram.bot_token' => 'fake-token', 'services.telegram.admin_id' => '111']);
    }

    private function auth(int $user = 111, int $age = 0): array
    {
        $fields = ['auth_date' => time() - $age, 'user' => json_encode(['id' => $user])];
        $fields['hash'] = hash_hmac('sha256', 'auth_date='.$fields['auth_date']."\nuser=".$fields['user'], hash_hmac('sha256', 'fake-token', 'WebAppData', true));

        return ['X-Telegram-Init-Data' => http_build_query($fields)];
    }

    public function test_admin_only(): void
    {
        foreach (['dashboard', 'campaigns', 'detail', 'people', 'money', 'reports', 'deposits', 'saveDeposits', 'save', 'open', 'delete'] as $path) {
            $this->postJson('/api/admin-desk/'.$path, [], $this->auth(222))->assertForbidden();
        }
        $this->postJson('/api/admin-desk/dashboard')->assertForbidden();
        $this->postJson('/api/admin-desk/dashboard', [], $this->auth(111, 4000))->assertForbidden();
        $this->postJson('/api/admin-desk/dashboard', [], ['X-Telegram-Init-Data' => 'user=111&hash=fake'])->assertForbidden();
    }

    private function campaign(int $id, string $status): AdCampaign
    {
        $u = TelegramUser::firstOrCreate(['telegram_id' => $id], ['first_name' => 'پویا', 'phone' => '0999']);
        $c = AdCampaign::create(['telegram_user_id' => $u->id, 'title' => 'test', 'target_type' => 'bot', 'ad_text' => 'متن', 'destination_url' => '@example', 'budget' => 1000, 'status' => $status]);
        $c->targets()->create(['target_type' => 'bot', 'target_username' => '@bot']);
        $w = Wallet::firstOrCreate(['telegram_user_id' => $u->id], ['balance' => 10]);
        if ($status !== 'draft') {
            foreach (['campaign' => 1000, 'refund' => 200] as $t => $amount) {
                WalletTransaction::create(['wallet_id' => $w->id, 'telegram_user_id' => $u->id, 'ad_campaign_id' => $c->id, 'type' => $t, 'amount' => $amount, 'balance_before' => 1000, 'balance_after' => 0]);
            }
        }

        return $c;
    }

    public function test_drafts_and_reports(): void
    {
        $c = $this->campaign(222, 'active');
        $d = $this->campaign(333, 'draft');
        $e = $this->campaign(444, 'draft');
        $this->campaign(111, 'completed');
        $this->campaign(222, 'pending');
        $this->withHeaders($this->auth());
        $url = '/api/admin-desk/';
        $this->postJson($url.'dashboard')->assertOk()->assertJsonPath('sales', 800)->assertJsonPath('drafts.0.id', $e->id)->assertJsonPath('drafts.0.user.telegram_id', 444);
        $this->postJson($url.'detail', ['id' => $d->id])->assertOk()->assertJsonPath('phone', '0999')->assertJsonPath('targets.0.target_username', '@bot');
        $this->postJson($url.'campaigns', ['selling' => true, 'q' => '222', 'type' => 'bot', 'media' => 'text', 'min' => 700])->assertOk()->assertJsonPath('total', 1);
        $this->postJson($url.'campaigns', ['status' => 'draft'])->assertOk()->assertJsonPath('total', 2);
        $this->postJson($url.'people', ['q' => '444'])->assertOk()->assertJsonPath('total', 1);
        $this->postJson($url.'money', ['type' => 'refund'])->assertOk()->assertJsonPath('total', 3);
        $v = ['name' => 'فروش', 'supply' => 250, 'ads' => 50, 'other' => 10, 'expected' => 800];
        $this->postJson($url.'save', $v + ['ids' => [$d->id]])->assertStatus(409);
        $this->postJson($url.'save', $v + ['ids' => [$c->id, $c->id]])->assertStatus(422);
        $id = $this->postJson($url.'save', $v + ['ids' => [$c->id]])->assertOk()->assertJsonPath('profit', 490)->json('id');
        $c->update(['status' => 'rejected']);
        $this->postJson($url.'open', ['id' => $id])->assertOk()->assertJsonPath('sales', 800);
        $this->postJson($url.'delete', ['id' => $id])->assertOk();
        $this->postJson($url.'reports')->assertJsonPath('total', 0);
    }

    public function test_deposit_reports_are_separate_and_only_count_confirmed_credits(): void
    {
        $this->campaign(222, 'active');
        $w = Wallet::firstOrFail();
        $ids = [];
        foreach (['approved', 'approved', 'pending', 'rejected'] as $i => $status) {
            $d = DepositRequest::create(['telegram_user_id' => $w->telegram_user_id, 'tracking_code' => 'PAY-'.$i, 'amount' => 1000, 'status' => $status]);
            $ids[] = WalletTransaction::create(['wallet_id' => $w->id, 'telegram_user_id' => $w->telegram_user_id, 'deposit_request_id' => $d->id, 'type' => 'deposit', 'amount' => 1000, 'balance_before' => 0, 'balance_after' => 1000])->id;
        }
        $this->withHeaders($this->auth());
        $url = '/api/admin-desk/';
        $this->postJson($url.'deposits')->assertOk()->assertJsonPath('sum', 2000)->assertJsonPath('total', 2);
        $this->postJson($url.'dashboard')->assertJsonPath('deposits', 2000)->assertJsonPath('sales', 800);
        $this->postJson($url.'deposits', ['q' => 'PAY-1', 'min' => 900, 'all' => true])->assertJsonCount(1, 'data')->assertJsonPath('data.0.tracking', 'PAY-1');
        $v = ['name' => 'test', 'expected' => 2000];
        $this->postJson($url.'saveDeposits', $v + ['ids' => [$ids[0], $ids[0]]])->assertStatus(422);
        $this->postJson($url.'saveDeposits', $v + ['ids' => [$ids[0], $ids[2]]])->assertStatus(409);
        $this->postJson($url.'saveDeposits', $v + ['ids' => [1, 2]])->assertStatus(409);
        $id = $this->postJson($url.'saveDeposits', $v + ['ids' => array_slice($ids, 0, 2)])->assertOk()->assertJsonPath('payers', 1)->json('id');
        WalletTransaction::whereKey($ids[0])->delete();
        $this->postJson($url.'open', ['id' => $id])->assertJsonPath('kind','deposits')->assertJsonPath('total',2000);
    }
}
