<?php

namespace App\Services;

use App\Models\ForceJoinChannel;
use App\Models\ForceJoinSetting;
use App\Models\TelegramUser;
use Illuminate\Support\Facades\Log;
use Throwable;

class ForceJoinService
{
    public function __construct(
        protected TelegramService $telegramService
    ) {
    }

    public function isEnabled(): bool
    {
        return ForceJoinSetting::current()->is_enabled;
    }

    public function isAdmin(int $telegramId): bool
    {
        $adminId = config('services.telegram.admin_id');

        return $adminId !== null
            && (string) $telegramId === (string) $adminId;
    }

    public function check(int $telegramId): array
    {
        if ($this->isAdmin($telegramId)) {
            return $this->allowed();
        }

        $settings = ForceJoinSetting::current();

        if (!$settings->is_enabled) {
            return $this->allowed();
        }

        if (!$settings->check_existing_users) {
            $verified = TelegramUser::where(
                'telegram_id',
                $telegramId
            )
                ->whereNotNull('contact_verified_at')
                ->whereNotNull('phone')
                ->where('phone', '!=', '')
                ->exists();

            if ($verified) {
                return $this->allowed();
            }
        }

        $channels = ForceJoinChannel::active()
            ->ordered()
            ->get();

        if ($channels->isEmpty()) {
            return $this->allowed();
        }

        $missingChannels = [];

        foreach ($channels as $channel) {
            try {
                $response = $this->telegramService->call(
                    'getChatMember',
                    [
                        'chat_id' => $channel->channel_id,
                        'user_id' => $telegramId,
                    ]
                );

                $member = $response['result'] ?? [];

                $status = $member['status'] ?? null;

                $isMember = match ($status) {
                    'creator', 'administrator', 'member' => true,
                    'restricted' => ($member['is_member'] ?? false) === true,
                    'left', 'kicked' => false,
                    default => null,
                };

                if ($isMember === null) {
                    Log::warning('Unknown Force Join status', [
                        'channel_id' => $channel->channel_id,
                    ]);

                    return $this->unavailable();
                }

                if (!$isMember) {
                    $missingChannels[] = $channel;
                }
            } catch (Throwable $e) {
                Log::error('Force Join check failed', [
                    'channel_id' => $channel->channel_id,
                    'exception' => get_class($e),
                ]);

                return $this->unavailable();
            }
        }

        if (empty($missingChannels)) {
            return $this->allowed();
        }

        return [
            'allowed' => false,
            'error' => false,
            'channels' => $missingChannels,
        ];
    }

    public function sendJoinMessage(
        int|string $chatId,
        array $channels
    ): void {
        $settings = ForceJoinSetting::current();

        $keyboard = [];

        foreach ($channels as $channel) {
            $keyboard[] = [
                [
                    'text' => $channel->button_text
                        ?: '📢 عضویت در ' . $channel->title,

                    'url' => $channel->invite_link,
                ],
            ];
        }

        $keyboard[] = [
            [
                'text' => $settings->check_button_text,
                'callback_data' => 'force_join_check',
            ],
        ];

        $this->telegramService->sendMessage(
            $chatId,
            $settings->message
                ?: 'لطفاً ابتدا در کانال‌های زیر عضو شوید.',
            [
                'inline_keyboard' => $keyboard,
            ]
        );
    }

    public function ensureJoined(
        int|string $chatId,
        int $telegramId
    ): bool {
        $result = $this->check($telegramId);

        if ($result['allowed']) {
            return true;
        }

        if ($result['error']) {
            $this->telegramService->sendMessage(
                $chatId,
                "⚠️ بررسی عضویت موقتاً امکان‌پذیر نیست.\n"
                . "لطفاً کمی بعد دوباره تلاش کنید.",
                [
                    'inline_keyboard' => [
                        [
                            [
                                'text' => '🔄 تلاش مجدد',
                                'callback_data' => 'force_join_check',
                            ],
                        ],
                    ],
                ]
            );

            return false;
        }

        $this->sendJoinMessage(
            $chatId,
            $result['channels']
        );

        return false;
    }

    private function allowed(): array
    {
        return [
            'allowed' => true,
            'error' => false,
            'channels' => [],
        ];
    }

    private function unavailable(): array
    {
        return [
            'allowed' => false,
            'error' => true,
            'channels' => [],
        ];
    }
}
