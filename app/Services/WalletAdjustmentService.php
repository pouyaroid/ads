<?php

namespace App\Services;

use App\Models\TelegramUser;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;

final class WalletAdjustmentService
{
    public const TABLE = 'admin_wallet_adjustments';

    public function checkAdmin(int $admin): void
    {
        if ($admin < 1 || (string) $admin !== (string) config('services.telegram.admin_id')
            || ! config('services.telegram.webhook_secret')) {
            throw new \DomainException('دسترسی مالی فعال نیست.');
        }
    }

    public function parse(string $line): array
    {
        $line = strtr(trim($line), array_combine(
            mb_str_split('۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩'),
            str_split('01234567890123456789')
        ));
        if (! preg_match('/^([0-9]+|[0-9]{1,3}(?:[,٬][0-9]{3})+)[ \t]+([^\r\n]+)$/uD', $line, $m)) {
            throw new \DomainException('مبلغ صحیح و دلیل را در یک خط بفرست. مثال ۵۰۰۰۰ هدیه');
        }
        $digits = str_replace([',', '٬'], '', $m[1]);
        $reason = trim($m[2]);
        if (strlen($digits) > 18 || (int) $digits < 1 || $reason === '' || mb_strlen($reason) > 160) {
            throw new \DomainException('مبلغ مثبت حداکثر ۱۸ رقم و دلیل بین ۱ تا ۱۶۰ حرف لازم است.');
        }

        return [(int) $digits, $reason];
    }

    public function calculate(int $before, int $amount, string $direction): int
    {
        if ($amount < 1 || $before < 0) {
            throw new \DomainException('مبلغ یا موجودی نامعتبر است.');
        }
        if ($direction === 'debit') {
            if ($amount > $before) {
                throw new \DomainException('مبلغ بیشتر از موجودی است.');
            }

            return $before - $amount;
        }
        if ($direction !== 'credit' || $amount > PHP_INT_MAX - $before) {
            throw new \DomainException('عملیات یا مبلغ نامعتبر است.');
        }

        return $before + $amount;
    }

    public function confirm(int $admin, string $token): array
    {
        $this->checkAdmin($admin);

        return DB::transaction(function () use ($admin, $token) {
            $q = DB::table(self::TABLE)->where('token', $token)->where('admin_id', $admin);
            $a = (clone $q)->lockForUpdate()->first();
            if ($a && $a->status === 'done') {
                throw new \DomainException("قبلاً ثبت شده. کد پیگیری #{$a->transaction_id}");
            }
            if (! $a || $a->status !== 'ready' || now()->gte($a->expires_at)) {
                throw new \DomainException('این درخواست معتبر نیست یا منقضی شده.');
            }
            $u = TelegramUser::whereKey($a->telegram_user_id)->lockForUpdate()->first();
            if (! $u || (string) $u->telegram_id !== (string) $a->recipient_id) {
                throw new \DomainException('حساب کاربر تغییر کرده است.');
            }
            Wallet::firstOrCreate(['telegram_user_id' => $u->id], ['balance' => 0, 'reserved_balance' => 0]);
            $w = Wallet::where('telegram_user_id', $u->id)->lockForUpdate()->firstOrFail();
            if ($w->balance !== (int) $a->balance_before || $w->reserved_balance !== 0 || (int) $a->reserved_before !== 0) {
                $q->update(['status' => 'stale', 'updated_at' => now()]);

                return ['stale' => true];
            }
            $after = $this->calculate($w->balance, $a->amount, $a->direction);
            $tx = WalletTransaction::create([
                'wallet_id' => $w->id, 'telegram_user_id' => $u->id,
                'type' => 'admin_'.$a->direction, 'amount' => $a->amount,
                'balance_before' => $w->balance, 'balance_after' => $after,
                'description' => $a->reason,
            ]);
            $w->balance = $after;
            if (! $tx->exists || ! $w->save() || $q->where('status', 'ready')->update([
                'transaction_id' => $tx->id, 'status' => 'done', 'updated_at' => now(),
            ]) !== 1) {
                throw new \RuntimeException('Wallet write failed');
            }

            return ['tx' => $tx, 'recipient' => $u->telegram_id];
        }, 3);
    }
}
