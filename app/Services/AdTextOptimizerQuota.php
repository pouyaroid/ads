<?php

namespace App\Services;

use App\Models\TelegramUser;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class AdTextOptimizerQuota
{
    public const DAILY_LIMIT = 2;

    public const TIMEZONE = 'Asia/Tehran';

    private const TABLE = 'ad_text_optimizer_usage';

    public function isAdmin(TelegramUser $user): bool
    {
        $adminId = (string) config('services.telegram.admin_id');

        return $adminId !== '' && $adminId === (string) $user->telegram_id;
    }

    public function status(TelegramUser $user): array
    {
        $now = CarbonImmutable::now(self::TIMEZONE);
        $admin = $this->isAdmin($user);

        $used = $admin ? 0 : (int) DB::table(self::TABLE)
            ->where('telegram_user_id', $user->id)
            ->where('usage_date', $now->toDateString())
            ->value('request_count');

        return [
            'unlimited' => $admin,
            'daily_limit' => $admin ? null : self::DAILY_LIMIT,
            'remaining' => $admin ? null : max(0, self::DAILY_LIMIT - $used),
            'reset_at' => $now->startOfDay()->addDay()->toIso8601String(),
        ];
    }

    /**
     * Atomically reserve one outbound request, even with concurrent requests.
     * Reserve before network I/O; no database lock is held during the AI call.
     */
    public function reserve(TelegramUser $user): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        $date = CarbonImmutable::now(self::TIMEZONE)->toDateString();

        DB::table(self::TABLE)->insertOrIgnore([
            'telegram_user_id' => $user->id,
            'usage_date' => $date,
            'request_count' => 0,
        ]);

        return DB::table(self::TABLE)
            ->where('telegram_user_id', $user->id)
            ->where('usage_date', $date)
            ->where('request_count', '<', self::DAILY_LIMIT)
            ->increment('request_count') === 1;
    }
}
