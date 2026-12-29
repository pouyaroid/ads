<?php

namespace Tests\Feature;

use App\Models\AdCampaign;
use App\Models\DepositRequest;
use App\Models\PaymentSetting;
use App\Models\TelegramUser;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\CheckoutAlerts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class CampaignCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/api/telegram/mini-app/';

    private AdCampaign $c;

    private Wallet $w;

    private TelegramUser $user;

    private string $tracking;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Storage::fake('local');
        Storage::fake('public');
        config(['services.telegram.bot_token' => 'fake', 'services.telegram.webhook_secret' => 'private', 'services.telegram.admin_id' => '456']);
        PaymentSetting::create(['card_number' => '1111222233334444', 'card_holder' => 'Test', 'minimum_amount' => 500000, 'is_active' => true]);
        $this->user = TelegramUser::create(['telegram_id' => 1234, 'username' => 'user']);
        $this->withSession(['telegram_user_id' => $this->user->id]);
        $this->w = Wallet::create(['telegram_user_id' => $this->user->id, 'balance' => 450000, 'reserved_balance' => 0]);
        $this->c = AdCampaign::create(['telegram_user_id' => $this->user->id, 'target_type' => 'channel', 'title' => 'Test', 'ad_text' => 'متن', 'destination_url' => '@example', 'status' => 'draft']);
        $this->c->targets()->create(['target_username' => '@target', 'target_type' => 'channel']);
    }

    private function fakeTelegram(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 55, 'document' => ['file_id' => 'image-1']]])]);
    }

    private function start(int $expected = 50000): string
    {
        return $this->tracking = $this->postJson(self::BASE.'checkout/open', ['campaign_id' => $this->c->id, 'expected' => $expected, 'budget' => 500000, 'tariff' => 500000])->assertOk()->assertJsonPath('amount', $expected)->json('tracking');
    }

    private function incoming(array $fields, int $user = 1234)
    {
        return $this->postJson('/api/telegram/webhook', ['message' => $fields + ['from' => ['id' => $user], 'chat' => ['id' => $user, 'type' => 'private'], 'message_id' => 123]], ['X-Telegram-Bot-Api-Secret-Token' => 'private']);
    }

    private function upload(int $size = 40, int $sender = 1234)
    {
        if ($sender === 1234 && $this->c->refresh()->status === 'awaiting_payment') {
            $this->postJson(self::BASE.'checkout/prompt', ['campaign_id' => $this->c->id, 'tracking' => $this->tracking])->assertOk();
        }

        return $this->incoming(['reply_to_message' => ['message_id' => 55, 'from' => ['is_bot' => true], 'text' => '🧾 '.$this->tracking], 'photo' => [['file_id' => 'image-1', 'file_unique_id' => 'unique-'.$size]]], $sender);
    }

    private function click(string $data, int $id = 456, string $secret = 'private', string $chat = 'private')
    {
        return $this->postJson('/api/telegram/webhook', ['callback_query' => ['data' => $data, 'id' => 'c1', 'from' => ['id' => $id], 'message' => ['message_id' => 15, 'chat' => ['id' => $id, 'type' => $chat]]]], ['X-Telegram-Bot-Api-Secret-Token' => $secret]);
    }

    private function decision(string $action): string
    {
        return 'cp_'.$action.'_'.DepositRequest::where('tracking_code', $this->tracking)->firstOrFail()->id;
    }

    public static function kinds(): array
    {
        return [['bot'], ['users'], ['channel'], ['search']];
    }

    #[DataProvider('kinds')]
    public function test_direct_payment_is_atomic_and_repeated_actions_do_not_charge_twice(string $kind): void
    {
        $this->fakeTelegram();
        $this->c->update(['target_type' => $kind]);
        $code = $this->start();
        $this->assertSame($code, $this->start());
        $this->assertDatabaseCount('deposit_requests', 1);
        $this->assertSame('awaiting_payment', $this->c->refresh()->status);
        $this->postJson(self::BASE.'checkout/resume', ['campaign_id' => $this->c->id])->assertJsonPath('tracking', $code);
        $this->postJson(self::BASE.'campaigns/publish', ['campaign_id' => $this->c->id, 'budget' => 500000])->assertUnprocessable();
        $this->upload()->assertOk();
        $this->upload()->assertOk();
        $this->postJson(self::BASE.'checkout/cancel', ['campaign_id' => $this->c->id, 'tracking' => $code])->assertConflict();
        $this->assertDatabaseCount('wallet_transactions', 0);
        $this->assertSame('awaiting_payment_approval', $this->c->refresh()->status);
        $this->postJson(self::BASE.'campaigns/list', ['status' => 'awaiting_payment_approval'])->assertOk()->assertJsonPath('campaigns.0.id', $this->c->id);
        $approve = 'campaign_approve_'.$this->c->id.'_cp_'.DepositRequest::first()->id;
        $this->click($approve)->assertOk();
        $this->assertSame('awaiting_payment_approval', $this->c->refresh()->status);
        $this->click($this->decision('pay'))->assertOk();
        $this->click($this->decision('pay'))->assertOk();
        $this->click($this->decision('reject'))->assertOk();
        $this->assertSame('pending', $this->c->refresh()->status);
        $this->assertSame(0, $this->w->refresh()->balance);
        $this->assertDatabaseCount('wallet_transactions', 2);
        $this->assertDatabaseHas('wallet_transactions', ['type' => 'deposit', 'amount' => 50000, 'balance_before' => 450000, 'balance_after' => 500000, 'ad_campaign_id' => null]);
        $this->assertDatabaseHas('wallet_transactions', ['type' => 'campaign', 'amount' => 500000, 'balance_after' => 0, 'ad_campaign_id' => $this->c->id]);
        $this->assertDatabaseHas('deposit_requests', ['tracking_code' => $code, 'status' => 'approved']);
        $this->assertEmpty(Storage::disk('local')->allFiles());
        Http::assertNotSent(fn ($r) => str_contains($r['reply_markup'] ?? '', 'telegram_ads_register_'));
        $this->click($approve)->assertOk();
        $this->assertSame('approved', $this->c->refresh()->status);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/editMessageText') && str_contains($r['reply_markup'] ?? '', 'telegram_ads_register_'.$this->c->id));
        $this->click('campaign_active_'.$this->c->id)->assertOk();
        $this->assertSame('active', $this->c->refresh()->status);
        $this->click('campaign_completed_'.$this->c->id)->assertOk();
        $this->assertSame('completed', $this->c->refresh()->status);
        Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/createAd'));
    }

    public function test_pending_campaign_rejection_refunds_once_even_for_old_receipt_buttons(): void
    {
        $this->fakeTelegram();
        $this->start();
        $this->upload()->assertOk();
        $this->click($this->decision('both'))->assertOk();
        $this->assertSame('pending', $this->c->refresh()->status);
        $reject = 'campaign_reject_'.$this->c->id.'_cp_'.DepositRequest::first()->id;
        $this->click($reject)->assertOk();
        $this->click($reject)->assertOk();
        $this->assertSame('rejected', $this->c->refresh()->status);
        $this->assertSame(500000, $this->w->refresh()->balance);
        $this->assertDatabaseCount('wallet_transactions', 3);
    }

    public function test_prompt_requires_owner_and_handles_telegram_failure(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => false], 403)]);
        $code = $this->start();
        $data = ['campaign_id' => $this->c->id, 'tracking' => $code];
        $this->postJson(self::BASE.'checkout/prompt', $data)->assertUnprocessable();
        $this->assertSame('awaiting_payment', $this->c->refresh()->status);
        $other = TelegramUser::create(['telegram_id' => 5678]);
        $this->withSession(['telegram_user_id' => $other->id]);
        $this->postJson(self::BASE.'checkout/prompt', $data)->assertNotFound();
        Http::assertSentCount(1);
    }

    public function test_only_credit_leaves_editable_unpaid_draft(): void
    {
        $this->fakeTelegram();
        $this->start();
        $this->upload()->assertOk();
        $this->click($this->decision('credit'))->assertOk();
        $this->assertSame('draft', $this->c->refresh()->status);
        $this->assertSame(500000, $this->w->refresh()->balance);
        $this->assertDatabaseCount('wallet_transactions', 1);
        $this->postJson(self::BASE.'campaigns/publish', ['campaign_id' => $this->c->id, 'budget' => 500000])->assertSuccessful();
        $this->assertSame('pending', $this->c->refresh()->status);
        $this->click('campaign_reject_'.$this->c->id)->assertOk();
        $this->assertSame(500000, $this->w->refresh()->balance);
    }

    public function test_balance_spent_while_waiting_and_second_payment(): void
    {
        $this->fakeTelegram();
        $this->start();
        $this->upload()->assertOk();
        $this->w->update(['balance' => 100000]);
        $this->click($this->decision('pay'))->assertOk();
        $this->assertSame(150000, $this->w->refresh()->balance);
        $this->assertSame('draft', $this->c->refresh()->status);
        $this->assertDatabaseHas('campaign_payments', ['outcome' => 'short']);
        $this->start(350000);
        $this->upload()->assertOk();
        $this->assertSame('awaiting_payment', $this->c->refresh()->status);
        $this->upload(55)->assertOk();
        $this->click($this->decision('pay'))->assertOk();
        $this->assertSame(0, $this->w->refresh()->balance);
        $this->assertDatabaseCount('wallet_transactions', 3);
    }

    public function test_rejection_cancel_and_resubmit(): void
    {
        $this->fakeTelegram();
        $code = $this->start();
        $this->postJson(self::BASE.'checkout/cancel', ['campaign_id' => $this->c->id, 'tracking' => $code])->assertOk();
        $this->assertSame('draft', $this->c->refresh()->status);
        $this->assertNotSame($code, $this->start());
        $this->upload()->assertOk();
        $old = $this->decision('pay');
        $this->click($this->decision('reject'))->assertOk();
        $this->assertSame(450000, $this->w->refresh()->balance);
        $this->assertDatabaseCount('wallet_transactions', 0);
        $this->start();
        $this->upload(48)->assertOk();
        $this->click($old)->assertOk();
        $this->assertSame('awaiting_payment_approval', $this->c->refresh()->status);
    }

    public function test_owner_and_admin_guards(): void
    {
        $this->fakeTelegram();
        $this->start();
        $other = TelegramUser::create(['telegram_id' => 5678]);
        $this->withSession(['telegram_user_id' => $other->id]);
        $this->postJson(self::BASE.'checkout/resume', ['campaign_id' => $this->c->id])->assertNotFound();
        $this->upload(40, 5678)->assertOk();
        $this->assertSame('awaiting_payment', $this->c->refresh()->status);
        $this->withSession(['telegram_user_id' => $this->user->id]);
        $this->upload()->assertOk();
        $data = $this->decision('pay');
        $this->click($data, 456, 'invalid')->assertUnauthorized();
        $this->click($data, 5678)->assertOk();
        $this->click($data, 456, 'private', 'group')->assertOk();
        $this->click('deposit_approve_'.DepositRequest::first()->id)->assertOk();
        $this->assertDatabaseCount('wallet_transactions', 0);
    }

    public function test_shortfall_and_base_price_are_computed_on_server(): void
    {
        $this->postJson(self::BASE.'deposit', ['amount' => 50000])->assertUnprocessable();
        $v = ['campaign_id' => $this->c->id, 'budget' => 500000, 'expected' => 55, 'tariff' => 500000];
        $this->postJson(self::BASE.'checkout/open', $v)->assertJsonPath('changed', true);
        $v['expected'] = 50000;
        $v['tariff'] = 900000;
        $this->postJson(self::BASE.'checkout/open', $v)->assertJsonPath('changed', true);
        $v['budget'] = 450001;
        $this->postJson(self::BASE.'checkout/open', $v)->assertUnprocessable();
        $this->assertDatabaseCount('deposit_requests', 0);
    }

    public function test_telegram_failure_retries_without_second_payment(): void
    {
        $fail = true;
        Http::fake(function ($request) use (&$fail) {
            return $fail && str_ends_with($request->url(), '/sendPhoto') ? Http::response(['ok' => false], 500) : Http::response(['ok' => true, 'result' => ['message_id' => 55, 'document' => ['file_id' => 'abc']]]);
        });
        $this->start();
        $this->upload()->assertOk();
        $this->assertNotNull(DB::table('campaign_payments')->value('notify_at'));
        $fail = false;
        $this->travel(6)->minutes();
        app(CheckoutAlerts::class)->retry();
        $this->assertNotNull(DB::table('campaign_payments')->value('admin_sent'));
        $this->assertDatabaseCount('deposit_requests', 1);
    }

    public function test_admin_plans_edit_toggle_and_stale_reply(): void
    {
        $this->fakeTelegram();
        $this->getJson(self::BASE.'pricing')->assertJsonPath('plans.3.name', 'یک شروع جدی')->assertJsonCount(4, 'plans');
        $this->click('bp_panel')->assertOk();
        $this->click('bp_amount_2_1')->assertOk();
        $reply = fn ($v) => $this->postJson('/api/telegram/webhook', ['message' => ['chat' => ['id' => 456, 'type' => 'private'], 'from' => ['id' => 456], 'text' => $v, 'reply_to_message' => ['text' => '✏️ ویرایش پلن شروع', 'message_id' => 55, 'from' => ['is_bot' => true]]]], ['X-Telegram-Bot-Api-Secret-Token' => 'private']);
        $reply('۰')->assertOk();
        $reply('۱٬۲۰۰٬۰۰۰')->assertOk();
        $this->click('bp_toggle_2_1')->assertOk();
        $this->getJson(self::BASE.'pricing')->assertJsonPath('plans.1.amount', 1200000)->assertJsonPath('minimum_amount', 500000);
        $this->click('bp_name_2_2')->assertOk();
        $reply('نوروز')->assertOk();
        $this->getJson(self::BASE.'pricing')->assertJsonPath('plans.1.name', 'نوروز');
        $this->click('bp_toggle_2_3')->assertOk();
        $this->getJson(self::BASE.'pricing')->assertJsonCount(3, 'plans');
    }

    public function test_extra_balance_over_budget_is_kept_and_original_tariff_is_honored(): void
    {
        $this->fakeTelegram();
        $this->start();
        $this->upload()->assertOk();
        $this->w->update(['balance' => 850000]);
        PaymentSetting::current()->update(['minimum_amount' => 700000]);
        $this->click($this->decision('pay'))->assertOk();
        $this->assertSame(400000, $this->w->refresh()->balance);
        $this->assertSame('pending', $this->c->refresh()->status);
        $this->assertDatabaseHas('campaign_payments', ['tariff' => 500000, 'final_balance' => 400000]);
    }

    public function test_transaction_rolls_back_if_charge_insert_fails(): void
    {
        $this->fakeTelegram();
        $this->start();
        $this->upload()->assertOk();
        $throw = true;
        WalletTransaction::creating(function ($row) use (&$throw) {
            if ($throw && $row->type === 'campaign') {
                throw new \RuntimeException('simulated debit failure');
            }
        });
        $this->click($this->decision('pay'))->assertServerError();
        $this->assertDatabaseCount('wallet_transactions', 0);
        $this->assertSame(450000, $this->w->refresh()->balance);
        $this->assertSame('awaiting_payment_approval', $this->c->refresh()->status);
        $this->assertDatabaseHas('deposit_requests', ['status' => 'campaign_review']);
        $throw = false;
        $this->click($this->decision('pay'))->assertOk();
        $this->assertDatabaseCount('wallet_transactions', 2);
    }

    public function test_http_upload_is_removed_and_edit_is_blocked(): void
    {
        $this->fakeTelegram();
        $this->start();
        $this->postJson(self::BASE.'checkout/receipt', ['tracking' => $this->tracking, 'campaign_id' => $this->c->id])->assertNotFound();
        $this->postJson(self::BASE.'campaigns/update', ['campaign_id' => $this->c->id, 'title' => 'Edited', 'ad_text' => 'new', 'target_type' => 'channel', 'destination_url' => '@testlink', 'targets' => ['@firstChannel']])->assertNotFound();
        $this->upload()->assertOk();
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/sendPhoto') && $r['photo'] === 'image-1' && ! isset($r['reply_parameters']));
        $this->assertDatabaseHas('deposit_requests', ['telegram_file_id' => 'image-1']);
    }

    public function test_private_receipt_does_not_go_to_ordinary_wallet_and_ad_is_captioned(): void
    {
        $this->fakeTelegram();
        $wallet = DepositRequest::create(['telegram_user_id' => $this->user->id, 'tracking_code' => 'DEP-WALLET', 'status' => 'awaiting_receipt', 'amount' => 500000]);
        $this->c->update(['image_path' => 'ad.jpg']);
        Storage::disk('public')->put('ad.jpg', 'advertisement bytes');
        $this->start();
        $this->upload()->assertOk();
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/sendMessage') && $r['chat_id'] == 1234 && str_contains($r['text'], $this->tracking) && str_contains($r['reply_markup'], 'force_reply'));
        foreach (['approve', 'reject', 'active', 'completed'] as $action) {
            Http::assertSent(fn ($r) => str_ends_with($r->url(), '/sendPhoto') && str_contains($r->body(), 'advertisement bytes') && str_contains($r->body(), 'campaign_'.$action.'_'.$this->c->id.'_cp_'));
        }
        $this->assertSame('awaiting_receipt', $wallet->refresh()->status);
        $this->assertDatabaseHas('campaign_payments', ['receipt' => null]);
        $this->assertEmpty(Storage::disk('local')->allFiles());
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'getFile') || str_contains($r->url(), 'sendDocument'));
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/sendPhoto') && str_contains($r->body(), 'advertisement bytes') && str_contains($r->body(), '@example') && str_contains($r->body(), '@target') && str_contains($r->body(), $this->tracking));
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/sendPhoto') && str_contains($r->body(), 'image-1') && str_contains($r->body(), 'cp_pay_') && ! str_contains($r->body(), 'campaign_approve_'));
        $this->click($this->decision('pay'))->assertOk();
        $this->postJson('/api/telegram/webhook', ['callback_query' => [
            'data' => 'campaign_approve_'.$this->c->id.'_cp_'.DepositRequest::where('tracking_code', $this->tracking)->value('id'),
            'id' => 'photo', 'from' => ['id' => 456], 'message' => ['message_id' => 55, 'chat' => ['id' => 456, 'type' => 'private'], 'photo' => [['file_id' => 'banner']], 'caption' => 'Ad caption'],
        ]], ['X-Telegram-Bot-Api-Secret-Token' => 'private'])->assertOk();
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/editMessageCaption') && $r['message_id'] == 55 && str_contains($r['caption'], 'Ad caption') && str_contains($r['reply_markup'], 'telegram_ads_register_'.$this->c->id));
    }

    public function test_fully_funded_large_target_list_stays_in_one_photo_with_buttons(): void
    {
        $this->fakeTelegram();
        $this->w->update(['balance' => 1000000]);
        $this->c->update(['image_path' => 'banner.jpg']);
        Storage::disk('public')->put('banner.jpg', 'banner bytes');
        for ($i = 0; $i < 95; $i++) {
            $this->c->targets()->create(['target_username' => '@long_test_username_'.$i, 'target_type' => 'channel']);
        }
        $this->postJson(self::BASE.'campaigns/publish', ['campaign_id' => $this->c->id, 'budget' => 500000])->assertSuccessful();
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/sendPhoto') && str_contains($r->body(), 'banner bytes') && str_contains($r->body(), '@example') && str_contains($r->body(), 'campaign_approve_') && str_contains($r->body(), 'پنل ادمین'));
        Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/sendMessage') && str_contains($r->body(), 'campaign_approve_'));
    }

    public function test_wrong_prompt_and_unrelated_photos_cannot_submit_payment(): void
    {
        $this->fakeTelegram();
        $this->start();
        $this->incoming(['text' => '/start deposit_'.$this->tracking])->assertOk();
        $photo = ['photo' => [['file_id' => 'photo', 'file_unique_id' => 'uid']]];
        $this->incoming($photo + ['reply_to_message' => ['message_id' => 12, 'from' => ['is_bot' => true], 'text' => '🧾 '.$this->tracking]])->assertOk();
        $this->incoming($photo + ['chat' => ['id' => -9, 'type' => 'group'], 'reply_to_message' => ['message_id' => 55, 'from' => ['is_bot' => true], 'text' => '🧾 '.$this->tracking]])->assertOk();
        $this->assertSame('awaiting_payment', $this->c->refresh()->status);
        $this->assertDatabaseHas('deposit_requests', ['tracking_code' => $this->tracking, 'status' => 'campaign_open', 'telegram_file_id' => null]);
    }

    public function test_wallet_receipt_and_campaign_receipt_cannot_get_mixed_up(): void
    {
        $this->fakeTelegram();
        $this->start();
        $this->incoming(['text' => '/start deposit_'.$this->tracking])->assertOk();
        $wallet = DepositRequest::create(['telegram_user_id' => $this->user->id, 'tracking_code' => 'DEP-WALLET', 'status' => 'pending', 'amount' => 500000]);
        $this->incoming(['text' => '/start deposit_DEP-WALLET'])->assertOk();
        $this->incoming(['photo' => [['file_id' => 'wallet-pic', 'file_unique_id' => 'wallet-key']], 'reply_to_message' => ['message_id' => 55, 'from' => ['is_bot' => true], 'text' => "✅ درخواست شارژ شما شناسایی شد.\nکد رهگیری: DEP-WALLET"]])->assertOk();
        $this->assertSame('submitted', $wallet->refresh()->status);
        $this->assertSame('awaiting_payment', $this->c->refresh()->status);
        $this->assertSame('wallet-pic', $wallet->telegram_file_id);
    }
}
