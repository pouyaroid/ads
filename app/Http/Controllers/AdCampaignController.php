<?php

namespace App\Http\Controllers;

use App\Models\AdCampaign;
use App\Services\UserAudience;
use App\Services\TelegramService;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\TelegramMiniAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class AdCampaignController extends Controller
{
    
public function store(
    Request $request,
    TelegramMiniAppService $telegramMiniAppService
): JsonResponse {

    $isSearch = $request->input('target_type') === 'search';

    $rules = [
        'init_data' => ['nullable', 'string'],
        'title' => ['required', 'string', 'min:3', 'max:100'],

        'target_type' => ['required', 'in:channel,bot,search,users'],

        'ad_text' => $isSearch
            ? ['prohibited']
            : ['required', 'string', 'max:160'],

       'destination_url' => $isSearch
    ? ['prohibited']
    : [
        'required',
        'string',
        'max:2048',
        'regex:/^(?:@[a-zA-Z0-9_]{5,32}|https?:\/\/\S+)$/',
    ],

        'targets' => [
            'required',
            'array',
            'min:1',
            $isSearch ? 'max:1' : 'max:100',
        ],

        'targets.*' => [
            'required',
            'string',
            'regex:/^@[a-zA-Z0-9_]{5,32}$/',
        ],

        'destination_type' => $isSearch
            ? ['required', 'in:channel,bot']
            : ['prohibited'],

        'keywords' => $isSearch
            ? ['required', 'array', 'min:1', 'max:10']
            : ['prohibited'],

        'keywords.*' => $isSearch
            ? ['required', 'string', 'max:255', 'regex:/\S/', 'distinct:ignore_case']
            : ['prohibited'],

        'remove_image' => ['sometimes', 'boolean'],
        'image' => !in_array($request->input('target_type'), ['channel','users'], true)
            ? ['prohibited']
            : ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
    ];

    $rules = array_replace($rules, UserAudience::rules($request->input('target_type') === 'users'));
    $validated = $request->validate($rules, [
        'image.dimensions' => 'حداقل ابعاد تصویر ۶۴۰ در ۳۶۰ پیکسل است.',
        'image.mimes' => 'فرمت تصویر معتبر نیست.',
        'image.max' => 'حجم تصویر باید حداکثر ۵ مگابایت باشد.',
    ]);

    try {

        $user = $telegramMiniAppService->authenticateRequest($request);

        $imagePath = null;

        if (in_array($validated['target_type'], ['channel','users'], true) && $request->hasFile('image')) {
            $imagePath = $request->file('image')
                ->store('ad-campaigns', 'public');
        }

        try {

            $campaign = DB::transaction(function () use (
                $validated,
                $user,
                $imagePath,
                $isSearch
            ) {

                $campaign = AdCampaign::create([
                    'telegram_user_id' => $user->id,
                    'title' => trim($validated['title']),
                    'target_type' => $validated['target_type'],
                    'audience' => $validated['audience'] ?? null,
                    'ad_text' => $isSearch ? '' : $validated['ad_text'],
                    'destination_url' => $isSearch ? '' : $validated['destination_url'],
                    'image_path' => $imagePath,
                    'status' => 'draft',
                ]);

                $destinationType = $isSearch
                    ? $validated['destination_type']
                    : ($validated['target_type'] === 'users' ? 'channel' : $validated['target_type']);

                $targets = collect($validated['targets'])
                    ->map(fn ($target) => strtolower(trim($target)))
                    ->unique()
                    ->values();

                foreach ($targets as $target) {
                    $campaign->targets()->create([
                        'target_type' => $destinationType,
                        'target_username' => $target,
                    ]);
                }

                if ($isSearch) {
                    $keywords = collect($validated['keywords'])
                        ->map(fn ($keyword) => trim($keyword))
                        ->unique(fn ($keyword) => mb_strtolower($keyword))
                        ->values();

                    foreach ($keywords as $keyword) {
                        $campaign->keywords()->create([
                            'keyword' => $keyword,
                        ]);
                    }
                }

                return $campaign;
            });

        } catch (\Throwable $e) {

            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $e;
        }

        return response()->json([
            'success' => true,
            'message' => 'پیش‌نویس تبلیغ با موفقیت ذخیره شد.',
            'campaign' => [
                'id' => $campaign->id,
                'status' => $campaign->status,
            ],
        ], 201);

    } catch (RuntimeException $e) {

        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 401);
    }
}

public function show(
    Request $request,
    TelegramMiniAppService $telegramMiniAppService
): JsonResponse {
    $validated = $request->validate([
        'init_data' => ['nullable', 'string'],
        'campaign_id' => ['required', 'integer', 'min:1'],
    ]);

    try {
       $user = $telegramMiniAppService->authenticateRequest($request);

        $campaign = AdCampaign::whereKey($validated['campaign_id'])
            ->where('telegram_user_id', $user->id)
            ->where('status', 'draft')
            ->with('targets')
            ->first();

        if (!$campaign) {
            return response()->json([
                'success' => false,
                'message' => 'پیش‌نویس موردنظر پیدا نشد یا قابل ویرایش نیست.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'campaign' => [
                'id' => $campaign->id,
                'title' => $campaign->title,
                'target_type' => $campaign->target_type,
                'audience' => $campaign->audience,
                'ad_text' => $campaign->ad_text,
                'destination_url' => $campaign->destination_url,
                'image_path' => $campaign->image_path,
                'image_url' => $campaign->image_path
                    ? Storage::disk('public')->url($campaign->image_path)
                    : null,
                'targets' => $campaign->targets->pluck('target_username')->values(),
            ],
        ]);

    } catch (RuntimeException $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 401);
    }
}
   

public function update(
    Request $request,
    TelegramMiniAppService $telegramMiniAppService
): JsonResponse {

    $isSearch = $request->input('target_type') === 'search';

    $rules = [
        'init_data' => ['nullable', 'string'],
        'campaign_id' => ['required', 'integer', 'min:1'],
        'title' => ['required', 'string', 'min:3', 'max:100'],

        'target_type' => ['required', 'in:channel,bot,search,users'],

        'ad_text' => $isSearch
            ? ['prohibited']
            : ['required', 'string', 'max:160'],

        'destination_url' => $isSearch
    ? ['prohibited']
    : [
        'required',
        'string',
        'max:2048',
        'regex:/^(?:@[a-zA-Z0-9_]{5,32}|https?:\/\/\S+)$/',
    ],
        'targets' => [
            'required',
            'array',
            'min:1',
            $isSearch ? 'max:1' : 'max:100',
        ],

        'targets.*' => [
            'required',
            'string',
            'regex:/^@[a-zA-Z0-9_]{5,32}$/',
        ],

        'destination_type' => $isSearch
            ? ['required', 'in:channel,bot']
            : ['prohibited'],

        'keywords' => $isSearch
            ? ['required', 'array', 'min:1', 'max:10']
            : ['prohibited'],

        'keywords.*' => $isSearch
            ? ['required', 'string', 'max:255', 'regex:/\S/', 'distinct:ignore_case']
            : ['prohibited'],

        'remove_image' => ['sometimes', 'boolean'],
        'image' => !in_array($request->input('target_type'), ['channel','users'], true)
            ? ['prohibited']
            : ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
    ];

    $rules = array_replace($rules, UserAudience::rules($request->input('target_type') === 'users'));
    $validated = $request->validate($rules, [
        'image.dimensions' => 'حداقل ابعاد تصویر ۶۴۰ در ۳۶۰ پیکسل است.',
        'image.mimes' => 'فرمت تصویر معتبر نیست.',
        'image.max' => 'حجم تصویر باید حداکثر ۵ مگابایت باشد.',
    ]);

    try {

      $user = $telegramMiniAppService->authenticateRequest($request);
        $campaign = AdCampaign::whereKey($validated['campaign_id'])
            ->where('telegram_user_id', $user->id)
            ->where('status', 'draft')
            ->first();

        if (!$campaign) {
            return response()->json([
                'success' => false,
                'message' => 'پیش‌نویس پیدا نشد یا قابل ویرایش نیست.',
            ], 404);
        }

        $oldImagePath = $campaign->image_path;
        $newImagePath = null;

        if (in_array($validated['target_type'], ['channel','users'], true) && $request->hasFile('image')) {
            $newImagePath = $request->file('image')
                ->store('ad-campaigns', 'public');
        }

        try {

            DB::transaction(function () use (
                $campaign,
                $validated,
                $newImagePath,
                $isSearch
            ) {

                $campaign = AdCampaign::whereKey($campaign->id)->where('status', 'draft')
                    ->lockForUpdate()->firstOrFail();
                $campaign->update([
                    'title' => trim($validated['title']),
                    'target_type' => $validated['target_type'],
                    'audience' => $validated['audience'] ?? null,

                    'ad_text' => $isSearch
                        ? ''
                        : $validated['ad_text'],

                    'destination_url' => $isSearch
                        ? ''
                        : $validated['destination_url'],

                    'image_path' => !in_array($validated['target_type'], ['channel','users'], true)
                        ? null
                        : ($newImagePath ?? (!empty($validated['remove_image']) ? null : $campaign->image_path)),
                ]);

                $campaign->targets()->delete();
                $campaign->keywords()->delete();

                $destinationType = $isSearch
                    ? $validated['destination_type']
                    : ($validated['target_type'] === 'users' ? 'channel' : $validated['target_type']);

                $targets = collect($validated['targets'])
                    ->map(fn ($target) => strtolower(trim($target)))
                    ->unique()
                    ->values();

                foreach ($targets as $target) {
                    $campaign->targets()->create([
                        'target_type' => $destinationType,
                        'target_username' => $target,
                    ]);
                }

                if ($isSearch) {

                    $keywords = collect($validated['keywords'])
                        ->map(fn ($keyword) => trim($keyword))
                        ->unique(fn ($keyword) => mb_strtolower($keyword))
                        ->values();

                    foreach ($keywords as $keyword) {
                        $campaign->keywords()->create([
                            'keyword' => $keyword,
                        ]);
                    }
                }
            });

        } catch (\Throwable $e) {

            if ($newImagePath) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $e;
        }

        // حذف تصویر قبلی در صورت جایگزینی یا تغییر به ربات یا جستجو
        if (
            $oldImagePath &&
            (!in_array($validated['target_type'], ['channel','users'], true) || $newImagePath || !empty($validated['remove_image']))
        ) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return response()->json([
            'success' => true,
            'message' => 'پیش‌نویس با موفقیت به‌روزرسانی شد.',
            'campaign' => [
                'id' => $campaign->id,
                'status' => $campaign->status,
            ],
        ]);

    } catch (RuntimeException $e) {

        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 401);
    }
}


    public function publish(
    Request $request,
    TelegramMiniAppService $telegramMiniAppService,
    TelegramService $telegramService
): JsonResponse {
    $validated = $request->validate([
        'init_data' => ['nullable', 'string'],
        'campaign_id' => ['required', 'integer', 'min:1'],
        'budget' => ['required', 'integer', 'min:1', 'max:9007199254740991'],
    ]);

    try {
        $user = $telegramMiniAppService->authenticateRequest($request);

        $result = DB::transaction(function () use ($validated, $user) {
            $campaign = AdCampaign::whereKey($validated['campaign_id'])
                ->where('telegram_user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (!$campaign) {
                return ['status' => 'not_found'];
            }

            if ($campaign->status === 'pending') {
                return [
                    'status' => 'already_published',
                    'campaign' => $campaign,
                ];
            }

            if ($campaign->status !== 'draft') {
                return ['status' => 'invalid_status'];
            }

            $wallet = Wallet::where('telegram_user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (!$wallet) {
                return ['status' => 'wallet_not_found'];
            }

            $budget = (int) $validated['budget'];

            if ($wallet->reserved_balance !== 0) {
                throw new \RuntimeException('Unsettled legacy wallet');
            }
            $minimum = \App\Models\PaymentSetting::minimumAmount();
            if ($budget < $minimum) {
                return ['status' => 'below_minimum', 'minimum_amount' => $minimum];
            }
            $availableBalance = $wallet->balance;

            if ($availableBalance < $budget) {
                return [
                    'status' => 'insufficient_balance',
                    'available_balance' => $availableBalance,
                    'required_budget' => $budget,
                ];
            }

            if (WalletTransaction::where('ad_campaign_id', $campaign->id)->exists()) {
                throw new \RuntimeException('Draft already has financial records');
            }
            $after = $availableBalance - $budget;
            $wallet->balance = $after;
            $campaign->budget = $budget;
            $campaign->status = 'pending';
            $entry = WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'telegram_user_id' => $user->id,
                'ad_campaign_id' => $campaign->id,
                'type' => 'campaign',
                'amount' => $budget,
                'balance_before' => $availableBalance,
                'balance_after' => $after,
                'description' => 'کسر بودجه کمپین شماره ' . $campaign->id,
            ]);
            if (!$entry->exists || !$wallet->save() || !$campaign->save()) {
                throw new \RuntimeException('Campaign debit failed');
            }

            return [
                'status' => 'published',
                'campaign' => $campaign,
            ];
        });

        if ($result['status'] === 'not_found') {
            return response()->json([
                'success' => false,
                'message' => 'کمپین موردنظر پیدا نشد.',
            ], 404);
        }

        if ($result['status'] === 'invalid_status') {
            return response()->json([
                'success' => false,
                'message' => 'این کمپین در وضعیت قابل انتشار نیست.',
            ], 422);
        }

        if ($result['status'] === 'wallet_not_found') {
            return response()->json([
                'success' => false,
                'message' => 'کیف پول پیدا نشد.',
            ], 404);
        }

        if ($result['status'] === 'below_minimum') {
            return response()->json([
                'success' => false,
                'minimum_amount' => $result['minimum_amount'],
                'message' => 'حداقل بودجه کمپین ' . number_format($result['minimum_amount']) . ' تومان است.',
            ], 422);
        }

        if ($result['status'] === 'insufficient_balance') {
            return response()->json([
                'success' => false,
                'message' => 'موجودی قابل استفاده برای این بودجه کافی نیست.',
                'available_balance' => $result['available_balance'],
                'required_budget' => $result['required_budget'],
            ], 422);
        }

        if ($result['status'] === 'already_published') {
            return response()->json([
                'success' => true,
                'message' => 'این کمپین قبلاً برای بررسی ارسال شده است.',
                'campaign' => [
                    'id' => $result['campaign']->id,
                    'status' => $result['campaign']->status,
                ],
            ]);
        }

        /*
         * ارسال اطلاعات کمپین به ادمین
         * فقط بعد از انتشار موفق
         */
        try {
            $adminId = config('services.telegram.admin_id');

            if ($adminId) {
                $campaign = AdCampaign::with([
                    'telegramUser',
                    'targets',
                    'keywords',
                ])->find($result['campaign']->id);

                if ($campaign) {
                    $owner = $campaign->telegramUser;

                    $ownerName = trim(
                        ($owner->first_name ?? '') . ' ' .
                        ($owner->last_name ?? '')
                    );

                    $username = $owner->username
                        ? '@' . $owner->username
                        : 'ندارد';

                    $phone = $owner->phone ?? 'ثبت نشده';

                    $targetType = match ($campaign->target_type) {
                        'channel' => 'کانال',
                        'users' => 'کاربران',
                        'bot' => 'ربات',
                        'search' => 'تبلیغات جستجو',
                        default => $campaign->target_type,
                    };

                    $targets = $campaign->targets
                        ->pluck('target_username')
                        ->implode("\n");

                    $message =
                        "🆕 کمپین جدید برای بررسی\n\n" .
                        "🆔 شناسه کمپین: {$campaign->id}\n" .
                        "📌 عنوان: {$campaign->title}\n" .
                        "📢 نوع کمپین: {$targetType}\n\n" .
                        "👤 مشخصات تبلیغ‌دهنده\n" .
                        "نام: " . ($ownerName ?: 'ثبت نشده') . "\n" .
                        "نام کاربری: {$username}\n" .
                        "شناسه تلگرام: {$owner->telegram_id}\n" .
                        "موبایل: {$phone}\n\n";

                    if ($campaign->target_type === 'search') {
                        $destinationType = $campaign->targets
                            ->first()?->target_type;

                        $message .=
                            "🔎 عبارت‌های جستجو:\n" .
                            $campaign->keywords
                                ->pluck('keyword')
                                ->implode("\n") .
                            "\n\n" .
                            "🎯 نوع مقصد: " .
                            ($destinationType === 'bot' ? 'ربات' : 'کانال') .
                            "\n";
                    } else {
                        $message .=
                            "📝 متن تبلیغ:\n" .
                            ($campaign->ad_text ?: 'ندارد') .
                            "\n\n" .
                            "🔗 لینک مقصد:\n" .
                            ($campaign->destination_url ?: 'ندارد') .
                            "\n\n";
                    }

                    if ($campaign->target_type === 'users') {
                        $message .= "👥 " . UserAudience::summary($campaign->audience) . "\n";
                        if (mb_strlen($message . $targets) > 3700) {
                            $targets = $campaign->targets->take(12)->pluck('target_username')->implode("\n")
                                . "\nفهرست کامل در پنل ادمین (" . $campaign->targets->count() . " کانال)";
                        }
                    }
                    $message .=
                        ($campaign->target_type === 'users' ? "🎯 مخاطبان کانال‌ها:\n" : "🎯 مقصدها:\n") .
                        ($targets ?: 'ثبت نشده') .
                        "\n\n" .
                        "💰 بودجه: " .
                        number_format($campaign->budget) .
                        " تومان";

                 
$keyboard = [
    'inline_keyboard' => [
        [
            [
                'text' => '✅ تأیید',
                'callback_data' => 'campaign_approve_' . $campaign->id,
            ],
            [
                'text' => '❌ رد',
                'callback_data' => 'campaign_reject_' . $campaign->id,
            ],
        ],
        [
            [
                'text' => '🚀 در حال اجرا',
                'callback_data' => 'campaign_active_' . $campaign->id,
            ],
            [
                'text' => '🏁 تکمیل‌شده',
                'callback_data' => 'campaign_completed_' . $campaign->id,
            ],
        ],
    ],
];

// اگر کمپین عکس داشته باشد
if (
    !empty($campaign->image_path) &&
    Storage::disk('public')->exists($campaign->image_path)
) {
    $photoPath = Storage::disk('public')->path($campaign->image_path);

    // محدودیت کپشن عکس تلگرام ۱۰۲۴ کاراکتر است
    if (mb_strlen($message) <= 1024) {
        $telegramService->sendPhotoFile(
    $adminId,
    $photoPath,
    $message,
    $keyboard
);
    } else {
        // ابتدا عکس
        $telegramService->sendPhotoFile(
    $adminId,
    $photoPath,
    "🆕 کمپین جدید برای بررسی\nشناسه کمپین: {$campaign->id}"
);

        // سپس اطلاعات کامل همراه دکمه‌های مدیریت
        $telegramService->sendMessage(
            $adminId,
            $message,
            $keyboard
        );
    }
} else {
    // اگر عکس نداشت، پیام متنی معمولی ارسال شود
    $telegramService->sendMessage(
        $adminId,
        $message,
        $keyboard
    );
}

                }
            }
        } catch (Throwable $e) {
            \Illuminate\Support\Facades\Log::error(
                'Admin campaign notification failed',
                [
                    'campaign_id' => $result['campaign']->id,
                    'error' => $e->getMessage(),
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'کمپین با موفقیت برای بررسی مدیریت ارسال شد.',
            'campaign' => [
                'id' => $result['campaign']->id,
                'status' => $result['campaign']->status,
                'budget' => $result['campaign']->budget,
            ],
        ]);

    } catch (RuntimeException $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 401);
    }
}
}
