<?php

namespace App\Services;

use App\Models\PaymentSetting;
use Illuminate\Support\Facades\Cache;

final class PricingAdminService
{
    public function __construct(private TelegramService $telegram) {}

    private function panel(int $id, string $notice = ''): void
    {
        $setting = PaymentSetting::current();
        if (! $setting) {
            $this->telegram->sendMessage($id, 'تنظیم پرداخت فعال پیدا نشد. ابتدا تنظیم پرداخت را بررسی کن.');

            return;
        }
        $price = PaymentSetting::displayAmount($setting->minimum_amount);
        $this->telegram->sendMessage($id, $notice."💳 تعرفه تبلیغات و حداقل شارژ\n\n"
            ."حداقل شارژ و بودجه کمپین: {$price} تومان\nبنری | ۵٬۰۰۰ بازدید | {$price} تومان\nمتنی | ۱۰٬۰۰۰ بازدید | {$price} تومان\n\n"
            .'تغییر مبلغ فقط روی درخواست‌های جدید و ثبت نهایی کمپین‌ها اثر دارد.', [
                'inline_keyboard' => [
                    [['text' => '✏️ تغییر مبلغ مشترک', 'callback_data' => 'price_edit']],
                    [['text' => '🔙 پنل مدیریت', 'callback_data' => 'admin_stories_back']],
                ],
            ]);
    }

    private function input(int $id, PaymentSetting $setting): void
    {
        $result = $this->telegram->sendMessage($id, "💳 مبلغ جدید تعرفه\nمبلغ را به تومان و با عدد صحیح در پاسخ به همین پیام بفرست. برای لغو /cancel را در پاسخ بنویس.\nمهلت ۱۰ دقیقه است.", ['force_reply' => true]);
        Cache::put("price-input:$id", [$result['result']['message_id'], $setting->id, $setting->minimum_amount], 600);
    }

    public function handle(array $update): bool
    {
        $cb = $update['callback_query'] ?? null;
        $msg = $cb['message'] ?? $update['message'] ?? [];
        $data = $cb['data'] ?? '';
        $reply = $msg['reply_to_message'] ?? [];
        $isReply = ! $cb && ($reply['from']['is_bot'] ?? false) && str_starts_with($reply['text'] ?? '', '💳 مبلغ جدید تعرفه');
        if (! $isReply && ! str_starts_with($data, 'price_')) {
            return false;
        }
        $id = (int) ($cb ? ($cb['from']['id'] ?? 0) : ($msg['from']['id'] ?? 0));
        if ($id <= 0 || (string) $id !== (string) config('services.telegram.admin_id')
            || ($msg['chat']['type'] ?? '') !== 'private' || $id !== (int) ($msg['chat']['id'] ?? 0)
            || ! config('services.telegram.webhook_secret')) {
            return true;
        }
        if ($cb) {
            try {
                $this->telegram->answerCallbackQuery($cb['id']);
            } catch (\Throwable) {
            }
        }
        $input = "price-input:$id";
        $key = "price-confirm:$id";
        if ($data === 'price_panel' || $data === 'price_edit') {
            Cache::forget($key);
            Cache::forget($input);
            $setting = PaymentSetting::current();
            if ($setting && $data === 'price_edit') {
                $this->input($id, $setting);
            } else {
                $this->panel($id);
            }

            return true;
        }
        if ($isReply) {
            $draft = Cache::get($input);
            if (! $draft || ($reply['message_id'] ?? null) !== $draft[0]) {
                $this->telegram->sendMessage($id, 'درخواست منقضی یا جایگزین شده. دوباره از /admin شروع کن.');

                return true;
            }
            $raw = trim($msg['text'] ?? '');
            if ($raw === '/cancel') {
                Cache::forget($input);
                $this->panel($id);

                return true;
            }
            $digits = strtr($raw, array_combine(mb_str_split('۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩'), str_split('01234567890123456789')));
            $amount = str_replace([',', '٬'], '', $digits);
            if (! preg_match('/^(?:[0-9]+|[0-9]{1,3}(?:[,٬][0-9]{3})+)$/uD', $digits)
                || strlen($amount) > 16 || (int) $amount < 1 || (int) $amount > 9007199254740991) {
                $this->telegram->sendMessage($id, 'مبلغ معتبر نیست. یک عدد صحیح مثبت به تومان در پاسخ به پیام اصلی بفرست.');

                return true;
            }
            $amount = (int) $amount;
            Cache::forget($input);
            if ($amount === $draft[2]) {
                $this->panel($id, "مبلغ تغییری نکرد.\n");

                return true;
            }
            $token = bin2hex(random_bytes(12));
            Cache::put($key, [$token, $draft[1], $draft[2], $amount], 600);
            $this->telegram->sendMessage($id, "تغییر حداقل شارژ، حداقل بودجه و قیمت هر دو تعرفه\nمبلغ قبلی: ".PaymentSetting::displayAmount($draft[2])
                ." تومان\nمبلغ جدید: ".PaymentSetting::displayAmount($amount)." تومان\nتعداد بازدیدها ثابت می‌ماند.", [
                    'inline_keyboard' => [[['text' => '✅ تأیید تغییر', 'callback_data' => 'price_yes_'.$token], ['text' => 'لغو', 'callback_data' => 'price_no_'.$token]]],
                ]);

            return true;
        }
        if (preg_match('/^price_(yes|no)_([a-f0-9]{24})$/D', $data, $m)) {
            $notice = Cache::lock("price-lock:$id", 15)->block(3, function () use ($key, $m) {
                $draft = Cache::get($key);
                if (! $draft || $draft[0] !== $m[2]) {
                    return 'این دکمه قدیمی یا منقضی شده.';
                }
                Cache::forget($key);
                if ($m[1] === 'no') {
                    return 'لغو شد.';
                }
                $active = PaymentSetting::current();
                if (! $active || $active->id !== $draft[1]) {
                    return 'تنظیم پرداخت تغییر کرده. دوباره تلاش کن.';
                }
                $affected = PaymentSetting::whereKey($draft[1])->where('is_active', true)
                    ->where('minimum_amount', $draft[2])->update(['minimum_amount' => $draft[3]]);

                return $affected === 1 ? '✅ مبلغ جدید ذخیره شد.' : 'مبلغ قبلی تغییر کرده. دوباره تلاش کن.';
            });
            $this->panel($id,$notice."\n");
        }

        return true;
    }
}
