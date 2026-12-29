<?php

namespace App\Services;

use App\Models\AdCampaign;
use App\Models\DepositRequest;
use App\Models\TelegramUser;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

final class CampaignReceipt
{
    public function __construct(private TelegramService $bot) {}

    public function prompt(TelegramUser $user, int $campaignId, string $code): void
    {
        abort_unless(config('services.telegram.webhook_secret'), 503);
        $d = DepositRequest::where('telegram_user_id', $user->id)->where('tracking_code', $code)->where('status', 'campaign_open')->firstOrFail();
        abort_unless(DB::table('campaign_payments')->where('campaign_id', $campaignId)->where('deposit_id', $d->id)->whereNull('decision')->exists()
            && AdCampaign::whereKey($campaignId)->where('telegram_user_id', $user->id)->where('status', 'awaiting_payment')->exists(), 409);
        $sent = Cache::lock('receipt-prompt:'.$d->id, 30)->get(function () use ($d, $user, $campaignId) {
            try {
                $r = $this->bot->sendMessage($user->telegram_id, "🧾 {$d->tracking_code}\nکمپین #{$campaignId}\nمبلغ واریزی ".number_format($d->amount)." تومان\nعکس رسید همین پرداخت را در پاسخ به این پیام ارسال کنید.", ['force_reply' => true, 'input_field_placeholder' => 'عکس رسید همین پرداخت']);
            } catch (Throwable) {
                abort(422, 'ارسال پیام ممکن نشد. مسدود نبودن ربات را بررسی و دوباره تلاش کنید.');
            }

            return DepositRequest::whereKey($d->id)->where('status', 'campaign_open')->update(['telegram_message_id' => $r['result']['message_id']]) > 0;

        });
        abort_unless($sent, 409, 'آخرین پیام ربات یا وضعیت پرداخت را بررسی کنید.');
    }

    public function handle(array $message): bool
    {
        $sender = (int) ($message['from']['id'] ?? 0);
        $chat = (int) ($message['chat']['id'] ?? 0);
        $reply = $message['reply_to_message'] ?? [];
        $start = preg_match('/^\/start\s+deposit_(CP-[A-Za-z0-9]{16})$/D', trim($message['text'] ?? ''), $matches);
        $response = ($reply['from']['is_bot'] ?? false) && preg_match('/^🧾 (CP-[A-Za-z0-9]{16})\b/u', $reply['text'] ?? '', $replyMatch);
        $photo = collect($message['photo'] ?? [])->last();
        if (! $start && ! $response && ! $photo && empty($message['document'])) {
            return false;
        }
        if (! $sender || $sender !== $chat || ($message['chat']['type'] ?? '') !== 'private' || ! config('services.telegram.webhook_secret')) {
            return (bool) ($start || $response);
        }
        $owner = TelegramUser::where('telegram_id', $sender)->value('id');
        if (! $owner) {
            return (bool) ($start || $response);
        }
        $requests = DepositRequest::where('telegram_user_id', $owner)->where('status', 'campaign_open');
        if (! $start && ! $response) {
            if (! $requests->whereNotNull('telegram_message_id')->exists()) {
                return false;
            }
            if (($reply['from']['is_bot'] ?? false) && str_starts_with($reply['text'] ?? '', '✅ درخواست شارژ شما شناسایی شد.')) {
                return false;
            }
            if ($sender === (int) config('services.telegram.admin_id') && Cache::has('admin_stories_upload_'.$sender)) {
                return false;
            }
            $this->bot->sendMessage($sender, 'برای جلوگیری از اشتباه، روی پیام کد پیگیری پرداخت موردنظر «پاسخ» بزنید و عکس رسید را بفرستید.');

            return true;
        }
        $code = $start ? $matches[1] : $replyMatch[1];
        $d = $requests->where('tracking_code', $code)->first();
        $p = $d ? DB::table('campaign_payments')->where('deposit_id', $d->id)->first() : null;
        if (! $p) {
            $this->bot->sendMessage($sender, 'این درخواست باز نیست. وضعیت پرداخت را در تبلیغات من بررسی کنید.');

            return true;
        }
        if ($start) {
            $this->prompt(TelegramUser::findOrFail($owner), $p->campaign_id, $code);

            return true;
        }
        if (! $photo || empty($photo['file_id']) || empty($photo['file_unique_id']) || empty($message['message_id'])) {
            $this->bot->sendMessage($sender, 'لطفاً رسید را به صورت عکس و در پاسخ به پیام کد پیگیری بفرستید، نه به صورت فایل.');

            return true;
        }
        try {
            $accepted = DB::transaction(function () use ($d, $p, $owner, $reply, $photo, $message) {
                $c = AdCampaign::whereKey($p->campaign_id)->where('telegram_user_id', $owner)->lockForUpdate()->firstOrFail();
                $row = DepositRequest::whereKey($d->id)->where('telegram_user_id', $owner)->lockForUpdate()->firstOrFail();
                if ($c->status !== 'awaiting_payment' || $row->status !== 'campaign_open' || ! $row->telegram_message_id || (int) $row->telegram_message_id !== (int) ($reply['message_id'] ?? 0)) {
                    return false;
                }
                $updated = DB::table('campaign_payments')->where('campaign_id', $c->id)->where('deposit_id', $d->id)->whereNull('decision')->whereNull('receipt_hash')
                    ->update(['receipt_hash' => hash('sha256', 'telegram:'.$photo['file_unique_id']), 'notify_at' => now(), 'updated_at' => now()]);
                if (! $updated) {
                    return false;
                }
                $row->update(['status' => 'campaign_review', 'telegram_message_id' => $message['message_id'], 'telegram_file_id' => $photo['file_id'], 'submitted_at' => now()]);
                $c->update(['status' => 'awaiting_payment_approval']);

                return true;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            $this->bot->sendMessage($sender, 'این رسید قبلاً ثبت شده است. در صورت مغایرت با پشتیبانی تماس بگیرید.');

            return true;
        }
        if ($accepted) {
            app()->terminating(static fn () => app(CheckoutAlerts::class)->deliver($d->id));
        }
        try {
            $this->bot->sendMessage($sender, $accepted ? "✅ رسید و کمپین #{$p->campaign_id} برای بررسی ثبت شدند. نیازی به ارسال مجدد نیست." : 'این پیام قدیمی است. به آخرین پیام کد پیگیری پاسخ دهید یا تبلیغات من را بررسی کنید.');
        } catch (Throwable) {
        }

        return true;
    }
}
