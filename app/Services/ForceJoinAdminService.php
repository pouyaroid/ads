<?php

namespace App\Services;

use App\Models\ForceJoinChannel;
use App\Models\ForceJoinSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class ForceJoinAdminService
{
    public function __construct(
        protected TelegramService $telegram,
        protected ForceJoinService $forceJoin
    ) {}

    private function stateKey(int $id): string
    {
        return 'force_join_admin_state_' . $id;
    }

    private function clearState(int $id): void
    {
        Cache::forget($this->stateKey($id));
    }

    private function send(
        int $chatId,
        string $text,
        array $keyboard = []
    ): void {
        $this->telegram->sendMessage(
            $chatId,
            $text,
            $keyboard
                ? ['inline_keyboard' => $keyboard]
                : null
        );
    }

    private function button(string $text, string $data): array
    {
        return [
            'text' => $text,
            'callback_data' => $data,
        ];
    }

    private function back(): array
    {
        return [
            [
                $this->button('🔙 بازگشت', 'fj_panel'),
            ],
        ];
    }

    public function showPanel(int $chatId): void
    {
        if (!$this->forceJoin->isAdmin($chatId)) {
            return;
        }

        $this->clearState($chatId);

        $settings = ForceJoinSetting::current();

        $total = ForceJoinChannel::count();
        $active = ForceJoinChannel::active()->count();

        $status = $settings->is_enabled
            ? '🟢 فعال'
            : '🔴 غیرفعال';

        $existing = $settings->check_existing_users
            ? '🟢 فعال'
            : '🔴 غیرفعال';

        $text = "🔐 مدیریت جوین اجباری\n\n"
            . "⚙️ وضعیت سیستم: {$status}\n\n"
            . "📢 تعداد کانال‌ها: {$total}\n"
            . "✅ کانال‌های فعال: {$active}\n\n"
            . "👥 بررسی کاربران قدیمی: {$existing}\n\n"
            . "گزینه موردنظر را انتخاب کنید.";

        $this->send($chatId, $text, [
            [
                $this->button(
                    $settings->is_enabled
                        ? '🔴 خاموش کردن جوین اجباری'
                        : '🟢 روشن کردن جوین اجباری',
                    $settings->is_enabled
                        ? 'fj_disable'
                        : 'fj_enable'
                ),
            ],
            [
                $this->button('➕ افزودن کانال', 'fj_add'),
                $this->button('📋 مدیریت کانال‌ها', 'fj_list'),
            ],
            [
                $this->button('✏️ ویرایش پیام عضویت', 'fj_message'),
            ],
            [
                $this->button('👁 پیش‌نمایش پیام', 'fj_preview'),
            ],
            [
                $this->button(
                    $settings->check_existing_users
                        ? '🔴 لغو بررسی کاربران قدیمی'
                        : '🟢 بررسی کاربران قدیمی',
                    $settings->check_existing_users
                        ? 'fj_existing_off'
                        : 'fj_existing_on'
                ),
            ],
            [
                $this->button('🔄 بروزرسانی', 'fj_panel'),
            ],
            [
                $this->button(
                    '🔙 بازگشت به پنل مدیریت',
                    'admin_stories_back'
                ),
            ],
        ]);
    }

    public function handleCallback(array $callback): bool
    {
        $data = $callback['data'] ?? '';

        if (!str_starts_with($data, 'fj_')) {
            return false;
        }

        $id = (int) ($callback['from']['id'] ?? 0);
        $chatId = (int) ($callback['message']['chat']['id'] ?? 0);
        $type = $callback['message']['chat']['type'] ?? '';

        if (
            !$this->forceJoin->isAdmin($id)
            || $id !== $chatId
            || $type !== 'private'
        ) {
            $this->telegram->answerCallbackQuery(
                $callback['id'],
                '⛔ دسترسی ندارید.'
            );

            return true;
        }

        $this->telegram->answerCallbackQuery($callback['id']);

        $this->clearState($id);

        $settings = ForceJoinSetting::current();

        switch ($data) {
            case 'fj_panel':
                $this->showPanel($id);
                break;

            case 'fj_enable':

                if (!ForceJoinChannel::active()->exists()) {
                    $this->send(
                        $id,
                        '⚠️ ابتدا یک کانال فعال اضافه کنید.',
                        $this->back()
                    );

                    break;
                }

                $settings->update(['is_enabled' => true]);

                $this->showPanel($id);
                break;

            case 'fj_disable':

                $settings->update(['is_enabled' => false]);

                $this->showPanel($id);
                break;

            case 'fj_existing_on':
            case 'fj_existing_off':

                $settings->update([
                    'check_existing_users' => $data === 'fj_existing_on',
                ]);

                $this->showPanel($id);
                break;

            case 'fj_add':

                Cache::put(
                    $this->stateKey($id),
                    'add_channel',
                    now()->addMinutes(10)
                );

                $this->send(
                    $id,
                    "➕ افزودن کانال\n\n"
                    . "ابتدا ربات را ادمین کانال کنید.\n\n"
                    . "آیدی کانال عمومی را ارسال کنید.\n"
                    . "مثال: @YourChannel\n\n"
                    . "برای کانال خصوصی شناسه عددی را بفرستید.\n"
                    . "مثال: -1001234567890\n\n"
                    . "لغو عملیات: /cancel",
                    $this->back()
                );

                break;

            case 'fj_message':

                Cache::put(
                    $this->stateKey($id),
                    'edit_message',
                    now()->addMinutes(10)
                );

                $this->send(
                    $id,
                    "✏️ متن جدید پیام عضویت را ارسال کنید.\n\n"
                    . "لغو عملیات: /cancel",
                    $this->back()
                );

                break;

            case 'fj_preview':

                $channels = ForceJoinChannel::active()
                    ->ordered()
                    ->get();

                if ($channels->isEmpty()) {
                    $this->send(
                        $id,
                        '⚠️ هیچ کانال فعالی وجود ندارد.',
                        $this->back()
                    );

                    break;
                }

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
                    $this->button(
                        $settings->check_button_text,
                        'fj_panel'
                    ),
                ];

                $this->send(
                    $id,
                    $settings->message ?: 'لطفاً عضو کانال شوید.',
                    $keyboard
                );

                break;

            case 'fj_list':

                $this->showChannels($id);
                break;

            default:

                $this->manageChannel($id, $data);
                break;
        }

        return true;
    }

    public function handleMessage(array $message): bool
    {
        $id = (int) ($message['from']['id'] ?? 0);
        $chatId = (int) ($message['chat']['id'] ?? 0);

        if (
            !$this->forceJoin->isAdmin($id)
            || $id !== $chatId
            || ($message['chat']['type'] ?? '') !== 'private'
        ) {
            return false;
        }

        $state = Cache::get($this->stateKey($id));

        if (!$state) {
            return false;
        }

        $text = trim($message['text'] ?? '');

        if ($text === '/cancel') {
            $this->showPanel($id);
            return true;
        }

        if (str_starts_with($text, '/')) {
            $this->clearState($id);
            return false;
        }

        if ($state === 'add_channel') {
            $this->addChannel($id, $text);
            return true;
        }

        if ($state === 'edit_message') {

            if ($text === '' || mb_strlen($text) > 4000) {
                $this->send(
                    $id,
                    '❌ متن باید بین ۱ تا ۴۰۰۰ کاراکتر باشد.',
                    $this->back()
                );

                return true;
            }

            ForceJoinSetting::current()->update([
                'message' => $text,
            ]);

            $this->clearState($id);

            $this->send($id, '✅ پیام جدید ذخیره شد.');

            $this->showPanel($id);

            return true;
        }

        return false;
    }

    private function addChannel(int $id, string $input): void
    {
        if (
            preg_match(
                '~^https?://t\.me/([a-zA-Z0-9_]+)/?$~',
                $input,
                $matches
            )
        ) {
            $input = '@' . $matches[1];
        }

        if (
            !preg_match('/^@[A-Za-z0-9_]{5,32}$/', $input)
            && !preg_match('/^-100[0-9]+$/', $input)
        ) {
            $this->send(
                $id,
                "❌ فرمت آیدی صحیح نیست.\n\n"
                . "مثال: @YourChannel",
                $this->back()
            );

            return;
        }

        try {
            $chat = $this->telegram->call('getChat', [
                'chat_id' => $input,
            ])['result'];

            if (($chat['type'] ?? '') !== 'channel') {
                $this->send(
                    $id,
                    '❌ فقط کانال تلگرام قابل ثبت است.',
                    $this->back()
                );

                return;
            }

            if (
                ForceJoinChannel::where(
                    'channel_id',
                    $chat['id']
                )->exists()
            ) {
                $this->send(
                    $id,
                    '⚠️ این کانال قبلاً ثبت شده است.',
                    $this->back()
                );

                return;
            }

            $bot = $this->telegram->call('getMe')['result'];

            $member = $this->telegram->call(
                'getChatMember',
                [
                    'chat_id' => $chat['id'],
                    'user_id' => $bot['id'],
                ]
            )['result'];

            if (
                !in_array(
                    $member['status'] ?? '',
                    ['administrator', 'creator'],
                    true
                )
            ) {
                $this->send(
                    $id,
                    '❌ ربات ادمین کانال نیست.',
                    $this->back()
                );

                return;
            }

            $username = $chat['username'] ?? null;

            if ($username) {
                $link = 'https://t.me/' . $username;
            } else {

                if (empty($member['can_invite_users'])) {
                    $this->send(
                        $id,
                        '❌ دسترسی Invite Users را برای ربات فعال کنید.',
                        $this->back()
                    );

                    return;
                }

                $invite = $this->telegram->call(
                    'createChatInviteLink',
                    [
                        'chat_id' => $chat['id'],
                        'name' => 'Force Join',
                    ]
                );

                $link = $invite['result']['invite_link'] ?? null;

                if (!$link) {
                    throw new \RuntimeException('Invite link unavailable');
                }
            }

            ForceJoinChannel::create([
                'channel_id' => $chat['id'],
                'title' => $chat['title'],
                'username' => $username,
                'invite_link' => $link,
                'is_active' => true,
                'sort_order' => (int) ForceJoinChannel::max('sort_order') + 1,
            ]);

        } catch (Throwable $e) {

            Log::error('Force Join channel registration failed', [
                'exception' => get_class($e),
            ]);

            $this->send(
                $id,
                "❌ ثبت کانال انجام نشد.\n\n"
                . "آیدی کانال و دسترسی ربات را بررسی کنید.",
                $this->back()
            );

            return;
        }

        $this->clearState($id);

        $this->send(
            $id,
            "✅ کانال با موفقیت اضافه شد.\n\n"
            . "📢 نام: " . $chat['title'] . "\n"
            . "🆔 شناسه: " . $chat['id']
        );

        $this->showPanel($id);
    }

    private function showChannels(int $id): void
    {
        $channels = ForceJoinChannel::ordered()->get();

        $keyboard = [];

        foreach ($channels as $channel) {
            $status = $channel->is_active ? '🟢' : '🔴';

            $keyboard[] = [
                $this->button(
                    $status . ' ' . $channel->title,
                    'fj_view_' . $channel->id
                ),
            ];
        }

        $keyboard[] = [
            $this->button('🔙 بازگشت', 'fj_panel'),
        ];

        $this->send(
            $id,
            $channels->isEmpty()
                ? '📭 هنوز هیچ کانالی ثبت نشده است.'
                : '📋 کانال موردنظر را انتخاب کنید.',
            $keyboard
        );
    }

    private function manageChannel(int $id, string $data): void
    {
        if (!preg_match(
            '/^fj_(view|activate|deactivate|delete|confirm)_([0-9]+)$/',
            $data,
            $matches
        )) {
            return;
        }

        $action = $matches[1];

        $channel = ForceJoinChannel::find($matches[2]);

        if (!$channel) {
            $this->send(
                $id,
                '❌ کانال پیدا نشد.',
                $this->back()
            );

            return;
        }

        if ($action === 'activate' || $action === 'deactivate') {

            $channel->update([
                'is_active' => $action === 'activate',
            ]);

            $this->disableIfEmpty();
            $this->showChannels($id);

            return;
        }

        if ($action === 'delete') {

            $this->send(
                $id,
                "⚠️ از حذف این کانال مطمئن هستید؟\n\n"
                . $channel->title,
                [
                    [
                        $this->button(
                            '✅ تأیید حذف',
                            'fj_confirm_' . $channel->id
                        ),
                        $this->button('❌ انصراف', 'fj_list'),
                    ],
                ]
            );

            return;
        }

        if ($action === 'confirm') {

            $channel->delete();

            $this->disableIfEmpty();

            $this->send($id, '✅ کانال از لیست حذف شد.');

            $this->showChannels($id);

            return;
        }

        $status = $channel->is_active ? '🟢 فعال' : '🔴 غیرفعال';

        $this->send(
            $id,
            "📢 " . $channel->title . "\n\n"
            . "🆔 " . $channel->channel_id . "\n\n"
            . "وضعیت: " . $status,
            [
                [
                    [
                        'text' => '🔗 مشاهده کانال',
                        'url' => $channel->invite_link,
                    ],
                ],
                [
                    $this->button(
                        $channel->is_active
                            ? '🔴 غیرفعال کردن'
                            : '🟢 فعال کردن',
                        ($channel->is_active
                            ? 'fj_deactivate_'
                            : 'fj_activate_') . $channel->id
                    ),
                ],
                [
                    $this->button(
                        '🗑 حذف کانال',
                        'fj_delete_' . $channel->id
                    ),
                ],
                [
                    $this->button('🔙 بازگشت', 'fj_list'),
                ],
            ]
        );
    }

    private function disableIfEmpty(): void
    {
        if (!ForceJoinChannel::active()->exists()) {
            ForceJoinSetting::current()->update([
                'is_enabled' => false,
            ]);
        }
    }
}
