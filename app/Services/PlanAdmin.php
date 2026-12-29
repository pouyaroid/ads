<?php

namespace App\Services;

use App\Models\PaymentSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

final class PlanAdmin
{
    public function __construct(private TelegramService $telegram) {}

    private function panel(int $id, string $notice = ''): void
    {
        $rows = [];
        foreach (DB::table('budget_plans')->orderBy('id')->get() as $p) {
            $status = ! $p->enabled ? '⚪' : ($p->amount < PaymentSetting::minimumAmount() ? '⚠️' : '🟢');
            $rows[] = [['text' => $status.' '.$p->name.' · '.PaymentSetting::displayAmount($p->amount), 'callback_data' => 'bp_view_'.$p->id]];
        }
        $rows[] = [['text' => 'بازگشت', 'callback_data' => 'admin_stories_back']];
        $this->telegram->sendMessage($id, $notice."\nمدیریت پلن‌ها • تومان\n🟢 فعال   ⚪ مخفی   ⚠️ زیر حداقل تعرفه\nتغییر مبلغ پلن، تعرفه پایه را تغییر نمی‌دهد.", ['inline_keyboard' => $rows]);
    }

    public function handle(array $update): bool
    {
        $cb = $update['callback_query'] ?? null;
        $msg = $cb['message'] ?? $update['message'] ?? [];
        $data = $cb['data'] ?? '';
        $reply = $msg['reply_to_message'] ?? [];
        $input = ! $cb && ($reply['from']['is_bot'] ?? false) && str_starts_with($reply['text'] ?? '', '✏️ ویرایش پلن');
        if (! $input && ! str_starts_with($data, 'bp_') && ! str_starts_with($data, 'cp_')) {
            return false;
        }
        $id = (int) config('services.telegram.admin_id');
        if (! $id || ! config('services.telegram.webhook_secret') || (int) ($cb['from']['id'] ?? $msg['from']['id'] ?? 0) !== $id || (int) ($msg['chat']['id'] ?? 0) !== $id || ($msg['chat']['type'] ?? '') !== 'private') {
            return true;
        }
        if (preg_match('/^cp_(pay|both|credit|reject)_([0-9]+)$/D', $data, $m)) {
            $changed = app(CampaignCheckout::class)->review((int) $m[2], $m[1] === 'both' ? 'pay' : $m[1], $id);
            try {
                $this->telegram->answerCallbackQuery($cb['id'], $changed ? 'نتیجه ثبت شد.' : 'قبلاً بررسی شده است.');
                if ($changed && isset($msg['message_id'])) {
                    $label = $m[1] === 'reject' ? '❌ رسید رد شد' : '✅ واریز تأیید شد';
                    $this->telegram->call('editMessageCaption', ['chat_id' => $id, 'message_id' => $msg['message_id'], 'caption' => ($msg['caption'] ?? '')."\n".$label, 'reply_markup' => json_encode(['inline_keyboard' => []])]);
                }
            } catch (Throwable) {
            }
            if ($changed) {
                app(CheckoutAlerts::class)->deliver((int) $m[2]);
            }

            return true;
        }
        $key = 'budget-plan-input:'.$id;
        if ($input) {
            $draft = Cache::get($key);
            if (! $draft || $draft['msg'] !== ($reply['message_id'] ?? null)) {
                $this->panel($id, 'درخواست منقضی یا جایگزین شده است.');

                return true;
            }
            $raw = trim($msg['text'] ?? '');
            if ($raw === '/cancel') {
                Cache::forget($key);
                $this->panel($id);

                return true;
            }
            if ($draft['field'] === 'amount') {
                $raw = strtr($raw, array_combine(mb_str_split('۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩'), str_split('01234567890123456789')));
                $value = (int) str_replace([',', '٬'], '', $raw);
                if (! preg_match('/^(?:[0-9]+|[0-9]{1,3}(?:[,٬][0-9]{3})+)$/uD', $raw) || $value < 1 || $value > 9007199254740991) {
                    $this->telegram->sendMessage($id, 'مبلغ صحیح به تومان را در پاسخ به پیام اصلی بفرست.');

                    return true;
                }
            } else {
                if ($raw === '' || mb_strlen($raw) > 28 || preg_match('/[[:cntrl:]]/u', $raw)) {
                    $this->telegram->sendMessage($id, 'نام یک‌خطی تا ۲۸ حرف را در پاسخ به پیام اصلی بفرست.');

                    return true;
                }
                $value = $raw;
            }
            $changed = DB::table('budget_plans')->where('id', $draft['id'])->where('revision', $draft['rev'])->update([$draft['field'] => $value, 'revision' => $draft['rev'] + 1, 'updated_at' => now()]);
            Cache::forget($key);
            $this->panel($id, $changed ? '✅ ذخیره شد.' : 'پلن تغییر کرده است. دوباره انتخاب کنید.');

            return true;
        }
        try {
            $this->telegram->answerCallbackQuery($cb['id']);
        } catch (Throwable) {
        }
        Cache::forget($key);
        if (! preg_match('/^bp_(view|amount|name|toggle)_(\d+)(?:_(\d+))?$/D', $data, $m) || ! ($p = DB::table('budget_plans')->find($m[2]))) {
            $this->panel($id);

            return true;
        }
        $rev = (int) $p->revision;
        if ($m[1] !== 'view' && (int) ($m[3] ?? 0) !== $rev) {
            $this->panel($id, 'این دکمه قدیمی است.');

            return true;
        }
        $suffix = $p->id.'_'.$rev;
        if ($m[1] === 'toggle') {
            DB::table('budget_plans')->where('id', $p->id)->where('revision', $rev)->update(['enabled' => ! $p->enabled, 'revision' => $rev + 1, 'updated_at' => now()]);
            $this->panel($id);
        } elseif ($m[1] === 'view') {
            $this->telegram->sendMessage($id, $p->name.' • '.PaymentSetting::displayAmount($p->amount).' تومان', ['inline_keyboard' => [
                [['text' => 'ویرایش نام', 'callback_data' => 'bp_name_'.$suffix], ['text' => 'ویرایش مبلغ', 'callback_data' => 'bp_amount_'.$suffix]],
                [['text' => $p->enabled ? 'غیرفعال کردن' : 'فعال کردن', 'callback_data' => 'bp_toggle_'.$suffix]],
                [['text' => 'بازگشت', 'callback_data' => 'bp_panel']]]]);
        } else {
            $prompt = $m[1] === 'name' ? 'نام جدید (تا ۲۸ حرف)' : 'مبلغ جدید به تومان';
            $r = $this->telegram->sendMessage($id, "✏️ ویرایش پلن {$p->name}\n{$prompt} را در پاسخ بفرست. مهلت ۱۰ دقیقه. لغو با /cancel", ['force_reply' => true]);
            Cache::put($key, ['id' => $p->id, 'rev' => $rev, 'msg' => $r['result']['message_id'], 'field' => $m[1]], 600);
        }

        return true;
    }
}
