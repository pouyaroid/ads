<?php

namespace App\Services;

use App\Models\TelegramUser;
use Illuminate\Http\Request;
use RuntimeException;

class TelegramMiniAppService
{
    /**
     * اعتبارسنجی initData دریافتی از Telegram Mini App
     */
    public function authenticate(string $initData): TelegramUser
    {
        parse_str($initData, $data);

        if (empty($data['hash'])) {
            throw new RuntimeException('Telegram initData hash is missing.');
        }

        $receivedHash = $data['hash'];

        unset($data['hash']);

        ksort($data);

        $dataCheckString = collect($data)
            ->map(fn ($value, $key) => "{$key}={$value}")
            ->implode("\n");

        $botToken = config('services.telegram.bot_token');

        if (!$botToken) {
            throw new RuntimeException('Telegram bot token is not configured.');
        }

        /*
         * Telegram Mini App authentication:
         * secret_key = HMAC_SHA256(bot_token, "WebAppData")
         */
       $secretKey = hash_hmac('sha256', $botToken, 'WebAppData', true);

        $calculatedHash = hash_hmac(
            'sha256',
            $dataCheckString,
            $secretKey
        );

        if (!hash_equals($receivedHash, $calculatedHash)) {
            throw new RuntimeException('Invalid Telegram initData.');
        }

        /*
         * جلوگیری از استفاده از initData قدیمی
         */
        if (!empty($data['auth_date'])) {
            $authDate = (int) $data['auth_date'];

            if (abs(time() - $authDate) > 86400) {
                throw new RuntimeException('Telegram initData has expired.');
            }
        }

        if (empty($data['user'])) {
            throw new RuntimeException('Telegram user data is missing.');
        }

        $telegramData = json_decode(
            $data['user'],
            true
        );

        if (
            !is_array($telegramData) ||
            empty($telegramData['id'])
        ) {
            throw new RuntimeException('Invalid Telegram user data.');
        }

        $telegramId = (int) $telegramData['id'];

        $user = TelegramUser::where(
            'telegram_id',
            $telegramId
        )->first();

        if (!$user) {
            throw new RuntimeException(
                'Telegram user is not registered.'
            );
        }

        /*
         * اطلاعات کاربر را در صورت تغییر به‌روزرسانی می‌کنیم.
         */
        $user->update([
            'username' => $telegramData['username'] ?? $user->username,
            'first_name' => $telegramData['first_name'] ?? $user->first_name,
            'last_name' => $telegramData['last_name'] ?? $user->last_name,
        ]);

        return $user->fresh();
    }
    /**
 * احراز هویت با Session یا اطلاعات اولیه تلگرام
 */
public function authenticateRequest(Request $request): TelegramUser
{
    // ابتدا نشست قبلی را بررسی می‌کنیم
    $userId = $request->session()->get('telegram_user_id');

    if ($userId) {
        $user = TelegramUser::find($userId);

        if ($user) {
            return $user;
        }
    }

    // اگر نشست وجود ندارد، اطلاعات تلگرام لازم است
    $initData = $request->input('init_data');

    if (!is_string($initData) || $initData === '') {
        throw new RuntimeException(
            'نشست معتبر نیست؛ لطفاً ابتدا از طریق تلگرام وارد شوید.'
        );
    }

    // اعتبارسنجی واقعی امضای تلگرام
    $user = $this->authenticate($initData);

    // ایجاد نشست پس از احراز هویت موفق
    $request->session()->regenerate();
    $request->session()->put('telegram_user_id', $user->id);

    return $user;
}
}