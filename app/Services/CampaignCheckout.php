<?php

namespace App\Services;

use App\Models\AdCampaign;
use App\Models\DepositRequest;
use App\Models\PaymentSetting;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CampaignCheckout
{
    public static function plans(): array
    {
        return DB::table('budget_plans')->where('enabled', true)->orderBy('id')->get(['id', 'name', 'amount'])->map(fn ($p) => ['id' => (int) $p->id, 'name' => $p->name, 'amount' => (int) $p->amount])->all();
    }

    private function campaign(int $user, int $id): AdCampaign
    {
        return AdCampaign::whereKey($id)->where('telegram_user_id', $user)->lockForUpdate()->firstOrFail();
    }

    private function wallet(int $user): Wallet
    {
        $w = Wallet::where('telegram_user_id', $user)->lockForUpdate()->firstOrFail();
        abort_if($w->reserved_balance !== 0, 409, 'ابتدا وضعیت کیف پول را با پشتیبانی بررسی کنید.');

        return $w;
    }

    public function open(int $user, int $id, ?int $budget, ?int $expected, ?int $tariff): array
    {
        return DB::transaction(function () use ($user, $id, $budget, $expected, $tariff) {
            $c = $this->campaign($user, $id);
            $w = $this->wallet($user);
            if ($c->status === 'awaiting_payment') {
                $p = DB::table('campaign_payments')->where('campaign_id', $id)->orderByDesc('deposit_id')->firstOrFail();
                abort_if($budget !== null && $budget !== (int) $p->budget, 409, 'درخواست پرداخت دیگری برای این کمپین باز است. از تبلیغات من ادامه دهید.');
                $d = DepositRequest::whereKey($p->deposit_id)->where('telegram_user_id', $user)->where('status', 'campaign_open')->firstOrFail();
            } else {
                abort_unless($c->status === 'draft' && $budget, 409, 'وضعیت کمپین تغییر کرده است. تبلیغات من را بررسی کنید.');
                $setting = PaymentSetting::current();
                abort_unless($setting && config('services.telegram.admin_id') && config('services.telegram.bot_token') && config('services.telegram.webhook_secret'), 503, 'پرداخت مستقیم موقتاً فعال نیست.');
                abort_if($budget < $setting->minimum_amount, 422, 'بودجه کمتر از حداقل مجاز است.');
                $amount = max(0, $budget - $w->balance);
                if ($tariff !== $setting->minimum_amount || ! $amount || $amount !== $expected) {
                    return ['changed' => true, 'balance' => $w->balance];
                }
                abort_if(WalletTransaction::where('ad_campaign_id', $id)->exists(), 409, 'سوابق کمپین نیاز به بررسی دارد.');
                $d = DepositRequest::create(['telegram_user_id' => $user, 'amount' => $amount, 'status' => 'campaign_open', 'tracking_code' => 'CP-'.Str::upper(Str::random(16))]);
                $p = (object) ['campaign_id' => $id, 'deposit_id' => $d->id, 'budget' => $budget, 'tariff' => $setting->minimum_amount, 'initial_balance' => $w->balance, 'card_number' => $setting->card_number, 'card_holder' => $setting->card_holder, 'created_at' => now(), 'updated_at' => now()];
                DB::table('campaign_payments')->insert((array) $p);
                $c->update(['budget' => $budget, 'status' => 'awaiting_payment']);
            }

            return ['tracking' => $d->tracking_code, 'amount' => $d->amount, 'budget' => (int) $p->budget, 'balance' => $w->balance, 'card_number' => $p->card_number, 'card_holder' => $p->card_holder, 'title' => $c->title];
        }, 3);
    }

    public function cancel(int $user, int $id, string $code): void
    {
        DB::transaction(function () use ($user, $id, $code) {
            $c = $this->campaign($user, $id);
            $d = DepositRequest::where('tracking_code', $code)->where('telegram_user_id', $user)->lockForUpdate()->firstOrFail();
            $q = DB::table('campaign_payments')->where('campaign_id', $id)->where('deposit_id', $d->id);
            $p = $q->lockForUpdate()->firstOrFail();
            abort_unless($c->status === 'awaiting_payment' && $d->status === 'campaign_open' && ! $p->decision, 409, 'درخواست قبلاً پردازش شده است.');
            $d->update(['status' => 'cancelled']);
            $q->update(['decision' => 'cancel', 'updated_at' => now()]);
            $c->update(['status' => 'draft']);
        }, 3);
    }

    public function review(int $depositId, string $action, int $admin): bool
    {
        abort_unless(in_array($action, ['pay', 'credit', 'reject'], true) && $admin > 0 && (string) $admin === (string) config('services.telegram.admin_id'), 403);
        $campaignId = DB::table('campaign_payments')->where('deposit_id', $depositId)->value('campaign_id');
        if (! $campaignId) {
            return false;
        }

        return DB::transaction(function () use ($campaignId, $depositId, $action, $admin) {
            $c = AdCampaign::whereKey($campaignId)->lockForUpdate()->firstOrFail();
            $d = DepositRequest::whereKey($depositId)->where('telegram_user_id', $c->telegram_user_id)->lockForUpdate()->firstOrFail();
            $q = DB::table('campaign_payments')->where('deposit_id', $depositId)->where('campaign_id', $campaignId);
            $p = $q->lockForUpdate()->firstOrFail();
            if ($p->decision || $d->status !== 'campaign_review' || $c->status !== 'awaiting_payment_approval') {
                return false;
            }
            abort_unless($p->receipt_hash && $c->budget === (int) $p->budget && $d->amount === $c->budget - (int) $p->initial_balance, 409);
            $w = $this->wallet($c->telegram_user_id);
            $outcome = 'rejected';
            $c->status = 'draft';
            if ($action !== 'reject') {
                abort_if(WalletTransaction::where('deposit_request_id', $d->id)->exists() || WalletTransaction::where('ad_campaign_id', $c->id)->exists(), 409);
                $before = $w->balance;
                abort_if($before > 9007199254740991 - $d->amount, 409);
                $w->balance = $before + $d->amount;
                WalletTransaction::create(['wallet_id' => $w->id, 'telegram_user_id' => $d->telegram_user_id, 'deposit_request_id' => $d->id, 'type' => 'deposit', 'amount' => $d->amount, 'balance_before' => $before, 'balance_after' => $w->balance, 'description' => 'واریزی کمپین '.$c->id.' • '.$d->tracking_code]);
                $outcome = $w->balance < $c->budget ? 'short' : 'credited';
                if ($action === 'pay' && $w->balance >= $c->budget) {
                    $before = $w->balance;
                    $w->balance = $before - $c->budget;
                    WalletTransaction::create(['wallet_id' => $w->id, 'telegram_user_id' => $d->telegram_user_id, 'ad_campaign_id' => $c->id, 'type' => 'campaign', 'amount' => $c->budget, 'balance_before' => $before, 'balance_after' => $w->balance, 'description' => 'کسر بودجه کمپین شماره '.$c->id]);
                    $c->status = 'pending';
                    $outcome = 'pending';
                }
                $w->save();
            }
            $c->save();
            $d->update(['status' => $action === 'reject' ? 'rejected' : 'approved', 'reviewed_at' => now()]);
            $q->update(['decision' => $action, 'outcome' => $outcome, 'reviewer' => $admin, 'final_balance' => $w->balance, 'receipt_hash' => $action === 'reject' ? null : $p->receipt_hash, 'notify_at' => now(), 'admin_sent' => null, 'updated_at' => now()]);

            return true;
        }, 3);
    }
}
