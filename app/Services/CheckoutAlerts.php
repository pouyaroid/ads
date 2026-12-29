<?php

namespace App\Services;

use App\Models\AdCampaign;
use App\Models\DepositRequest;
use App\Models\PaymentSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class CheckoutAlerts
{
    public function __construct(private TelegramService $telegram) {}

    private function sendCampaign(AdCampaign $campaign, DepositRequest $deposit, int|string $admin): void
    {
        Cache::remember('review-card:'.$deposit->id, 604800, function () use ($admin, $campaign, $deposit) {
            $details = "💳 {$deposit->tracking_code} • بررسی کمپین پس از تأیید واریز\n";
            $sent = CampaignCard::send($this->telegram, $admin, $campaign, CampaignCard::controls($campaign, $deposit->id), $details);

            return $sent['result']['message_id'];
        });
    }

    public function retry(): void
    {
        foreach (DB::table('campaign_payments')->where('notify_at', '<=', now())->orderBy('notify_at')->limit(8)->pluck('deposit_id') as $id) {
            $this->deliver($id);
        }
    }

    public function deliver(int $id): void
    {
        try {
            Cache::lock('campaign-alert:'.$id, 240)->get(function () use ($id) {
                $q = DB::table('campaign_payments')->where('deposit_id', $id);
                $p = $q->first();
                if (! $p || ! $p->notify_at) {
                    return;
                }
                $q->where('decision', $p->decision)->update(['notify_at' => now()->addMinutes(5)]);
                $d = DepositRequest::findOrFail($id);
                $c = AdCampaign::with(['telegramUser', 'targets', 'keywords'])->findOrFail($p->campaign_id);
                $admin = config('services.telegram.admin_id');
                $user = $c->telegramUser;
                $fmt = fn ($n) => PaymentSetting::displayAmount($n).' تومان';
                $info = "کمپین #{$c->id} • {$c->title}\nکد پرداخت {$d->tracking_code}\nواریزی ".$fmt($d->amount)."\nبودجه ".$fmt($p->budget);
                if (! $p->decision) {
                    if ($d->status !== 'campaign_review') {
                        return;
                    }
                    if ($p->receipt && ! $d->telegram_file_id) {
                        // Preserve the original bank receipt resolution without publishing a URL.
                        $receipt = Storage::disk('local')->get($p->receipt);
                        if (! $receipt) {
                            throw new \RuntimeException('Receipt unavailable');
                        }
                        $token = config('services.telegram.bot_token');
                        $response = Http::timeout(30)->attach('document', $receipt, 'receipt-'.$d->tracking_code.'.'.pathinfo($p->receipt, PATHINFO_EXTENSION))
                            ->post("https://api.telegram.org/bot{$token}/sendDocument", ['chat_id' => (string) $admin, 'caption' => '🧾 رسید '.$info]);
                        if (! $response->successful() || ! $response->json('ok')) {
                            throw new \RuntimeException('Receipt delivery failed');
                        }
                        $d->update(['telegram_file_id' => $response->json('result.document.file_id'), 'telegram_message_id' => $response->json('result.message_id')]);
                    }
                    $this->sendCampaign($c, $d, $admin);
                    $keyboard = ['inline_keyboard' => [
                        [['text' => '✅ تأیید واریز', 'callback_data' => 'cp_pay_'.$id]],
                        [['text' => '❌ رد رسید', 'callback_data' => 'cp_reject_'.$id]],
                    ]];
                    $isDoc = (bool) $p->receipt;
                    $this->telegram->call($isDoc ? 'sendDocument' : 'sendPhoto', [
                        'chat_id' => $admin,
                        ($isDoc ? 'document' : 'photo') => $d->telegram_file_id,
                        'caption' => '🧾 رسید '.$info."\nشناسه کاربر {$user->telegram_id}"."\nقبل از تأیید، واریز بانکی را بررسی کنید.",
                        'reply_markup' => json_encode($keyboard, JSON_UNESCAPED_UNICODE),
                    ]);
                    $q->whereNull('decision')->update(['notify_at' => null, 'admin_sent' => now()]);

                    return;
                }
                $label = match ($p->outcome) {
                    'pending' => '✅ واریز تأیید و بودجه از کیف پول کسر شد. کمپین در انتظار بررسی است.',
                    'approved' => '✅ پرداخت و کمپین تأیید شدند. بودجه از کیف پول کسر شد.',
                    'short' => 'پرداخت تأیید شد. برای تکمیل کمپین '.$fmt($p->budget - $p->final_balance).' کسری دارید. از تبلیغات من ادامه دهید.',
                    'credited' => '✅ کیف پول شارژ شد. برای بررسی و ثبت تبلیغ از تبلیغات من ادامه دهید.',
                    default => '❌ رسید رد شد. موجودی تغییر نکرد. برای ارسال رسید صحیح به تبلیغات من برگردید. اگر واریز کرده‌اید دوباره پول واریز نکنید.'
                };
                $result = $label."\n".$info."\nموجودی پس از بررسی ".$fmt($p->final_balance);
                if (! $p->admin_sent) {
                    if ($p->outcome === 'pending') {
                        if ($c->status === 'pending') {
                            $this->sendCampaign($c, $d, $admin);
                        }
                    } else {
                        $keyboard = $p->outcome === 'approved' ? ['inline_keyboard' => [
                            [['text' => '📤 ثبت در تلگرام ادز', 'callback_data' => 'telegram_ads_register_'.$c->id]],
                            [['text' => '🚀 در حال اجرا', 'callback_data' => 'campaign_active_'.$c->id]],
                        ]] : null;
                        $this->telegram->sendMessage($admin, $result, $keyboard);
                    }
                    $q->update(['admin_sent' => now()]);
                }
                if ($p->receipt && Storage::disk('local')->delete($p->receipt)) {
                    $q->update(['receipt' => null]);
                }
                if (! $p->user_sent) {
                    $this->telegram->sendMessage($user->telegram_id, $result);
                    $q->update(['user_sent' => now()]);
                }
                $q->update(['notify_at' => null]);
            });
        } catch (Throwable $e) {
            Log::warning('Campaign payment notification will retry', ['deposit_id' => $id, 'exception' => $e::class]);
        }
    }
}
