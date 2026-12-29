<?php

namespace App\Http\Controllers;

use App\Models\TelegramUser;
use App\Models\DepositRequest;
use App\Models\Wallet;
use App\Models\AdCampaign;
use App\Models\AdCampaignReport;
use App\Models\WalletTransaction;
use App\Models\Channel;
use App\Services\TelegramService;
use App\Models\TelegramAdsAd;
use App\Services\TelegramAdsService;
use App\Models\Story;
use App\Models\StoryItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Throwable;

class TelegramBotController extends Controller
{
    public function webhook(Request $request): JsonResponse
    {
        $secret = config('services.telegram.webhook_secret');

        if (
            $secret &&
            $request->header('X-Telegram-Bot-Api-Secret-Token') !== $secret
        ) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 401);
        }

        $update = $request->all();

        Log::info('Telegram update received', [
            'update_id' => $update['update_id'] ?? null,
        ]);

        if ($secret && app(\App\Services\PlanAdmin::class)->handle($update)) {
            return response()->json(['ok' => true]);
        }

        $telegramService = app(TelegramService::class);

        if ($secret && hash_equals((string) $secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token'))
            && app(\App\Services\PricingAdminService::class)->handle($update)) {
            return response()->json(['ok' => true]);
        }

        // Manual wallet operations require an authenticated private webhook.
        if ($secret && hash_equals((string) $secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token'))
            && app(\App\Services\WalletAdminService::class)->handle($update)) {
            return response()->json(['ok' => true]);
        }

        // ========== FORCE JOIN ADMIN START ==========

        $forceJoinAdmin = app(
            \App\Services\ForceJoinAdminService::class
        );

        if (
            isset($update['callback_query']) &&
            $forceJoinAdmin->handleCallback(
                $update['callback_query']
            )
        ) {
            return response()->json(['ok' => true]);
        }

        if (
            isset($update['message']) &&
            $forceJoinAdmin->handleMessage(
                $update['message']
            )
        ) {
            return response()->json(['ok' => true]);
        }

        // ========== FORCE JOIN ADMIN END ==========

        // ========== FORCE JOIN USER START ==========

        $forceJoin = app(
            \App\Services\ForceJoinService::class
        );

        $forceJoinPassed = false;

        // بررسی دکمه عضو شدم
        if (
            ($update['callback_query']['data'] ?? '')
            === 'force_join_check'
        ) {
            $callback = $update['callback_query'];

            $callbackId = $callback['id'];

            $userId = (int) (
                $callback['from']['id'] ?? 0
            );

            $privateChatId = (int) (
                $callback['message']['chat']['id'] ?? 0
            );

            $chatType = $callback['message']['chat']['type'] ?? '';

            if (
                !$userId ||
                $userId !== $privateChatId ||
                $chatType !== 'private'
            ) {
                return response()->json(['ok' => true]);
            }

            $result = $forceJoin->check($userId);

            if ($result['error']) {
                try {
                    $telegramService->answerCallbackQuery(
                        $callbackId,
                        '⚠️ بررسی عضویت موقتاً امکان‌پذیر نیست.'
                    );
                } catch (Throwable $e) {
                    Log::warning('Force Join callback expired.');
                }

                return response()->json(['ok' => true]);
            }

            if (!$result['allowed']) {
                $settings = \App\Models\ForceJoinSetting::current();

                try {
                    $telegramService->answerCallbackQuery(
                        $callbackId,
                        mb_substr($settings->not_joined_message, 0, 200)
                    );
                } catch (Throwable $e) {
                    Log::warning('Force Join callback expired.');
                }

                $forceJoin->sendJoinMessage(
                    $privateChatId,
                    $result['channels']
                );

                return response()->json(['ok' => true]);
            }

            try {
                $telegramService->answerCallbackQuery(
                    $callbackId,
                    '✅ می‌توانید ادامه دهید.'
                );
            } catch (Throwable $e) {
                Log::warning('Force Join callback expired.');
            }

            // حذف دکمه‌های پیام قبلی
            try {
                $telegramService->call(
                    'editMessageReplyMarkup',
                    [
                        'chat_id' => $privateChatId,
                        'message_id' => $callback['message']['message_id'],
                        'reply_markup' => json_encode([
                            'inline_keyboard' => [],
                        ]),
                    ]
                );
            } catch (Throwable $e) {
                Log::warning('Force Join keyboard removal failed.');
            }

            // ادامه مسیر استاندارد استارت ربات
            $update['message'] = [
                'chat' => $callback['message']['chat'],
                'from' => $callback['from'],
                'text' => '/start',
            ];

            unset($update['callback_query']);

            $forceJoinPassed = true;
        }

        // بررسی عضویت قبل از استارت و دریافت شماره
        if (
            !$forceJoinPassed &&
            isset($update['message'])
        ) {
            $incoming = $update['message'];

            $incomingText = trim(
                $incoming['text'] ?? ''
            );

            $incomingUserId = (int) (
                $incoming['from']['id'] ?? 0
            );

            $incomingChatId = (int) (
                $incoming['chat']['id'] ?? 0
            );

            $incomingType = $incoming['chat']['type'] ?? '';

            $isStart = $incomingText === '/start';

            $isContact = isset($incoming['contact']);

            if ($isStart || $isContact) {

                if (
                    !$incomingUserId ||
                    $incomingUserId !== $incomingChatId ||
                    $incomingType !== 'private'
                ) {
                    return response()->json(['ok' => true]);
                }

                if (!$forceJoin->ensureJoined(
                    $incomingChatId,
                    $incomingUserId
                )) {
                    return response()->json(['ok' => true]);
                }
            }
        }

        // ========== FORCE JOIN USER END ==========



       // پردازش کلیک دکمه‌های مدیر

        // پردازش کلیک دکمه‌های مدیر
        if (isset($update['callback_query'])) {
            $callbackData = $update['callback_query']['data'] ?? '';

           if (str_starts_with($callbackData, 'telegram_ads_')) {
    $this->handleTelegramAdsCallback(
        $update['callback_query'],
        $telegramService
    );
} elseif (str_starts_with($callbackData, 'campaign_')) {
    $this->handleCampaignCallback(
        $update['callback_query'],
        $telegramService
    );
} elseif (str_starts_with($callbackData, 'deposit_')) {
    $this->handleDepositCallback(
        $update['callback_query'],
        $telegramService
    );

            } elseif (str_starts_with($callbackData, 'admin_users_')) {
    $this->handleAdminUsersCallback(
        $update['callback_query'],
        $telegramService
    );
} elseif (str_starts_with($callbackData, 'admin_channels_')) {
    $this->handleAdminChannelsCallback(
        $update['callback_query'],
        $telegramService
    );
} elseif (str_starts_with($callbackData, 'admin_stories_')) {
    $this->handleAdminStoriesCallback(
        $update['callback_query'],
        $telegramService
    );
}

            return response()->json(['ok' => true]);
        }


        $message = $update['message'] ?? null;

        if (!$message) {
            return response()->json(['ok' => true]);
        }

        $chatId = $message['chat']['id'] ?? null;
        $from = $message['from'] ?? [];

        if (!$chatId || empty($from['id'])) {
            return response()->json(['ok' => true]);
        }

        $telegramId = (int) $from['id'];

        if (app(\App\Services\CampaignReceipt::class)->handle($message)) {
            return response()->json(['ok' => true]);
        }

        // لینک اختصاصی درخواست شارژ
        if (isset($message['text'])) {
            $text = trim($message['text']);

            if (preg_match('/^\/start\s+deposit_([A-Za-z0-9_-]+)$/', $text, $matches)) {
                $trackingCode = $matches[1];

                $user = TelegramUser::where('telegram_id', $telegramId)->first();

                if (!$user) {
                    $telegramService->sendMessage(
                        $chatId,
                        "❌ ابتدا باید شماره موبایل خود را تأیید کنید.\n\n/start را ارسال کنید."
                    );

                    return response()->json(['ok' => true]);
                }

                $deposit = DepositRequest::where('tracking_code', $trackingCode)
                    ->where('telegram_user_id', $user->id)
                    ->first();

                if (!$deposit) {
                    $telegramService->sendMessage(
                        $chatId,
                        "❌ درخواست شارژ معتبر نیست یا متعلق به حساب شما نیست."
                    );

                    return response()->json(['ok' => true]);
                }

                if ($deposit->status === 'pending') {
                    $deposit->update([
                        'status' => 'awaiting_receipt',
                    ]);
                } elseif ($deposit->status !== 'awaiting_receipt') {
                    $telegramService->sendMessage(
                        $chatId,
                        "این درخواست قبلاً تعیین تکلیف شده یا امکان ارسال رسید برای آن وجود ندارد."
                    );

                    return response()->json(['ok' => true]);
                }

                $telegramService->sendMessage(
                    $chatId,
                    "✅ درخواست شارژ شما شناسایی شد.\n\n"
                    . "کد رهگیری: {$deposit->tracking_code}\n"
                    . "مبلغ: " . number_format($deposit->amount) . " تومان\n\n"
                    . "لطفاً تصویر رسید پرداخت را در پاسخ به همین پیام ارسال کنید.",
                    ['force_reply' => true]
                );

                return response()->json(['ok' => true]);
            }
        }
        
// سوالات متداول و قوانین
if (isset($message['text']) && trim($message['text']) === '❓ سوالات متداول و قوانین') {
    $telegramService->sendMessage(
        $chatId,
        "❓ سوالات متداول و قوانین ادز با ما\n\n"
        . "🔹 چطور تبلیغ ثبت کنم؟\n"
        . "از طریق ربات وارد پنل تبلیغات شوید و کمپین موردنظر خود را ثبت کنید.\n\n"
        . "🔹 حداقل بودجه تبلیغات چقدر است؟\n"
        . "حداقل بودجه شروع کمپین " . \App\Models\PaymentSetting::displayAmount(\App\Models\PaymentSetting::minimumAmount()) . " تومان است.\n\n"
        . "🔹 با این بودجه چقدر بازدید می‌گیرم؟\n"
        . "میزان بازدید به نوع تبلیغ، کلمات کلیدی و شرایط کمپین بستگی دارد و مقدار آن می‌تواند متفاوت باشد.\n\n"
        . "🔹 تبلیغ چه زمانی منتشر می‌شود؟\n"
        . "پس از ثبت کمپین، درخواست شما بررسی می‌شود و پس از تأیید و طی مراحل لازم، تبلیغ فعال خواهد شد.\n\n"
        . "🔹 قوانین تبلیغات در ادز با ما چیست؟\n"
        . "کلیه تبلیغات ارائه‌شده در ادز با ما براساس قوانین و سیاست‌های تبلیغاتی تلگرام بررسی و اجرا می‌شوند. ما متعهد هستیم در تمام مراحل فعالیت خود در چارچوب این قوانین عمل کنیم.\n\n"
        . "🔹 آیا انتشار همه تبلیغات تضمین شده است؟\n"
        . "خیر؛ هر تبلیغ باید شرایط و ضوابط تلگرام را داشته باشد و تأیید نهایی آن تابع بررسی و تصمیم تلگرام است.\n\n"
        . "🔹 چطور با پشتیبانی ارتباط بگیرم؟\n"
        . "برای راهنمایی، پیگیری کمپین یا طرح سوال، از دکمه زیر با تیم پشتیبانی در ارتباط باشید.",
        [
            'inline_keyboard' => [
                [
                    [
                        'text' => '💬 ارتباط با پشتیبانی',
                        'url' => 'https://t.me/payavpn_sp',
                    ],
                ],
            ],
        ]
    );

    return response()->json(['ok' => true]);
}
       // دریافت تصاویر استوری توسط مدیر
$storyAdminId = (string) config('services.telegram.admin_id');

if (
    $storyAdminId &&
    (string) $telegramId === $storyAdminId &&
    (string) $chatId === $storyAdminId &&
    ($message['chat']['type'] ?? '') === 'private' &&
    !empty($message['photo']) &&
    Cache::has('admin_stories_upload_' . $storyAdminId)
) {
    $storyId = Cache::get('admin_stories_upload_' . $storyAdminId);

    try {
        $photos = $message['photo'];
        $photo = end($photos);
        $fileId = $photo['file_id'] ?? null;

        if (!$fileId) {
            throw new \RuntimeException('Telegram photo file_id is missing.');
        }

        $imagePath = $telegramService->downloadPhoto($fileId);

        $story = Story::find($storyId);

        if (!$story) {
            Cache::forget('admin_stories_upload_' . $storyAdminId);
            throw new \RuntimeException('Story not found.');
        }

        $nextImageOrder = (int) $story->items()->max('sort_order') + 1;

        $story->items()->create([
            'image_path' => $imagePath,
            'sort_order' => $nextImageOrder,
        ]);

        $imageCount = $story->items()->count();

        $telegramService->sendMessage(
            $chatId,
            "✅ تصویر شماره {$imageCount} به استوری اضافه شد.\n\n"
            . "برای افزودن تصاویر بیشتر، عکس بعدی را ارسال کن.\n"
            . "برای پایان، کلمه «پایان» را بفرست."
        );

    } catch (Throwable $e) {
        Log::error('Story image upload failed', [
            'story_id' => $storyId,
            'error' => $e->getMessage(),
        ]);

        $telegramService->sendMessage(
            $chatId,
            '❌ ذخیره تصویر انجام نشد. لطفاً دوباره تلاش کن.'
        );
    }

    return response()->json(['ok' => true]);
}
        // دریافت تصویر رسید
        if (!empty($message['photo'])) {
            $user = TelegramUser::where('telegram_id', $telegramId)->first();

            if (!$user) {
                $telegramService->sendMessage(
                    $chatId,
                    "❌ حساب کاربری شما شناسایی نشد. ابتدا /start را ارسال کنید."
                );

                return response()->json(['ok' => true]);
            }

            $requestQuery = DepositRequest::where('telegram_user_id', $user->id)
                ->where('status', 'awaiting_receipt');
            $reply = $message['reply_to_message'] ?? [];
            if (($reply['from']['is_bot'] ?? false) && preg_match('/کد رهگیری: (DEP-[A-Za-z0-9]+)/u', $reply['text'] ?? '', $walletMatch)) {
                $requestQuery->where('tracking_code', $walletMatch[1]);
            }
            $deposit = $requestQuery->latest('id')->first();

            if (!$deposit) {
                $alreadySubmitted = DepositRequest::where('telegram_user_id', $user->id)
                    ->where('status', 'submitted')
                    ->latest('id')
                    ->first();

                if ($alreadySubmitted) {
                    $telegramService->sendMessage(
                        $chatId,
                        "✅ رسید درخواست شارژ شما قبلاً دریافت شده است.\n\nنیازی به ارسال مجدد نیست."
                    );
                } else {
                    $telegramService->sendMessage(
                        $chatId,
                        "❌ درخواست شارژ فعالی برای دریافت رسید پیدا نشد."
                    );
                }

                return response()->json(['ok' => true]);
            }

            $photos = $message['photo'];
            $photo = end($photos);

            $fileId = $photo['file_id'] ?? null;
            $messageId = $message['message_id'] ?? null;

            if (!$fileId || !$messageId) {
                $telegramService->sendMessage(
                    $chatId,
                    "❌ دریافت تصویر با مشکل مواجه شد. لطفاً دوباره ارسال کنید."
                );

                return response()->json(['ok' => true]);
            }

            $adminId = config('services.telegram.admin_id');

            if (!$adminId) {
                Log::error('Telegram admin ID is not configured.');

                $telegramService->sendMessage(
                    $chatId,
                    "❌ سامانه در حال حاضر امکان ثبت رسید را ندارد. لطفاً کمی بعد تلاش کنید."
                );

                return response()->json(['ok' => true]);
            }

            $caption = "💳 درخواست شارژ جدید\n\n"
                . "کد رهگیری: {$deposit->tracking_code}\n"
                . "مبلغ: " . number_format($deposit->amount) . " تومان\n"
                . "نام: " . ($user->first_name ?? '-') . "\n"
                . "نام کاربری: " . (
                    $user->username ? '@' . $user->username : '-'
                ) . "\n"
                . "شناسه تلگرام: {$user->telegram_id}\n"
                . "شناسه درخواست: {$deposit->id}";

            $keyboard = [
                'inline_keyboard' => [
                    [
                        [
                            'text' => '✅ تأیید شارژ',
                            'callback_data' => 'deposit_approve_' . $deposit->id,
                        ],
                        [
                            'text' => '❌ رد شارژ',
                            'callback_data' => 'deposit_reject_' . $deposit->id,
                        ],
                    ],
                ],
            ];

            try {
                $telegramService->sendPhoto(
                    $adminId,
                    $fileId,
                    $caption,
                    $keyboard
                );

                $deposit->update([
                    'telegram_file_id' => $fileId,
                    'telegram_message_id' => $messageId,
                    'status' => 'submitted',
                    'submitted_at' => Carbon::now(),
                ]);

                Log::info('Deposit receipt forwarded to admin', [
                    'deposit_id' => $deposit->id,
                    'tracking_code' => $deposit->tracking_code,
                ]);

                $telegramService->sendMessage(
                    $chatId,
                    "✅ رسید شما با موفقیت دریافت و برای بررسی ارسال شد.\n\n"
                    . "کد رهگیری: {$deposit->tracking_code}\n"
                    . "مبلغ: " . number_format($deposit->amount) . " تومان\n\n"
                    . "رسید دریافت شد؛ نیازی به ارسال مجدد نیست."
                );

            } catch (Throwable $e) {
                Log::error('Failed to forward deposit receipt', [
                    'deposit_id' => $deposit->id,
                    'error' => $e->getMessage(),
                ]);

                try {
                    $telegramService->sendMessage(
                        $chatId,
                        "❌ در ارسال رسید مشکلی پیش آمد. لطفاً چند دقیقه دیگر دوباره تلاش کنید."
                    );
                } catch (Throwable $sendError) {
                    Log::error('Failed to notify user about receipt error', [
                        'error' => $sendError->getMessage(),
                    ]);
                }
            }

            return response()->json(['ok' => true]);
        }
                // پایان دریافت تصاویر استوری
        $storyAdminId = (string) config('services.telegram.admin_id');

        if (
            $storyAdminId &&
            (string) $telegramId === $storyAdminId &&
            (string) $chatId === $storyAdminId &&
            ($message['chat']['type'] ?? '') === 'private' &&
            isset($message['text']) &&
            trim($message['text']) === 'پایان'
        ) {
            $storyId = Cache::get('admin_stories_upload_' . $storyAdminId);

            if (!$storyId) {
                $telegramService->sendMessage(
                    $chatId,
                    '❌ در حال حاضر استوری در حال ساختی وجود ندارد.'
                );

                return response()->json(['ok' => true]);
            }

            $story = Story::with('items')->find($storyId);

            Cache::forget('admin_stories_upload_' . $storyAdminId);

            if (!$story || $story->items->isEmpty()) {
                if ($story) {
                    $story->delete();
                }

                $telegramService->sendMessage(
                    $chatId,
                    '❌ هیچ تصویری برای استوری ثبت نشده بود؛ ساخت استوری لغو شد.'
                );

                return response()->json(['ok' => true]);
            }

                       Cache::put(
                'admin_stories_details_' . $storyAdminId,
                [
                    'story_id' => $story->id,
                    'step' => 'title',
                ],
                now()->addMinutes(30)
            );

            $telegramService->sendMessage(
                $chatId,
                "✅ دریافت تصاویر استوری تمام شد.\n\n"
                . "تعداد تصاویر: " . $story->items->count() . "\n\n"
                . "حالا عنوان استوری را ارسال کن.\n"
                . "برای بدون عنوان گذاشتن، «رد کردن» را بفرست."
            );

            return response()->json(['ok' => true]);
        }
        // دریافت عنوان و توضیحات استوری
        $detailsAdminId = (string) config('services.telegram.admin_id');

        if (
            $detailsAdminId &&
            (string) $telegramId === $detailsAdminId &&
            (string) $chatId === $detailsAdminId &&
            ($message['chat']['type'] ?? '') === 'private' &&
            isset($message['text'])
        ) {
            $detailsKey = 'admin_stories_details_' . $detailsAdminId;
            $details = Cache::get($detailsKey);

            if ($details) {
                $story = Story::find($details['story_id'] ?? 0);

                if (!$story) {
                    Cache::forget($detailsKey);

                    $telegramService->sendMessage(
                        $chatId,
                        '❌ استوری موردنظر پیدا نشد.'
                    );

                    return response()->json(['ok' => true]);
                }

                $text = trim($message['text']);

                if (($details['step'] ?? '') === 'title') {
                    $story->update([
                        'title' => $text === 'رد کردن' ? null : $text,
                    ]);

                    Cache::put(
                        $detailsKey,
                        [
                            'story_id' => $story->id,
                            'step' => 'description',
                        ],
                        now()->addMinutes(30)
                    );

                    $telegramService->sendMessage(
                        $chatId,
                        "عنوان استوری ثبت شد.\n\n"
                        . "حالا توضیحات استوری را ارسال کن.\n"
                        . "برای بدون توضیحات گذاشتن، «رد کردن» را بفرست."
                    );

                    return response()->json(['ok' => true]);
                }

                if (($details['step'] ?? '') === 'description') {
                    $story->update([
                        'description' => $text === 'رد کردن' ? null : $text,
                    ]);

                    Cache::forget($detailsKey);

                                      $telegramService->sendMessage(
                        $chatId,
                        "✅ اطلاعات استوری با موفقیت ثبت شد.\n\n"
                        . "عنوان: " . ($story->title ?: 'بدون عنوان') . "\n"
                        . "توضیحات: " . ($story->description ?: 'بدون توضیحات') . "\n"
                        . "تعداد تصاویر: " . $story->items()->count() . "\n\n"
                        . "استوری فعلاً غیرفعال است.\n"
                        . "برای نمایش آن در مینی‌اپ، دکمه فعال‌سازی را بزن.",
                        [
                            'inline_keyboard' => [
                                [
                                    [
                                        'text' => '🟢 فعال‌سازی استوری',
                                        'callback_data' => 'admin_stories_activate_' . $story->id,
                                    ],
                                ],
                                [
                                    [
                                        'text' => '📖 بازگشت به مدیریت استوری‌ها',
                                        'callback_data' => 'admin_stories_list',
                                    ],
                                ],
                            ],
                        ]
                    );

                    return response()->json(['ok' => true]);
                }
            }
        }        
        // دریافت و ذخیره لینک تبلیغ زنده کمپین توسط مدیر
$liveUrlAdminId = (string) config('services.telegram.admin_id');

if (
    $liveUrlAdminId &&
    (string) $telegramId === $liveUrlAdminId &&
    ($message['chat']['type'] ?? '') === 'private' &&
    isset($message['text'])
) {
    $liveUrlKey = 'admin_campaign_live_url_' . $liveUrlAdminId;
    $liveUrlData = Cache::get($liveUrlKey);

    if ($liveUrlData) {
        $value = trim($message['text']);

        if ($value === 'لغو') {
            Cache::forget($liveUrlKey);

            $telegramService->sendMessage(
                $chatId,
                '❌ عملیات ثبت لینک لغو شد.'
            );

            return response()->json(['ok' => true]);
        }

        if (
            !filter_var($value, FILTER_VALIDATE_URL) ||
            strtolower((string) parse_url($value, PHP_URL_SCHEME)) !== 'https'
        ) {
            $telegramService->sendMessage(
                $chatId,
                "❌ لینک معتبر نیست.\n\nلطفاً آدرس کامل تبلیغ با HTTPS را ارسال کنید."
            );

            return response()->json(['ok' => true]);
        }

        AdCampaignReport::updateOrCreate(
            [
                'campaign_id' => $liveUrlData['campaign_id'],
            ],
            [
                'telegram_ads_live_url' => $value,
            ]
        );

        Cache::forget($liveUrlKey);

        $telegramService->sendMessage(
            $chatId,
            "✅ لینک تبلیغ زنده با موفقیت ذخیره شد.\n\n" .
            $value
        );

        return response()->json(['ok' => true]);
    }
}
 // دریافت اطلاعات گزارش کمپین توسط مدیر
$reportAdminId = (string) config('services.telegram.admin_id');

if (
    $reportAdminId &&
    (string) $telegramId === $reportAdminId &&
    ($message['chat']['type'] ?? '') === 'private' &&
    isset($message['text'])
) {
    $reportKey = 'admin_campaign_report_' . $reportAdminId;
    $reportData = Cache::get($reportKey);

    if ($reportData) {
        $value = trim($message['text']);
        $step = $reportData['step'] ?? '';

        if (in_array($step, ['views', 'clicks', 'actions'], true)) {
            if (!preg_match('/^\d+$/', $value)) {
                $telegramService->sendMessage(
                    $chatId,
                    '❌ لطفاً یک عدد صحیح و غیرمنفی وارد کنید.'
                );

                return response()->json(['ok' => true]);
            }

            $reportData['values'][$step] = (int) $value;

            $nextSteps = [
                'views' => [
                    'step' => 'clicks',
                    'prompt' => 'تعداد کلیک (Clicks) را ارسال کنید:',
                ],
                'clicks' => [
                    'step' => 'actions',
                    'prompt' => 'تعداد اقدام (Actions) را ارسال کنید:',
                ],
                'actions' => [
                    'step' => 'cvr',
                    'prompt' => 'نرخ تبدیل (CVR) را ارسال کنید. مثال: 25.6',
                ],
            ];

            $next = $nextSteps[$step];

            $reportData['step'] = $next['step'];

            Cache::put(
                $reportKey,
                $reportData,
                now()->addMinutes(15)
            );

            $telegramService->sendMessage(
                $chatId,
                "✅ ثبت شد.\n\n" . $next['prompt']
            );

            return response()->json(['ok' => true]);
        }

        if ($step === 'cvr') {
            if (
                !preg_match('/^\d+(?:\.\d{1,2})?$/', $value) ||
                (float) $value > 999999.99
            ) {
                $telegramService->sendMessage(
                    $chatId,
                    '❌ نرخ تبدیل نامعتبر است. یک عدد غیرمنفی با حداکثر دو رقم اعشار وارد کنید. مثال: 25.6'
                );

                return response()->json(['ok' => true]);
            }

            $reportData['values']['cvr'] = (float) $value;

            AdCampaignReport::updateOrCreate(
                [
                    'campaign_id' => $reportData['campaign_id'],
                ],
                $reportData['values']
            );

            DB::table('telegram_ad_syncs')->updateOrInsert(
                ['campaign_id' => $reportData['campaign_id']],
                ['manual_saved_at' => now('UTC')]
            );
            Cache::forget($reportKey);

            $telegramService->sendMessage(
                $chatId,
                "✅ آمار کمپین با موفقیت ذخیره شد.\n\n" .
                "بازدید: " . number_format($reportData['values']['views']) . "\n" .
                "کلیک: " . number_format($reportData['values']['clicks']) . "\n" .
                "اقدام: " . number_format($reportData['values']['actions']) . "\n" .
                "نرخ تبدیل: " . $reportData['values']['cvr'] . "%"
            );

            return response()->json(['ok' => true]);
        }
    }
}   


$adminId = (string) config('services.telegram.admin_id');

// شروع افزودن کانال به بانک
$channelPendingKey = 'admin_channels_pending_' . $adminId;

// مرحله دوم: دریافت دسته‌بندی و ذخیره کانال
$pendingChannel = \Illuminate\Support\Facades\Cache::get($channelPendingKey);

if (
    $adminId &&
    (string) $telegramId === $adminId &&
    ($message['chat']['type'] ?? '') === 'private' &&
    is_array($pendingChannel)
) {
    $category = trim((string) ($message['text'] ?? ''));

    if ($category === '' || mb_strlen($category) > 100) {
        $telegramService->sendMessage(
            $chatId,
            '❌ نام دسته‌بندی معتبر نیست. لطفاً نامی بین ۱ تا ۱۰۰ کاراکتر ارسال کنید.'
        );

        return response()->json(['ok' => true]);
    }

    try {
        Channel::updateOrCreate(
            ['username' => $pendingChannel['username']],
            [
                'category' => $category,
                'title' => $pendingChannel['title'],
                'members_count' => $pendingChannel['members_count'],
                'photo_file_id' => $pendingChannel['photo_file_id'],
                'photo_url' => null,
                'is_active' => true,
            ]
        );

        \Illuminate\Support\Facades\Cache::forget($channelPendingKey);

        $telegramService->sendMessage(
            $chatId,
            "✅ کانال با موفقیت به بانک اضافه شد.\n\n" .
            "عنوان: {$pendingChannel['title']}\n" .
            "آیدی: {$pendingChannel['username']}\n" .
            "دسته‌بندی: {$category}\n" .
            "تعداد اعضا: " . (
                $pendingChannel['members_count'] !== null
                    ? number_format($pendingChannel['members_count'])
                    : 'نامشخص'
            )
        );
    } catch (\Throwable $e) {
        \Log::error('Channel bank save error', [
            'error' => $e->getMessage(),
        ]);

        $telegramService->sendMessage(
            $chatId,
            '❌ ذخیره کانال انجام نشد. لطفاً لاگ سرور را بررسی کنید.'
        );
    }

    return response()->json(['ok' => true]);
}

// مرحله اول: دریافت آیدی کانال
if (
    $adminId &&
    (string) $telegramId === $adminId &&
    ($message['chat']['type'] ?? '') === 'private' &&
    \Illuminate\Support\Facades\Cache::pull('admin_channels_add_' . $adminId)
) {
    $username = trim((string) ($message['text'] ?? ''));
    $username = ltrim($username, '@');

    if (!preg_match('/^[a-zA-Z0-9_]{5,32}$/', $username)) {
        $telegramService->sendMessage(
            $chatId,
            '❌ آیدی کانال معتبر نیست. لطفاً آیدی عمومی مثل @payavpn1 ارسال کنید.'
        );

        return response()->json(['ok' => true]);
    }

    try {
        $chatResult = $telegramService->getChat('@' . $username);
        $channelData = $chatResult['result'] ?? [];

        $memberCount = null;

        try {
            $memberCount = $telegramService->getChatMemberCount('@' . $username);
        } catch (\Throwable $e) {
            \Log::warning('Could not get channel member count', [
                'username' => $username,
                'error' => $e->getMessage(),
            ]);
        }

        $photoFileId = $channelData['photo']['big_file_id']
            ?? $channelData['photo']['small_file_id']
            ?? null;

        $realUsername = '@' . ($channelData['username'] ?? $username);
        $title = $channelData['title'] ?? $realUsername;

        \Illuminate\Support\Facades\Cache::put(
            $channelPendingKey,
            [
                'username' => $realUsername,
                'title' => $title,
                'members_count' => $memberCount,
                'photo_file_id' => $photoFileId,
            ],
            now()->addMinutes(10)
        );

        $telegramService->sendMessage(
            $chatId,
            "✅ اطلاعات کانال دریافت شد.\n\n" .
            "عنوان: {$title}\n" .
            "آیدی: {$realUsername}\n" .
            "تعداد اعضا: " . (
                $memberCount !== null
                    ? number_format($memberCount)
                    : 'نامشخص'
            ) . "\n" .
            "عکس پروفایل: " . ($photoFileId ? 'دریافت شد' : 'ندارد') .
            "\n\nحالا نام دسته‌بندی این کانال را ارسال کنید."
        );
    } catch (\Throwable $e) {
        \Log::error('Telegram channel information error', [
            'username' => $username,
            'error' => $e->getMessage(),
        ]);

        $telegramService->sendMessage(
            $chatId,
            "❌ دریافت اطلاعات کانال از تلگرام ناموفق بود.\n\n" .
            "مطمئن شوید کانال عمومی است و آیدی آن صحیح است."
        );
    }

    return response()->json(['ok' => true]);
}


// جستجوی کاربران توسط مدیر
// $adminId = (string) config('services.telegram.admin_id');

if (
    $adminId &&
    (string) $telegramId === $adminId &&
    ($message['chat']['type'] ?? '') === 'private' &&
    \Illuminate\Support\Facades\Cache::pull('admin_users_search_' . $adminId)
) {
    $searchQuery = trim((string) ($message['text'] ?? ''));

    if ($searchQuery === '') {
        $telegramService->sendMessage(
            $chatId,
            'لطفاً یک عبارت برای جستجو ارسال کنید.'
        );

        return response()->json(['ok' => true]);
    }

    $usernameQuery = ltrim($searchQuery, '@');

    $users = TelegramUser::query()
        ->where(function ($query) use ($searchQuery, $usernameQuery) {

            $query->where('first_name', 'like', "%{$searchQuery}%")
                ->orWhere('last_name', 'like', "%{$searchQuery}%")
                ->orWhere('phone', 'like', "%{$searchQuery}%")
                ->orWhere('username', 'like', "%{$usernameQuery}%");

            if (ctype_digit($searchQuery)) {
                $query->orWhere('telegram_id', (int) $searchQuery);
            }
        })
        ->orderByDesc('id')
        ->limit(10)
        ->get();

    if ($users->isEmpty()) {
        $telegramService->sendMessage(
            $chatId,
            "❌ کاربری با عبارت «{$searchQuery}» پیدا نشد.",
            [
                'inline_keyboard' => [
                    [
                        [
                            'text' => '⬅️ بازگشت به فهرست کاربران',
                            'callback_data' => 'admin_users_list_1',
                        ],
                    ],
                ],
            ]
        );

        return response()->json(['ok' => true]);
    }

    $keyboard = [];

    foreach ($users as $user) {
        $name = trim(
            ($user->first_name ?? '') . ' ' .
            ($user->last_name ?? '')
        );

        if ($name === '') {
            $name = 'کاربر بدون نام';
        }

        $keyboard[] = [
            [
                'text' => '👤 ' . $name . ' | ' . $user->telegram_id,
                'callback_data' => 'admin_users_view_' . $user->id . '_1',
            ],
        ];
    }

    $keyboard[] = [
        [
            'text' => '⬅️ بازگشت به فهرست کاربران',
            'callback_data' => 'admin_users_list_1',
        ],
    ];

    $telegramService->sendMessage(
        $chatId,
        "🔎 نتایج جستجو برای: {$searchQuery}\n\n" .
        "تعداد نتایج: {$users->count()}\n" .
        "برای مشاهده اطلاعات کاربر روی نام او بزنید.",
        ['inline_keyboard' => $keyboard]
    );

    return response()->json(['ok' => true]);
}

        // منوی مدیریت مدیر
if (
    isset($message['text']) &&
    trim($message['text']) === '/admin'
) {
    $adminId = (string) config('services.telegram.admin_id');
    $currentChatType = $message['chat']['type'] ?? '';

    if (
        (string) $telegramId !== $adminId ||
        $currentChatType !== 'private'
    ) {
        return response()->json(['ok' => true]);
    }

    $telegramService->sendMessage(
        $chatId,
        "🛠 پنل مدیریت\n\nلطفاً بخش موردنظر را انتخاب کنید:",
        [
            'inline_keyboard' => [
                [[
                    'text' => '📊 داشبورد و گزارش فروش',
                    'web_app' => ['url' => rtrim(config('app.url'), '/').'/admin-desk'],
                ]],
    [
        [
            'text' => '👥 مدیریت کاربران',
            'callback_data' => 'admin_users_list_1',
        ],
    ],
    [
    [
        'text' => '📢 مدیریت بانک کانال‌ها',
        'callback_data' => 'admin_channels_list',
    ],
],
                    [['text' => '🎯 مدیریت پلن‌های تبلیغاتی', 'callback_data' => 'bp_panel']],
                    [['text' => '💳 تعرفه و حداقل شارژ', 'callback_data' => 'price_panel']],
                    [
                        [
                            'text' => '🔐 مدیریت جوین اجباری',
                            'callback_data' => 'fj_panel',
                        ],
                    ],
[
    [
        'text' => '📖 مدیریت استوری‌ها',
        'callback_data' => 'admin_stories_list',
    ],
],
],
        ]
    );

    return response()->json(['ok' => true]);
}

        // شروع عادی ربات
if (
    isset($message['text']) &&
    trim($message['text']) === '/start'
) {
    $user = TelegramUser::updateOrCreate(
        ['telegram_id' => $telegramId],
        [
            'username' => $from['username'] ?? null,
            'first_name' => $from['first_name'] ?? null,
            'last_name' => $from['last_name'] ?? null,
        ]
    );

    // اطلاع‌رسانی به ادمین در هر بار استارت
    $adminId = config('services.telegram.admin_id');

    if ($adminId) {
        $name = trim(
            ($user->first_name ?? '') . ' ' . ($user->last_name ?? '')
        );

        $username = $user->username
            ? '@' . $user->username
            : 'ندارد';

        $phone = $user->phone ?? 'هنوز ثبت نشده';

        $adminMessage =
            "🔔 شروع ربات\n\n" .
            "👤 نام: " . ($name ?: 'ثبت نشده') . "\n" .
            "🆔 شناسه تلگرام: " . $telegramId . "\n" .
            "📱 نام کاربری: " . $username . "\n" .
            "☎️ شماره موبایل: " . $phone;

        try {
            $telegramService->sendMessage($adminId, $adminMessage);
        } catch (Throwable $e) {
            Log::error('Admin start notification failed', [
                'telegram_id' => $telegramId,
                'error' => $e->getMessage(),
            ]);
        }
    }

if (!empty($user->phone) && !empty($user->contact_verified_at)) {

    $miniAppUrl = rtrim(config('app.url'), '/') . '/mini-app';

    // تنظیم دکمه اختصاصی Mini App در منوی تلگرام
    $telegramService->setChatMenuButton(
        $chatId,
        'ورود',
        $miniAppUrl
    );

   // ارسال پیام خوش‌آمدگویی همراه با دکمه ورود به Mini App
$telegramService->sendMessage(
    $chatId,
    "✅ حساب شما با موفقیت تأیید شده است.\n\nبرای ورود به پنل تبلیغات روی دکمه زیر بزنید:",
    [
        'remove_keyboard' => true,
        'inline_keyboard' => [
            [
                [
                    'text' => '🚀 ورود به مینی‌اپ',
                    'web_app' => [
                        'url' => $miniAppUrl,
                    ],
                ],
            ],
        ],
    ]
);

} else {
    $this->sendContactRequest($chatId);
}

    return response()->json(['ok' => true]);
}

        // اعتبارسنجی شماره موبایل
        if (isset($message['contact'])) {
            $contact = $message['contact'];

            $contactUserId = isset($contact['user_id'])
                ? (int) $contact['user_id']
                : null;

            if ($contactUserId !== $telegramId) {
                $telegramService->sendMessage(
                    $chatId,
                    "❌ لطفاً شماره موبایل خودتان را از طریق دکمه «ارسال شماره من» ارسال کنید."
                );

                return response()->json(['ok' => true]);
            }

            $phone = $this->normalizePhone(
                $contact['phone_number'] ?? ''
            );

            if (!$phone) {
                $telegramService->sendMessage(
                    $chatId,
                    "❌ شماره موبایل معتبر دریافت نشد."
                );

                return response()->json(['ok' => true]);
            }

            TelegramUser::updateOrCreate(
                ['telegram_id' => $telegramId],
                [
                    'username' => $from['username'] ?? null,
                    'first_name' => $from['first_name'] ?? null,
                    'last_name' => $from['last_name'] ?? null,
                    'phone' => $phone,
                    'contact_verified_at' => Carbon::now(),
                ]
            );


$miniAppUrl = rtrim(config('app.url'), '/') . '/mini-app';

// تنظیم دکمه ورود به مینی‌اپ
try {
    $telegramService->setChatMenuButton(
        $chatId,
        'ورود',
        $miniAppUrl
    );
} catch (Throwable $e) {
    Log::error('Mini App menu button setup failed', [
        'telegram_id' => $telegramId,
        'error' => $e->getMessage(),
    ]);
}

// پیام تأیید شماره همراه با دکمه ورود
$telegramService->sendMessage(
    $chatId,
    "✅ شماره موبایل شما با موفقیت تأیید شد.\n\n🎉 حساب شما فعال شد!\nبرای ورود به پنل تبلیغات از دکمه زیر استفاده کنید.",
    [
        'inline_keyboard' => [
            [
                [
                    'text' => '🚀 ورود به مینی‌اپ',
                    'web_app' => [
                        'url' => $miniAppUrl,
                    ],
                ],
            ],
        ],
    ]
);

// نمایش کیبورد دائمی سوالات متداول و قوانین
$telegramService->sendMessage(
    $chatId,
    "از منوی زیر می‌توانید به سوالات متداول و قوانین دسترسی داشته باشید.",
    [
        'keyboard' => [
            [
                ['text' => '❓ سوالات متداول و قوانین'],
            ],
        ],
        'resize_keyboard' => true,
        'one_time_keyboard' => false,
    ]
);

return response()->json(['ok' => true]);

        }

        $telegramService->sendMessage(
            $chatId,
            "برای شروع، ابتدا /start را ارسال کنید."
        );

        return response()->json(['ok' => true]);
    }

    /**
     * پردازش تأیید یا رد درخواست شارژ توسط مدیر
     */
    private function handleDepositCallback(
        array $callbackQuery,
        TelegramService $telegramService
    ): void {
        $callbackId = (string) ($callbackQuery['id'] ?? '');
        $fromId = (string) ($callbackQuery['from']['id'] ?? '');
        $adminId = (string) config('services.telegram.admin_id');
        $callbackMessage = $callbackQuery['message'] ?? [];
        $callbackChatId = (string) ($callbackMessage['chat']['id'] ?? '');
        $data = $callbackQuery['data'] ?? '';

        if (!$callbackId) {
            return;
        }

        // فقط مدیر اصلی و فقط پیام داخل چت خصوصی مدیر
        if (
            !$adminId ||
            $fromId !== $adminId ||
            $callbackChatId !== $adminId
        ) {
            try {
                $telegramService->answerCallbackQuery(
                    $callbackId,
                    '⛔ شما اجازه انجام این عملیات را ندارید.'
                );
            } catch (Throwable $e) {
                Log::warning('Failed to answer unauthorized callback', [
                    'error' => $e->getMessage(),
                ]);
            }

            return;
        }

        if (!preg_match('/^deposit_(approve|reject)_(\d+)$/', $data, $matches)) {
            try {
                $telegramService->answerCallbackQuery(
                    $callbackId,
                    'درخواست نامعتبر است.'
                );
            } catch (Throwable $e) {
                Log::warning('Failed to answer invalid callback', [
                    'error' => $e->getMessage(),
                ]);
            }

            return;
        }

        $action = $matches[1];
        $depositId = (int) $matches[2];

        try {
            $result = DB::transaction(function () use ($depositId, $action) {
                $deposit = DepositRequest::whereKey($depositId)
                    ->lockForUpdate()
                    ->first();

                if (!$deposit) {
                    return ['status' => 'not_found'];
                }

                if ($deposit->status === 'approved') {
                    return ['status' => 'already_approved'];
                }

                if ($deposit->status === 'rejected') {
                    return ['status' => 'already_rejected'];
                }

                if ($deposit->status !== 'submitted') {
                    return ['status' => 'invalid_status'];
                }

                $user = TelegramUser::find($deposit->telegram_user_id);

                if (!$user) {
                    return ['status' => 'user_not_found'];
                }

                if ($action === 'approve') {
                    $wallet = Wallet::firstOrCreate(
                        ['telegram_user_id' => $user->id],
                        [
                            'balance' => 0,
                            'reserved_balance' => 0,
                        ]
                    );

                    // کنترل مضاعف برای جلوگیری از واریز تکراری
                    $existingTransaction = WalletTransaction::where(
                        'deposit_request_id',
                        $deposit->id
                    )->first();

                    if ($existingTransaction) {
                        $deposit->update([
                            'status' => 'approved',
                            'reviewed_at' => Carbon::now(),
                        ]);

                        return [
                            'status' => 'already_credited',
                            'user' => $user,
                            'deposit' => $deposit,
                        ];
                    }

                    $wallet = Wallet::whereKey($wallet->id)->lockForUpdate()->firstOrFail();
                    $balanceBefore = (int) $wallet->balance;
                    $balanceAfter = $balanceBefore + (int) $deposit->amount;

                    // ثبت گردش مالی؛ deposit_request_id در دیتابیس یکتا است
                    WalletTransaction::create([
                        'wallet_id' => $wallet->id,
                        'telegram_user_id' => $user->id,
                        'deposit_request_id' => $deposit->id,
                        'type' => 'deposit',
                        'amount' => $deposit->amount,
                        'balance_before' => $balanceBefore,
                        'balance_after' => $balanceAfter,
                        'description' => 'شارژ کیف پول از طریق تأیید رسید '
                            . $deposit->tracking_code,
                    ]);

                    $wallet->update([
                        'balance' => $balanceAfter,
                    ]);

                    $deposit->update([
                        'status' => 'approved',
                        'reviewed_at' => Carbon::now(),
                    ]);

                    return [
                        'status' => 'approved',
                        'user' => $user,
                        'deposit' => $deposit,
                    ];
                }

                // رد درخواست؛ بدون تغییر موجودی
                $deposit->update([
                    'status' => 'rejected',
                    'reviewed_at' => Carbon::now(),
                ]);

                return [
                    'status' => 'rejected',
                    'user' => $user,
                    'deposit' => $deposit,
                ];
            });

            $answerText = match ($result['status']) {
                'approved' => '✅ شارژ تأیید شد و کیف پول کاربر افزایش یافت.',
                'rejected' => '❌ رسید رد شد.',
                'already_approved', 'already_credited' => 'این درخواست قبلاً تأیید شده است.',
                'already_rejected' => 'این درخواست قبلاً رد شده است.',
                'not_found' => 'درخواست شارژ پیدا نشد.',
                'user_not_found' => 'کاربر این درخواست پیدا نشد.',
                default => 'این درخواست در وضعیت قابل بررسی نیست.',
            };

            try {
                $telegramService->answerCallbackQuery(
                    $callbackId,
                    $answerText
                );
            } catch (Throwable $e) {
                Log::warning('Failed to answer deposit callback', [
                    'deposit_id' => $depositId,
                    'error' => $e->getMessage(),
                ]);
            }

            // اطلاع‌رسانی به کاربر فقط در اولین تعیین تکلیف
            if (
                in_array($result['status'], ['approved', 'rejected'], true) &&
                isset($result['user'], $result['deposit'])
            ) {
                $userTelegramId = $result['user']->telegram_id;
                $deposit = $result['deposit'];

                try {
                    if ($result['status'] === 'approved') {
                        $telegramService->sendMessage(
                            $userTelegramId,
                            "🎉 شارژ کیف پول شما با موفقیت تأیید شد.\n\n"
                            . "مبلغ: " . number_format($deposit->amount) . " تومان\n"
                            . "کد رهگیری: {$deposit->tracking_code}\n\n"
                            . "موجودی کیف پول شما افزایش یافت."
                        );
                    } else {
                        $telegramService->sendMessage(
                            $userTelegramId,
                            "❌ رسید پرداخت شما تأیید نشد.\n\n"
                            . "مبلغ درخواست: " . number_format($deposit->amount) . " تومان\n"
                            . "کد رهگیری: {$deposit->tracking_code}\n\n"
                            . "لطفاً برای پیگیری با پشتیبانی تماس بگیرید."
                        );
                    }
                } catch (Throwable $e) {
                    Log::error('Failed to notify user about deposit decision', [
                        'deposit_id' => $depositId,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            // حذف دکمه‌ها و درج نتیجه روی پیام رسید مدیر
            if (
                in_array(
                    $result['status'],
                    ['approved', 'rejected', 'already_approved', 'already_rejected', 'already_credited'],
                    true
                ) &&
                !empty($callbackMessage['message_id']) &&
                !empty($callbackMessage['chat']['id'])
            ) {
                $statusCaption = match ($result['status']) {
                    'approved', 'already_approved', 'already_credited'
                        => "\n\n✅ وضعیت: شارژ تأیید شد",
                    'rejected', 'already_rejected'
                        => "\n\n❌ وضعیت: رسید رد شد",
                    default => '',
                };

                $oldCaption = $callbackMessage['caption'] ?? '';

                try {
                    $telegramService->call('editMessageCaption', [
                        'chat_id' => $callbackMessage['chat']['id'],
                        'message_id' => $callbackMessage['message_id'],
                        'caption' => $oldCaption . $statusCaption,
                        'reply_markup' => json_encode([
                            'inline_keyboard' => [],
                        ], JSON_UNESCAPED_UNICODE),
                    ]);
                } catch (Throwable $e) {
                    Log::warning('Failed to update admin receipt message', [
                        'deposit_id' => $depositId,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            Log::info('Deposit decision processed', [
                'deposit_id' => $depositId,
                'action' => $action,
                'result' => $result['status'],
                'admin_id' => $fromId,
            ]);

        } catch (Throwable $e) {
            Log::error('Deposit callback processing failed', [
                'deposit_id' => $depositId,
                'action' => $action,
                'error' => $e->getMessage(),
            ]);

            try {
                $telegramService->answerCallbackQuery(
                    $callbackId,
                    '❌ خطا در پردازش درخواست. لطفاً دوباره بررسی کنید.'
                );
            } catch (Throwable $answerError) {
                Log::error('Failed to answer callback after processing error', [
                    'error' => $answerError->getMessage(),
                ]);
            }
        }
    }
    
    /**
 * پردازش تغییر وضعیت کمپین توسط مدیر
 */
private function handleCampaignCallback(
    array $callbackQuery,
    TelegramService $telegramService
): void {
    $callbackId = (string) ($callbackQuery['id'] ?? '');
    $fromId = (string) ($callbackQuery['from']['id'] ?? '');
    $adminId = (string) config('services.telegram.admin_id');

    $callbackMessage = $callbackQuery['message'] ?? [];
    $callbackChatId = (string) ($callbackMessage['chat']['id'] ?? '');
    $data = $callbackQuery['data'] ?? '';

    if (!$callbackId) {
        return;
    }

    // فقط مدیر اصلی و فقط چت خصوصی مدیر
    if (
        !$adminId ||
        $fromId !== $adminId ||
        $callbackChatId !== $adminId
    ) {
        $telegramService->answerCallbackQuery(
            $callbackId,
            '⛔ شما اجازه انجام این عملیات را ندارید.'
        );

        return;
    }

    if (!preg_match(
        '/^campaign_(approve|reject|active|completed)_(\d+)(?:_cp_(\d+))?$/',
        $data,
        $matches
    )) {
        $telegramService->answerCallbackQuery(
            $callbackId,
            'درخواست نامعتبر است.'
        );

        return;
    }

    $action = $matches[1];
    $campaignId = (int) $matches[2];

    $statuses = [
        'approve' => 'approved',
        'reject' => 'rejected',
        'active' => 'active',
        'completed' => 'completed',
    ];

    $labels = [
        'approved' => '✅ تأیید شده',
        'rejected' => '❌ رد شده',
        'active' => '🚀 در حال اجرا',
        'completed' => '🏁 تکمیل شده',
    ];

    try {
        if (!config('services.telegram.webhook_secret') || ($callbackMessage['chat']['type'] ?? '') !== 'private') {
            $telegramService->answerCallbackQuery($callbackId, 'دسترسی مالی فعال نیست.');
            return;
        }
        $newStatus = $statuses[$action];
        $depositId = isset($matches[3]) ? (int) $matches[3] : null;
        $campaign = DB::transaction(function () use ($campaignId, $newStatus, $depositId) {
            $c = AdCampaign::whereKey($campaignId)->lockForUpdate()->first();
            if ($depositId && !DB::table('campaign_payments')->where('campaign_id', $campaignId)
                ->where('deposit_id', $depositId)->where('outcome', 'pending')->exists()) {
                return null;
            }
            $allowed = [
                'pending' => ['approved', 'rejected', 'active', 'completed'],
                'approved' => ['active', 'completed'],
                'active' => ['completed'],
            ];
            if (!$c || !in_array($newStatus, $allowed[$c->status] ?? [], true)) {
                return null;
            }
            if ($newStatus === 'rejected') {
                $wallet = Wallet::where('telegram_user_id', $c->telegram_user_id)
                    ->lockForUpdate()->firstOrFail();
                $rows = WalletTransaction::where('ad_campaign_id', $c->id)
                    ->where('type', '!=', 'campaign_reserve')->lockForUpdate()->get();
                $charge = $rows->first();
                if ($rows->count() !== 1 || $charge->type !== 'campaign'
                    || (int)$charge->wallet_id !== (int)$wallet->id
                    || (int)$charge->telegram_user_id !== (int)$c->telegram_user_id
                    || $charge->amount <= 0 || $charge->amount !== $c->budget
                    || $charge->balance_before - $charge->balance_after !== $charge->amount
                    || $wallet->reserved_balance !== 0 || $wallet->balance > PHP_INT_MAX - $charge->amount) {
                    throw new \RuntimeException('Invalid campaign charge');
                }
                $before = $wallet->balance;
                $wallet->balance += $charge->amount;
                $refund = WalletTransaction::create([
                    'wallet_id' => $wallet->id,
                    'telegram_user_id' => $c->telegram_user_id,
                    'ad_campaign_id' => $c->id,
                    'amount' => $charge->amount,
                    'type' => 'refund',
                    'balance_before' => $before,
                    'balance_after' => $wallet->balance,
                    'description' => 'بازگشت بودجه کمپین ردشده شماره ' . $c->id,
                ]);
                if (!$refund->exists || !$wallet->save()) {
                    throw new \RuntimeException('Refund failed');
                }
            }
            $c->status = $newStatus;
            if (!$c->save()) {
                throw new \RuntimeException('Campaign status write failed');
            }
            return $c;
        }, 3);
        if (!$campaign) {
            $telegramService->answerCallbackQuery($callbackId, $depositId ? 'ابتدا واریز همین درخواست را تأیید کنید. اگر بررسی شده، وضعیت کمپین را چک کنید.' : 'تغییر وضعیت مجاز نیست یا قبلاً انجام شده.');
            return;
        }
        if ($newStatus === 'rejected') {
            $labels['rejected'] .= "\nمبلغ " . number_format($campaign->budget) . ' تومان به کیف پول برگشت.';
        }

        try {
            $telegramService->answerCallbackQuery($callbackId, 'وضعیت کمپین تغییر کرد.');
        } catch (Throwable) {
            Log::warning('Campaign callback answer failed', ['campaign_id' => $campaignId]);
        }
        try {
            // اطلاع‌رسانی به صاحب کمپین
            if ($campaign->telegramUser) {
                $telegramService->sendMessage(
                    $campaign->telegramUser->telegram_id,
                    "📢 وضعیت کمپین شما تغییر کرد.\n\n"
                    . "🆔 شماره کمپین: {$campaign->id}\n"
                    . "📌 عنوان: {$campaign->title}\n"
                    . "وضعیت جدید: {$labels[$newStatus]}"
                );
            }
        } catch (Throwable) {
            Log::warning('Campaign user notification failed', ['campaign_id' => $campaignId]);
        }

        if (!empty($callbackMessage['message_id'])) {
            $nextKeyboard = match ($newStatus) {
                'approved' => [
                    [['text' => '📤 ثبت در تلگرام ادز', 'callback_data' => 'telegram_ads_register_'.$campaign->id]],
                    [['text' => '🚀 در حال اجرا', 'callback_data' => 'campaign_active_'.$campaign->id]],
                ],
                'active' => [
                    [['text' => '🏁 تکمیل‌شده', 'callback_data' => 'campaign_completed_'.$campaign->id]],
                ],
                default => [],
            };
            $photo = !empty($callbackMessage['photo']);
            $field = $photo ? 'caption' : 'text';
            $text = ($callbackMessage[$field] ?? '')."\n\n📌 وضعیت فعلی: ".$labels[$newStatus];
            $markup = ['inline_keyboard' => $nextKeyboard];
            try {
                $telegramService->call($photo ? 'editMessageCaption' : 'editMessageText', [
                    'chat_id' => $callbackChatId,
                    'message_id' => $callbackMessage['message_id'],
                    $field => $text,
                    'reply_markup' => json_encode($markup, JSON_UNESCAPED_UNICODE),
                ]);
            } catch (Throwable) {
                $telegramService->sendMessage($adminId, "کمپین #{$campaign->id} • ".$labels[$newStatus], $nextKeyboard ? $markup : null);
            }
        }
    } catch (\Throwable $e) {
        Log::error('Campaign status callback failed', [
            'campaign_id' => $campaignId,
            'action' => $action,
            'error' => $e->getMessage(),
        ]);

        try {
            $telegramService->answerCallbackQuery(
                $callbackId,
                'خطا در تغییر وضعیت کمپین.'
            );
        } catch (\Throwable $callbackException) {
            Log::warning('Failed to answer campaign callback', [
                'error' => $callbackException->getMessage(),
            ]);
        }
    }
}
/**
 * ثبت کمپین تأییدشده در Telegram Ads
 */
private function handleTelegramAdsCallback(
    array $callbackQuery,
    TelegramService $telegramService
): void {
    $callbackId = (string) ($callbackQuery['id'] ?? '');
$fromId = (string) ($callbackQuery['from']['id'] ?? '');
$callbackMessage = $callbackQuery['message'] ?? [];
$callbackChatId = (string) ($callbackMessage['chat']['id'] ?? '');
$chatType = $callbackMessage['chat']['type'] ?? '';
$adminId = (string) config('services.telegram.admin_id');
$data = $callbackQuery['data'] ?? '';

    if (!$callbackId) {
        return;
    }

   if (
    !$adminId ||
    $fromId !== $adminId ||
    $callbackChatId !== $adminId ||
    $chatType !== 'private'
) {
        $telegramService->answerCallbackQuery(
            $callbackId,
            '⛔ دسترسی غیرمجاز.'
        );

        return;
    }

    if (!preg_match('/^telegram_ads_register_(\d+)$/', $data, $matches)) {
        $telegramService->answerCallbackQuery(
            $callbackId,
            'درخواست نامعتبر است.'
        );

        return;
    }

    $campaignId = (int) $matches[1];
    $record = null;

    try {
        // رزرو ثبت کمپین و جلوگیری از کلیک هم‌زمان
        $reservation = DB::transaction(function () use ($campaignId) {

            $campaign = AdCampaign::whereKey($campaignId)
                ->lockForUpdate()
                ->first();

            if (!$campaign || $campaign->status !== 'approved') {
                return ['state' => 'not_approved'];
            }

            $existing = TelegramAdsAd::where(
                'ad_campaign_id',
                $campaignId
            )->lockForUpdate()->first();

            if ($existing && $existing->telegram_ad_id) {
                return ['state' => 'already_registered'];
            }

            if ($existing && $existing->status === 'creating') {
                return ['state' => 'processing'];
            }

            if (!$existing) {
                $existing = TelegramAdsAd::create([
                    'ad_campaign_id' => $campaignId,
                    'placement' => 'pending',
                    'status' => 'creating',
                ]);
            } else {
                $existing->update([
                    'status' => 'creating',
                    'last_error' => null,
                ]);
            }

            return [
                'state' => 'ready',
                'record_id' => $existing->id,
            ];
        });

        if ($reservation['state'] === 'not_approved') {
            $telegramService->answerCallbackQuery(
                $callbackId,
                'ابتدا باید کمپین تأیید شود.'
            );

            return;
        }

        if ($reservation['state'] === 'already_registered') {
            $telegramService->answerCallbackQuery(
                $callbackId,
                'این کمپین قبلاً در تلگرام ادز ثبت شده است.'
            );

            return;
        }

        if ($reservation['state'] === 'processing') {
            $telegramService->answerCallbackQuery(
                $callbackId,
                'درخواست ثبت این کمپین در حال پردازش است.'
            );

            return;
        }

        $record = TelegramAdsAd::findOrFail(
            $reservation['record_id']
        );

        $campaign = AdCampaign::with([
            'targets',
            'keywords',
        ])->findOrFail($campaignId);

        $adsService = app(TelegramAdsService::class);

        // ساخت اطلاعات تبلیغ و آپلود تصویر در صورت نیاز
        $payload = $adsService->buildCreateAdPayload($campaign);

        $record->update([
            'placement' => $payload['placement'],
            'cpm' => $payload['cpm'],
        ]);

        // ثبت تبلیغ با کلید یکتا برای جلوگیری از ثبت تکراری
        $result = $adsService->request(
            'createAd',
            $payload,
            'ads-bama-campaign-' . $campaignId
        );

        $telegramAdId = $result['ad_id'] ?? null;

        if (
            $telegramAdId === null ||
            (string) $telegramAdId === ''
        ) {
            throw new \RuntimeException(
                'شناسه تبلیغ از Telegram Ads دریافت نشد.'
            );
        }

        // ذخیره پاسخ واقعی تلگرام
        $record->update([
            'telegram_ad_id' => (string) $telegramAdId,
            'status' => (string) ($result['status'] ?? 'unknown'),
            'api_response' => $result,
            'last_error' => null,
        ]);

        $telegramService->answerCallbackQuery(
            $callbackId,
            '✅ تبلیغ ثبت شد و در حالت توقف باقی می‌ماند.'
        );

    } catch (Throwable $e) {

        if ($record) {
            $record->update([
                'status' => 'error',
                'last_error' => $e->getMessage(),
            ]);
        }

        Log::error('Telegram Ads campaign registration failed', [
            'campaign_id' => $campaignId,
            'error' => $e->getMessage(),
        ]);

        $telegramService->answerCallbackQuery(
            $callbackId,
            '❌ ثبت تبلیغ ناموفق بود: ' . mb_substr($e->getMessage(), 0, 150)
        );
    }
}

/**
 * مدیریت کاربران و مشاهده کمپین‌های آن‌ها
 */
private function handleAdminUsersCallback(
    array $callbackQuery,
    TelegramService $telegramService
): void {
    $callbackId = (string) ($callbackQuery['id'] ?? '');
    $fromId = (string) ($callbackQuery['from']['id'] ?? '');
    $callbackMessage = $callbackQuery['message'] ?? [];
    $callbackChatId = (string) ($callbackMessage['chat']['id'] ?? '');
    $chatType = $callbackMessage['chat']['type'] ?? '';
    $adminId = (string) config('services.telegram.admin_id');
    $callbackData = $callbackQuery['data'] ?? '';

    // بررسی دسترسی مدیر
    if (
        !$adminId ||
        $fromId !== $adminId ||
        $callbackChatId !== $adminId ||
        $chatType !== 'private'
    ) {
        return;
    }
    // شروع جستجوی کاربران
if ($callbackData === 'admin_users_search') {

    \Illuminate\Support\Facades\Cache::put(
        'admin_users_search_' . $adminId,
        true,
        now()->addMinutes(10)
    );

    $telegramService->answerCallbackQuery($callbackId);

    $telegramService->sendMessage(
        $callbackChatId,
        "🔎 جستجوی کاربر\n\n" .
        "نام، نام خانوادگی، شماره موبایل، شناسه تلگرام یا نام کاربری را ارسال کنید:"
    );

    return;
}

    try {
        
        // شروع ثبت یا ویرایش لینک تبلیغ زنده کمپین
if (
    preg_match(
        '/^admin_users_live_url_(\d+)_(\d+)_(\d+)_(\d+)$/',
        $callbackData,
        $matches
    )
) {
    $campaignId = (int) $matches[1];
    $userId = (int) $matches[2];
    $userPage = (int) $matches[3];
    $campaignPage = (int) $matches[4];

    $campaign = AdCampaign::where('id', $campaignId)
        ->where('telegram_user_id', $userId)
        ->first();

    if (!$campaign) {
        $telegramService->answerCallbackQuery(
            $callbackId,
            'کمپین پیدا نشد.'
        );

        return;
    }

    $report = AdCampaignReport::where('campaign_id', $campaignId)->first();

    Cache::put(
        'admin_campaign_live_url_' . $adminId,
        [
            'campaign_id' => $campaignId,
            'user_id' => $userId,
            'user_page' => $userPage,
            'campaign_page' => $campaignPage,
        ],
        now()->addMinutes(15)
    );

    $telegramService->answerCallbackQuery($callbackId);

    $telegramService->sendMessage(
        $callbackChatId,
        "🔗 ثبت / ویرایش لینک تبلیغ زنده\n\n" .
        "عنوان کمپین: " . ($campaign->title ?: 'بدون عنوان') . "\n\n" .
        "لینک فعلی: " . ($report?->telegram_ads_live_url ?: 'ثبت نشده') . "\n\n" .
        "لطفاً لینک مستقیم تبلیغ را با آدرس HTTPS ارسال کنید.\n\n" .
        "برای لغو، کلمه «لغو» را ارسال کنید."
    );

    return;
}
        // شروع ثبت یا ویرایش آمار کمپین
if (
    preg_match(
        '/^admin_users_report_(\d+)_(\d+)_(\d+)_(\d+)$/',
        $callbackData,
        $matches
    )
) {
    $campaignId = (int) $matches[1];
    $userId = (int) $matches[2];
    $userPage = (int) $matches[3];
    $campaignPage = (int) $matches[4];

    $campaign = AdCampaign::where('id', $campaignId)
        ->where('telegram_user_id', $userId)
        ->first();

    if (!$campaign) {
        $telegramService->answerCallbackQuery(
            $callbackId,
            'کمپین پیدا نشد.'
        );

        return;
    }

    Cache::put(
        'admin_campaign_report_' . $adminId,
        [
            'campaign_id' => $campaignId,
            'user_id' => $userId,
            'user_page' => $userPage,
            'campaign_page' => $campaignPage,
            'step' => 'views',
            'values' => [],
        ],
        now()->addMinutes(15)
    );

    $telegramService->answerCallbackQuery($callbackId);

    $telegramService->sendMessage(
        $callbackChatId,
        "📊 ثبت آمار کمپین\n\n" .
        "عنوان کمپین: " . ($campaign->title ?: 'بدون عنوان') . "\n\n" .
        "لطفاً تعداد بازدید (Views) را به‌صورت عدد صحیح ارسال کنید:"
    );

    return;
}

        // ۱. فهرست کاربران

// ۱. فهرست کاربران
if (preg_match('/^admin_users_list_(\d+)$/', $callbackData, $matches)) {

    $page = max(1, (int) $matches[1]);

    $users = TelegramUser::query()
        ->orderByDesc('id')
        ->paginate(10, ['*'], 'page', $page);

    $keyboard = [];

    foreach ($users as $user) {
        $name = trim(
            ($user->first_name ?? '') . ' ' .
            ($user->last_name ?? '')
        );

        if ($name === '') {
            $name = 'کاربر بدون نام';
        }

        $keyboard[] = [
            [
                'text' => '👤 ' . $name . ' | ' . $user->telegram_id,
                'callback_data' => 'admin_users_view_' .
                    $user->id . '_' . $page,
            ],
        ];
    }

    $navigation = [];

    if ($users->currentPage() > 1) {
        $navigation[] = [
            'text' => '⬅️ صفحه قبل',
            'callback_data' => 'admin_users_list_' . ($page - 1),
        ];
    }

    if ($users->hasMorePages()) {
        $navigation[] = [
            'text' => 'صفحه بعد ➡️',
            'callback_data' => 'admin_users_list_' . ($page + 1),
        ];
    }

    if (!empty($navigation)) {
        $keyboard[] = $navigation;
    }

    $keyboard[] = [
        [
            'text' => '🔄 بروزرسانی',
            'callback_data' => 'admin_users_list_' . $page,
        ],
    ];

    $keyboard[] = [
        [
            'text' => '🔎 جستجوی کاربر',
            'callback_data' => 'admin_users_search',
        ],
    ];

    $text =
        "👥 مدیریت کاربران\n\n" .
        "تعداد کل کاربران: " . $users->total() . "\n" .
        "صفحه: " . $users->currentPage() .
        " از " . $users->lastPage() . "\n\n" .
        "برای مشاهده اطلاعات کاربر، روی نام او بزنید.";

    $telegramService->answerCallbackQuery($callbackId);

    $telegramService->sendMessage(
        $callbackChatId,
        $text,
        ['inline_keyboard' => $keyboard]
    );

    return;
}

// ۲. مشاهده اطلاعات کاربر و کمپین‌های او
if (
    preg_match(
        '/^admin_users_view_(\d+)_(\d+)$/',
        $callbackData,
        $matches
    )
) {
    $userId = (int) $matches[1];
    $userPage = (int) $matches[2];
    $campaignPage = 1;

} elseif (
    preg_match(
        '/^admin_users_campaigns_(\d+)_(\d+)_(\d+)$/',
        $callbackData,
        $matches
    )
) {
    $userId = (int) $matches[1];
    $userPage = (int) $matches[2];
    $campaignPage = max(1, (int) $matches[3]);

} else {
    $userId = null;
}

if ($userId !== null) {

    $user = TelegramUser::find($userId);

    if (!$user) {
        $telegramService->answerCallbackQuery(
            $callbackId,
            'کاربر پیدا نشد.'
        );
        return;
    }

    $campaigns = AdCampaign::where('telegram_user_id', $user->id)
        ->orderByDesc('id')
        ->paginate(8, ['*'], 'campaign_page', $campaignPage);

    $name = trim(
        ($user->first_name ?? '') . ' ' .
        ($user->last_name ?? '')
    );

    $username = $user->username
        ? '@' . $user->username
        : 'ندارد';

    $phone = $user->phone ?? 'ثبت نشده';

    $text =
        "👤 اطلاعات کاربر\n\n" .
        "نام: " . ($name ?: 'ثبت نشده') . "\n" .
        "شناسه تلگرام: {$user->telegram_id}\n" .
        "نام کاربری: {$username}\n" .
        "شماره موبایل: {$phone}\n\n" .
        "📢 تعداد کمپین‌ها: {$campaigns->total()}\n" .
        "صفحه کمپین‌ها: {$campaigns->currentPage()} از " .
        "{$campaigns->lastPage()}\n\n";

    $keyboard = [];

    $keyboard[] = [[
        'text' => '💰 مدیریت کیف پول',
        'callback_data' => 'wa_show_'.$user->id.'_'.$userPage,
    ]];

    foreach ($campaigns as $campaign) {
        $title = $campaign->title ?: 'بدون عنوان';

        $keyboard[] = [
            [
                'text' => '📢 ' . $title . ' | #' . $campaign->id,
                'callback_data' => 'admin_users_campaign_' .
                    $campaign->id . '_' .
                    $user->id . '_' .
                    $userPage . '_' .
                    $campaignPage,
            ],
        ];
    }

    if ($campaigns->isEmpty()) {
        $text .= "این کاربر هنوز کمپینی ثبت نکرده است.";
    }

    $navigation = [];

    if ($campaigns->currentPage() > 1) {
        $navigation[] = [
            'text' => '⬅️ صفحه قبل',
            'callback_data' => 'admin_users_campaigns_' .
                $user->id . '_' .
                $userPage . '_' .
                ($campaignPage - 1),
        ];
    }

    if ($campaigns->hasMorePages()) {
        $navigation[] = [
            'text' => 'صفحه بعد ➡️',
            'callback_data' => 'admin_users_campaigns_' .
                $user->id . '_' .
                $userPage . '_' .
                ($campaignPage + 1),
        ];
    }

    if (!empty($navigation)) {
        $keyboard[] = $navigation;
    }

    $keyboard[] = [
        [
            'text' => '⬅️ بازگشت به فهرست کاربران',
            'callback_data' => 'admin_users_list_' . $userPage,
        ],
    ];

    $telegramService->answerCallbackQuery($callbackId);

    $telegramService->sendMessage(
        $callbackChatId,
        $text,
        ['inline_keyboard' => $keyboard]
    );

    return;
}

// ۳. مشاهده جزئیات کمپین
if (
    preg_match(
        '/^admin_users_campaign_(\d+)_(\d+)_(\d+)_(\d+)$/',
        $callbackData,
        $matches
    )
) {
    $campaignId = (int) $matches[1];
    $userId = (int) $matches[2];
    $userPage = (int) $matches[3];
    $campaignPage = (int) $matches[4];

    $campaign = AdCampaign::where('id', $campaignId)
        ->where('telegram_user_id', $userId)
        ->first();

    if (!$campaign) {
        $telegramService->answerCallbackQuery(
            $callbackId,
            'کمپین پیدا نشد.'
        );
        return;
    }

    $statusLabels = [
        'pending' => 'در انتظار بررسی',
        'approved' => 'تأیید شده',
        'active' => 'در حال اجرا',
        'completed' => 'تکمیل‌شده',
        'rejected' => 'رد شده',
        'draft' => 'پیش‌نویس',
    ];

    $status = $statusLabels[$campaign->status]
        ?? $campaign->status;

    $budget = number_format((float) $campaign->budget);

    $text =
        "📢 جزئیات کمپین\n\n" .
        "شناسه کمپین: {$campaign->id}\n" .
        "عنوان: " . ($campaign->title ?: 'بدون عنوان') . "\n" .
        "نوع کمپین: {$campaign->target_type}\n" .
        "وضعیت: {$status}\n" .
        "بودجه: {$budget} تومان\n" .
        "تاریخ ثبت: " .
        $campaign->created_at->format('Y-m-d H:i');

   $telegramService->answerCallbackQuery($callbackId);

$telegramService->sendMessage(
    $callbackChatId,
    $text,
    [
        'inline_keyboard' => [
    [
        [
            'text' => '📊 ثبت / ویرایش آمار کمپین',
            'callback_data' => 'admin_users_report_' .
                $campaignId . '_' .
                $userId . '_' .
                $userPage . '_' .
                $campaignPage,
        ],
    ],
    [
        [
            'text' => '🔗 ثبت / ویرایش لینک تبلیغ زنده',
            'callback_data' => 'admin_users_live_url_' .
                $campaignId . '_' .
                $userId . '_' .
                $userPage . '_' .
                $campaignPage,
        ],
    ],
    [
        [
            'text' => '⬅️ بازگشت به کمپین‌های کاربر',
            'callback_data' => 'admin_users_campaigns_' .
                $userId . '_' .
                $userPage . '_' .
                $campaignPage,
        ],
    ],
],
    ]
);

return;
}


   
    } catch (Throwable $e) {

        Log::error('Admin users callback failed', [
            'callback_data' => $callbackData,
            'error' => $e->getMessage(),
        ]);

        try {
            $telegramService->answerCallbackQuery(
                $callbackId,
                'خطا در اجرای درخواست.'
            );
        } catch (Throwable $callbackException) {
            Log::warning('Admin users callback answer failed', [
                'error' => $callbackException->getMessage(),
            ]);
        }
    }
}


/**
 * مدیریت بانک کانال‌های پیشنهادی
 */

/**
 * مدیریت بانک کانال‌های پیشنهادی
 */
private function handleAdminChannelsCallback(
    array $callbackQuery,
    TelegramService $telegramService
): void {
    $callbackId = (string) ($callbackQuery['id'] ?? '');
    $fromId = (string) ($callbackQuery['from']['id'] ?? '');
    $callbackMessage = $callbackQuery['message'] ?? [];
    $callbackChatId = (string) ($callbackMessage['chat']['id'] ?? '');
    $chatType = $callbackMessage['chat']['type'] ?? '';
    $adminId = (string) config('services.telegram.admin_id');
    $callbackData = (string) ($callbackQuery['data'] ?? '');

    if (
        !$adminId ||
        $fromId !== $adminId ||
        $callbackChatId !== $adminId ||
        $chatType !== 'private'
    ) {
        return;
    }

    $telegramService->answerCallbackQuery($callbackId);

    // بازگشت به پنل مدیریت
    if ($callbackData === 'admin_channels_back') {
        $telegramService->sendMessage(
            $callbackChatId,
            '🔧 پنل مدیریت',
            [
                'inline_keyboard' => [
                    [
                        [
                            'text' => '👥 مدیریت کاربران',
                            'callback_data' => 'admin_users_list_1',
                        ],
                    ],
                    [
                        [
                            'text' => '📢 مدیریت بانک کانال‌ها',
                            'callback_data' => 'admin_channels_list',
                        ],
                    ],
                    [['text' => '🎯 مدیریت پلن‌های تبلیغاتی', 'callback_data' => 'bp_panel']],
                    [['text' => '💳 تعرفه و حداقل شارژ', 'callback_data' => 'price_panel']],
                    [
                        [
                            'text' => '🔐 مدیریت جوین اجباری',
                            'callback_data' => 'fj_panel',
                        ],
                    ],
                ],
            ]
        );

        return;
    }

    // شروع افزودن کانال
    if ($callbackData === 'admin_channels_add') {
        \Illuminate\Support\Facades\Cache::put(
            'admin_channels_add_' . $adminId,
            true,
            now()->addMinutes(10)
        );

        $telegramService->sendMessage(
            $callbackChatId,
            "➕ افزودن کانال به بانک\n\n" .
            "لطفاً آیدی عمومی کانال را ارسال کنید.\n" .
            "مثال: @payavpn1"
        );

        return;
    }

// نمایش منوی مدیریت بانک کانال‌ها
if ($callbackData === 'admin_channels_list') {
    $telegramService->sendMessage(
        $callbackChatId,
        "📢 مدیریت بانک کانال‌ها\n\nلطفاً یکی از گزینه‌های زیر را انتخاب کنید:",
        [
            'inline_keyboard' => [
                [
                    [
                        'text' => '➕ افزودن کانال',
                        'callback_data' => 'admin_channels_add',
                    ],
                ],
                [
                    [
                        'text' => '📋 مشاهده کانال‌ها',
                        'callback_data' => 'admin_channels_show',
                    ],
                ],
                [
                    [
                        'text' => '🔙 بازگشت به پنل مدیریت',
                        'callback_data' => 'admin_channels_back',
                    ],
                ],
            ],
        ]
    );

    return;
}

}
/**
 * مدیریت استوری‌ها
 */
private function handleAdminStoriesCallback(
    array $callbackQuery,
    TelegramService $telegramService
): void {
    $callbackId = (string) ($callbackQuery['id'] ?? '');
    $fromId = (string) ($callbackQuery['from']['id'] ?? '');
    $callbackMessage = $callbackQuery['message'] ?? [];
    $callbackChatId = (string) ($callbackMessage['chat']['id'] ?? '');
    $chatType = $callbackMessage['chat']['type'] ?? '';
    $adminId = (string) config('services.telegram.admin_id');
    $callbackData = (string) ($callbackQuery['data'] ?? '');

    if (
        !$adminId ||
        $fromId !== $adminId ||
        $callbackChatId !== $adminId ||
        $chatType !== 'private'
    ) {
        return;
    }

    $telegramService->answerCallbackQuery($callbackId);

    if ($callbackData === 'admin_stories_back') {
        $telegramService->sendMessage(
            $callbackChatId,
            '🛠 پنل مدیریت',
            [
                'inline_keyboard' => [
                    [
                        [
                            'text' => '👥 مدیریت کاربران',
                            'callback_data' => 'admin_users_list_1',
                        ],
                    ],
                    [
                        [
                            'text' => '📢 مدیریت بانک کانال‌ها',
                            'callback_data' => 'admin_channels_list',
                        ],
                    ],
                    [['text' => '🎯 مدیریت پلن‌های تبلیغاتی', 'callback_data' => 'bp_panel']],
                    [['text' => '💳 تعرفه و حداقل شارژ', 'callback_data' => 'price_panel']],
                    [
                        [
                            'text' => '🔐 مدیریت جوین اجباری',
                            'callback_data' => 'fj_panel',
                        ],
                    ],
                    [
                        [
                            'text' => '📖 مدیریت استوری‌ها',
                            'callback_data' => 'admin_stories_list',
                        ],
                    ],
                ],
            ]
        );

        return;
    }

    if ($callbackData === 'admin_stories_list') {
        $telegramService->sendMessage(
            $callbackChatId,
            "📖 مدیریت استوری‌ها\n\nلطفاً یکی از گزینه‌های زیر را انتخاب کنید:",
            [
                'inline_keyboard' => [
                    [
                        [
                            'text' => '➕ افزودن استوری',
                            'callback_data' => 'admin_stories_add',
                        ],
                    ],
                    [
                        [
                            'text' => '📋 مشاهده استوری‌ها',
                            'callback_data' => 'admin_stories_show',
                        ],
                    ],
                    [
                        [
                            'text' => '🔙 بازگشت به پنل مدیریت',
                            'callback_data' => 'admin_stories_back',
                        ],
                    ],
                ],
            ]
        );

        return;
    }
            // نمایش فهرست استوری‌ها
        if ($callbackData === 'admin_stories_show') {
            $stories = Story::withCount('items')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            if ($stories->isEmpty()) {
                $telegramService->sendMessage(
                    $callbackChatId,
                    "📋 هنوز هیچ استوری‌ای ساخته نشده است.",
                    [
                        'inline_keyboard' => [
                            [
                                [
                                    'text' => '🔙 بازگشت',
                                    'callback_data' => 'admin_stories_list',
                                ],
                            ],
                        ],
                    ]
                );

                return;
            }

                       $text = "📋 فهرست استوری‌ها\n\n";
            $keyboard = [];

            foreach ($stories as $index => $story) {
                $status = $story->is_active ? '🟢 فعال' : '🔴 غیرفعال';

                $text .= ($index + 1) . ". "
                    . ($story->title ?: 'بدون عنوان') . "\n"
                    . "وضعیت: {$status}\n"
                    . "تعداد تصاویر: {$story->items_count}\n"
                    . "شناسه: {$story->id}\n\n";

                                $keyboard[] = [
                    [
                        'text' => $story->is_active
                            ? '🔴 غیرفعال‌سازی'
                            : '🟢 فعال‌سازی',
                        'callback_data' => $story->is_active
                            ? 'admin_stories_deactivate_' . $story->id
                            : 'admin_stories_activate_' . $story->id,
                    ],
                    [
                        'text' => '🗑 حذف',
                        'callback_data' => 'admin_stories_delete_' . $story->id,
                    ],
                ];
            }

            $keyboard[] = [
                [
                    'text' => '🔄 بروزرسانی فهرست',
                    'callback_data' => 'admin_stories_show',
                ],
            ];

            $keyboard[] = [
                [
                    'text' => '🔙 بازگشت',
                    'callback_data' => 'admin_stories_list',
                ],
            ];

            $telegramService->sendMessage(
                $callbackChatId,
                $text,
                [
                    'inline_keyboard' => $keyboard,
                ]
            );

            return;
        }
                // درخواست حذف استوری و تأیید نهایی
        if (preg_match('/^admin_stories_delete_(\d+)$/', $callbackData, $matches)) {
            $story = Story::find((int) $matches[1]);

            if (!$story) {
                $telegramService->sendMessage(
                    $callbackChatId,
                    '❌ استوری موردنظر پیدا نشد.'
                );

                return;
            }

            $telegramService->sendMessage(
                $callbackChatId,
                "⚠️ حذف استوری\n\n"
                . "عنوان: " . ($story->title ?: 'بدون عنوان') . "\n\n"
                . "آیا از حذف این استوری و تمام تصاویر آن مطمئن هستی؟",
                [
                    'inline_keyboard' => [
                        [
                            [
                                'text' => '🗑 بله، حذف شود',
                                'callback_data' => 'admin_stories_delete_confirm_' . $story->id,
                            ],
                        ],
                        [
                            [
                                'text' => '❌ انصراف',
                                'callback_data' => 'admin_stories_show',
                            ],
                        ],
                    ],
                ]
            );

            return;
        }

        if (preg_match('/^admin_stories_delete_confirm_(\d+)$/', $callbackData, $matches)) {
            $story = Story::with('items')->find((int) $matches[1]);

            if (!$story) {
                $telegramService->sendMessage(
                    $callbackChatId,
                    '❌ استوری موردنظر پیدا نشد.'
                );

                return;
            }

            foreach ($story->items as $item) {
                \Illuminate\Support\Facades\Storage::disk('public')
                    ->delete($item->image_path);
            }

            $story->delete();

            $telegramService->sendMessage(
                $callbackChatId,
                '✅ استوری و تمام تصاویر آن با موفقیت حذف شدند.',
                [
                    'inline_keyboard' => [
                        [
                            [
                                'text' => '📋 بازگشت به فهرست استوری‌ها',
                                'callback_data' => 'admin_stories_show',
                            ],
                        ],
                    ],
                ]
            );

            return;
        }
                // غیرفعال‌سازی استوری
        if (preg_match('/^admin_stories_deactivate_(\d+)$/', $callbackData, $matches)) {
            $story = Story::find((int) $matches[1]);

            if (!$story) {
                $telegramService->sendMessage(
                    $callbackChatId,
                    '❌ استوری موردنظر پیدا نشد.'
                );

                return;
            }

            $story->update([
                'is_active' => false,
            ]);

            $telegramService->sendMessage(
                $callbackChatId,
                "🔴 استوری غیرفعال شد.\n\n"
                . "عنوان: " . ($story->title ?: 'بدون عنوان'),
                [
                    'inline_keyboard' => [
                        [
                            [
                                'text' => '📋 بازگشت به فهرست استوری‌ها',
                                'callback_data' => 'admin_stories_show',
                            ],
                        ],
                    ],
                ]
            );

            return;
        }
                // فعال‌سازی استوری
        if (preg_match('/^admin_stories_activate_(\d+)$/', $callbackData, $matches)) {
            $story = Story::with('items')->find((int) $matches[1]);

            if (!$story || $story->items->isEmpty()) {
                $telegramService->sendMessage(
                    $callbackChatId,
                    '❌ استوری پیدا نشد یا هیچ تصویری ندارد.'
                );

                return;
            }

            $story->update([
                'is_active' => true,
            ]);

            $telegramService->sendMessage(
                $callbackChatId,
                "✅ استوری با موفقیت فعال شد.\n\n"
                . "عنوان: " . ($story->title ?: 'بدون عنوان') . "\n"
                . "تعداد تصاویر: " . $story->items->count()
            );

            return;
        }
        if ($callbackData === 'admin_stories_add') {
        $nextOrder = (int) Story::max('sort_order') + 1;

        $story = Story::create([
            'title' => null,
            'description' => null,
            'is_active' => false,
            'sort_order' => $nextOrder,
        ]);

        Cache::put(
            'admin_stories_upload_' . $adminId,
            $story->id,
            now()->addMinutes(30)
        );

        $telegramService->sendMessage(
            $callbackChatId,
            "➕ ساخت استوری جدید\n\n"
            . "حالا تصاویر استوری را یکی‌یکی ارسال کن.\n"
            . "بعد از ارسال همه تصاویر، کلمه «پایان» را بفرست.\n\n"
            . "حداقل یک تصویر لازم است."
        );

        return;
    }
}


private function sendContactRequest(int|string $chatId): void
{
    app(TelegramService::class)->sendMessage(
        $chatId,
        "سلام 👋\n\n"
        . "به ادز با ما خوش آمدید.\n\n"
        . "🚀 سامانه مدیریت و اجرای کمپین‌های تبلیغاتی تلگرام\n\n"
        . "با ادز با ما می‌توانید کمپین‌های تبلیغاتی خود را ثبت و مدیریت کنید و گزارش عملکرد آن‌ها را مشاهده کنید.\n\n"
        . "🔐 برای ایجاد حساب کاربری و استفاده از امکانات سامانه، لطفاً شماره موبایل خود را تأیید کنید.\n\n"
        . "📱 شماره شما صرفاً برای احراز هویت حساب کاربری استفاده می‌شود.",
        [
            'keyboard' => [
                [
                    [
                        'text' => '📱 ارسال شماره من',
                        'request_contact' => true,
                    ],
                ],
                [
                    ['text' => '❓ سوالات متداول و قوانین'],
                ],
            ],
            'resize_keyboard' => true,
            'one_time_keyboard' => false,
        ]
    );
}



    private function normalizePhone(string $phone): ?string
    {
        $phone = preg_replace('/[^\d+]/', '', $phone);

        if (!$phone) {
            return null;
        }

        if (str_starts_with($phone, '+98')) {
            $phone = '0' . substr($phone, 3);
        }

        if (str_starts_with($phone, '98')) {
            $phone = '0' . substr($phone, 2);
        }

        if (!preg_match('/^09\d{9}$/', $phone)) {
            return null;
        }

        return $phone;
    }
}
