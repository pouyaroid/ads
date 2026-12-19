<?php

namespace App\Services;

use App\Models\TelegramUser;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class WalletAdminService
{
    public function __construct(private TelegramService $bot, private WalletAdjustmentService $money) {}

    private function send(int $id, string $text, array $rows = []): void
    {
        $this->bot->sendMessage($id, $text, $rows ? ['inline_keyboard' => $rows] : null);
    }

    private function button(string $label, string $data): array
    {
        return ['text' => $label, 'callback_data' => 'wa_'.$data];
    }

    public function handle(array $update): bool
    {
        $cb = $update['callback_query'] ?? null;
        $msg = $cb['message'] ?? $update['message'] ?? [];
        $data = $cb['data'] ?? '';
        $reply = $msg['reply_to_message'] ?? [];
        $isReply = ! $cb && ($reply['from']['is_bot'] ?? false)
            && str_starts_with($reply['text'] ?? '', '💰 درخواست مالی #');
        if (! $isReply && ! str_starts_with($data, 'wa_')) {
            return false;
        }
        $id = (int) ($cb ? ($cb['from']['id'] ?? 0) : ($msg['from']['id'] ?? 0));
        if ($id < 1 || (string) $id !== (string) config('services.telegram.admin_id')
            || ($msg['chat']['type'] ?? '') !== 'private' || $id !== (int) ($msg['chat']['id'] ?? 0)) {
            return true;
        }

        try {
            $this->money->checkAdmin($id);
            if ($cb) {
                try {
                    $this->bot->answerCallbackQuery($cb['id']);
                } catch (\Throwable) {
                }
            }
            if ($isReply) {
                $this->preview($id, (int) ($reply['message_id'] ?? 0), $msg['text'] ?? '');
            } elseif (preg_match('/^wa_(ok|cancel)_([a-f0-9]{32})$/D', $data, $m)) {
                if ($m[1] === 'cancel') {
                    $n = DB::table(WalletAdjustmentService::TABLE)->where('admin_id', $id)->where('token', $m[2])
                        ->whereIn('status', ['draft', 'ready'])->update(['status' => 'cancelled', 'updated_at' => now()]);
                    $this->send($id, $n ? 'لغو شد.' : 'درخواست باز برای لغو وجود ندارد.');
                } else {
                    $this->finish($id, $m[2]);
                }
            } elseif (preg_match('/^wa_(show|credit|debit|history)_(\d+)_(\d+)$/D', $data, $m)) {
                $user = TelegramUser::with('wallet')->find((int) $m[2]);
                if (! $user) {
                    throw new \DomainException('کاربر پیدا نشد.');
                }
                $this->action($id, $user, $m[1], (int) $m[3], $cb['id']);
            }
        } catch (\DomainException $e) {
            $this->send($id, $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Wallet admin error', ['class' => get_class($e)]);
            try {
                $this->send($id, 'خطای پردازش. قبل از اقدام مجدد تاریخچه را بررسی کن.');
            } catch (\Throwable) {
            }
        }

        return true;
    }

    private function action(int $id, TelegramUser $user, string $action, int $page, string $callback): void
    {
        $key = $user->id.'_'.$page;
        $balance = $user->wallet?->balance ?? 0;
        $label = trim($user->first_name.' '.$user->last_name);
        $title = "👤 {$label}\nشناسه تلگرام {$user->telegram_id}\n";
        if ($action === 'show') {
            $this->send($id, $title."موجودی ".number_format($balance)." تومان", [
                    [$this->button('➕ افزایش', 'credit_'.$key), $this->button('➖ کاهش', 'debit_'.$key)],
                    [$this->button('📜 ده تراکنش اخیر', 'history_'.$key)],
                    [['text' => '🔙 اطلاعات کاربر', 'callback_data' => 'admin_users_view_'.$key]],
                ]);

            return;
        }
        if ($action === 'history') {
            $rows = WalletTransaction::where('telegram_user_id', $user->id)->latest('id')->limit(10)->get();
            $text = $title."تراکنش‌های اخیر به تومان\n";
            foreach ($rows as $tx) {
                $kind = match ($tx->type) {
                    'admin_credit' => 'افزایش دستی','admin_debit' => 'کاهش دستی','campaign' => 'هزینه کمپین', 'refund' => 'بازگشت وجه', 'campaign_reserve' => 'سابقه رزرو بدون کسر', 'reserve_release' => 'رفع رزرو قبلی', default => $tx->type
                };
                $text .= "\n#{$tx->id} {$kind} ".number_format($tx->amount)." | {$tx->created_at}\n".mb_substr((string) $tx->description, 0, 85)."\n";
            }
            $this->send($id, $rows->isEmpty() ? $title.'تراکنشی ندارد.' : $text, [[$this->button('🔙 کیف پول', 'show_'.$key)]]);

            return;
        }
        $token = substr(hash('sha256', $id.':'.$callback), 0, 32);
        $q = DB::table(WalletAdjustmentService::TABLE)->where('token', $token);
        if ((clone $q)->exists()) {
            return;
        }
        $request = DB::table(WalletAdjustmentService::TABLE)->insertGetId([
            'token' => $token, 'admin_id' => $id, 'telegram_user_id' => $user->id, 'recipient_id' => $user->telegram_id,
            'direction' => $action, 'expires_at' => now()->addMinutes(10), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $verb = $action === 'credit' ? 'افزایش' : 'کاهش';
        $sent = $this->bot->sendMessage($id, "💰 درخواست مالی #{$request}\n{$title}{$verb} موجودی به تومان\n"
            ."تا ۱۰ دقیقه به همین پیام پاسخ بده. مبلغ و دلیل را در یک خط بنویس.\nمثال\n50000 اصلاح موجودی\nلغو با پاسخ /cancel",
            ['force_reply' => true]);
        $q->update(['prompt_id' => $sent['result']['message_id']]);
    }

    private function preview(int $id, int $prompt, string $line): void
    {
        $q = DB::table(WalletAdjustmentService::TABLE)->where('admin_id', $id)->where('prompt_id', $prompt)
            ->where('status', 'draft')->where('expires_at', '>', now());
        $a = (clone $q)->first();
        if (! $a) {
            throw new \DomainException('درخواست قبلاً پاسخ داده شده یا منقضی شده.');
        }
        if (trim($line) === '/cancel') {
            $this->send($id, $q->update(['status' => 'cancelled', 'updated_at' => now()]) ? 'لغو شد.' : 'درخواست تغییر کرده.');

            return;
        }
        [$amount,$reason] = $this->money->parse($line);
        $user = TelegramUser::with('wallet')->whereKey($a->telegram_user_id)->where('telegram_id', $a->recipient_id)->firstOrFail();
        $balance = $user->wallet?->balance ?? 0;
        $after = $this->money->calculate($balance, $amount, $a->direction);
        if ($q->update(['status' => 'ready', 'amount' => $amount, 'reason' => $reason, 'balance_before' => $balance,
            'reserved_before' => 0, 'updated_at' => now()]) !== 1) {
            return;
        }
        $verb = $a->direction === 'credit' ? 'افزایش' : 'کاهش';
        $this->send($id, "{$verb} موجودی #{$a->id}\nشناسه تلگرام {$user->telegram_id}\nمبلغ ".number_format($amount)
            ." تومان\nقبل ".number_format($balance)."\nبعد ".number_format($after)."\nدلیل {$reason}\nاین توضیح برای کاربر ارسال می‌شود.", [
                [$this->button("✅ تأیید {$verb}", 'ok_'.$a->token), $this->button('لغو', 'cancel_'.$a->token)],
            ]);
    }

    private function finish(int $id, string $token): void
    {
        $r = $this->money->confirm($id, $token);
        if (! empty($r['stale'])) {
            $this->send($id, 'موجودی تغییر کرده. عملیات انجام نشد. دوباره از کیف پول شروع کن.');

            return;
        }
        $t = $r['tx'];
        $verb = $t->type === 'admin_credit' ? 'افزایش' : 'کاهش';
        $text = "✅ {$verb} موجودی به مبلغ ".number_format($t->amount)." تومان\nمانده ".number_format($t->balance_after)." تومان\nبابت {$t->description}\nکد پیگیری #{$t->id}";
        try {
            $this->send($r['recipient'],$text);
        } catch (\Throwable) {
            $text .= "\n⚠️ تراکنش ثبت شد ولی ارسال پیام کاربر تأیید نشد.";
        }
        $this->send($id,"شناسه تلگرام {$r['recipient']}\n".$text);
    }
}
