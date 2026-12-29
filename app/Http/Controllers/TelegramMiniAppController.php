<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use App\Models\AdCampaign;
use App\Services\TelegramMiniAppService;
use App\Models\Channel;
use App\Models\TelegramUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class TelegramMiniAppController extends Controller
{
    public function pricing(): JsonResponse
    {
        return response()->json(['plans' => \App\Services\CampaignCheckout::plans(), 'minimum_amount' => \App\Models\PaymentSetting::minimumAmount()])
            ->header('Cache-Control', 'no-store');
    }

    public function authenticate(
    Request $request,
    TelegramMiniAppService $telegramMiniAppService
): JsonResponse {
    try {
    if ($request->filled('init_data')) {

        $request->validate([
            'init_data' => ['required', 'string'],
        ]);

        // احراز هویت اولیه با اطلاعات معتبر تلگرام
        $user = $telegramMiniAppService->authenticate(
            $request->input('init_data')
        );

        // ایجاد نشست امن و ذخیره شناسه کاربر
        $request->session()->regenerate();
        $request->session()->put('telegram_user_id', $user->id);

    } else {

        // ورود با نشست قبلی
        $user = TelegramUser::find(
            $request->session()->get('telegram_user_id')
        );

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'نشست شما معتبر نیست. لطفاً از طریق تلگرام وارد شوید.',
            ], 401);
        }
    }

        $wallet = Wallet::firstOrCreate(
            ['telegram_user_id' => $user->id],
            [
                'balance' => 0,
                'reserved_balance' => 0,
            ]
        );

        $campaignStats = [
    'total' => AdCampaign::where(
        'telegram_user_id',
        $user->id
    )->count(),

    'active' => AdCampaign::where(
        'telegram_user_id',
        $user->id
    )->where('status', 'active')->count(),

    'latest' => AdCampaign::where(
        'telegram_user_id',
        $user->id
    )
        ->latest('id')
        ->first(),
];
        return response()->json([
            'success' => true,
            'message' => 'Authentication successful.',
            'plans' => \App\Services\CampaignCheckout::plans(), 'minimum_amount' => \App\Models\PaymentSetting::minimumAmount(),

            'user' => [
                'id' => $user->id,
                'telegram_id' => $user->telegram_id,
                'username' => $user->username,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'phone' => $user->phone,
            ],

            'wallet' => [
                'balance' => $wallet->balance,
                'available_balance' => $wallet->balance,
            ],

            'campaigns' => $campaignStats,
        ]);

    } catch (RuntimeException $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 401);
    }
}
    /**
 * دریافت فهرست کمپین‌های تبلیغاتی کاربر
 */
public function campaigns(
    Request $request,
    TelegramMiniAppService $telegramMiniAppService
): JsonResponse {
    $request->validate([
        'init_data' => ['nullable', 'string'],
        'status' => [
            'nullable',
            'in:all,awaiting_payment,awaiting_payment_approval,draft,pending,approved,active,completed,rejected',
        ],
        'page' => ['nullable', 'integer', 'min:1'],
    ]);

    try {
        $user = $telegramMiniAppService->authenticateRequest($request);
       

        $query = AdCampaign::where(
            'telegram_user_id',
            $user->id
        );

        // فیلتر بر اساس وضعیت کمپین
        $status = $request->input('status', 'all');

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        // دریافت کمپین‌ها با صفحه‌بندی
       $campaigns = $query
    ->withCount('targets')
    ->with(['report','telegramAdsAd:id,ad_campaign_id,telegram_ad_id','targets:id,ad_campaign_id,target_type'])
    ->latest('id')
    ->paginate(10);

        $performance = app(\App\Services\TelegramAdStats::class)->reports($campaigns->getCollection());

        return response()->json([
            'success' => true,

            'balance' => (int) $user->wallet?->balance,
            'campaigns' => $campaigns->getCollection()
    ->map(function ($campaign) use ($performance) {
        $showReport = in_array(
            $campaign->status,
            ['pending', 'approved', 'active', 'completed'],
            true
        );

        return [
            'id' => $campaign->id,
            'title' => $campaign->title,
            'ad_text' => $campaign->ad_text,
            'destination_url' => $campaign->destination_url,
            'budget' => $campaign->budget,
            'status' => $campaign->status,
            'image_path' => $campaign->image_path,
'image_url' => $campaign->image_path
    ? \Illuminate\Support\Facades\Storage::disk('public')->url($campaign->image_path)
    : null,
            'audience_summary' => \App\Services\UserAudience::summary($campaign->audience),
            'targets_count' => $campaign->targets_count,
            'created_at' => $campaign->created_at?->toIso8601String(),

           'target_type' => $campaign->target_type,
           'report' => $showReport ? ($performance[$campaign->id] ?? null) : null,
        ];
    })
    ->values(),

            'pagination' => [
                'current_page' => $campaigns->currentPage(),
                'last_page' => $campaigns->lastPage(),
                'has_more' => $campaigns->hasMorePages(),
                'total' => $campaigns->total(),
            ],
        ]);

    } catch (RuntimeException $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 401);
    }
}

    /**
     * دریافت کانال‌های فعال بانک به تفکیک دسته‌بندی
     */
    public function channels(
        Request $request,
        TelegramMiniAppService $telegramMiniAppService
    ): JsonResponse {
        $request->validate([
            'init_data' => ['nullable', 'string'],
        ]);

        try {
           $telegramMiniAppService->authenticateRequest($request);

            $channels = Channel::where('is_active', true)
                ->orderBy('category')
                ->orderBy('title')
                ->get([
                    'id',
                    'category',
                    'title',
                    'username',
                    'members_count',
                ]);

            $categories = $channels
                ->groupBy('category')
                ->map(function ($items, $category) {
                    return [
                        'name' => $category,
                        'channels' => $items->values(),
                    ];
                })
                ->values();

            return response()->json([
                'success' => true,
                'categories' => $categories,
            ]);

        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 401);
        }
    }


    /**
     * دریافت تاریخچه تراکنش‌های کیف پول
     */
    public function transactions(
        Request $request,
        TelegramMiniAppService $telegramMiniAppService
    ): JsonResponse {
        $request->validate([
            'init_data' => ['nullable', 'string'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        try {
            // احراز هویت مجدد کاربر تلگرام
           $user = $telegramMiniAppService->authenticateRequest($request);
            // فقط کیف پول متعلق به همین کاربر
            $wallet = Wallet::where('telegram_user_id', $user->id)
                ->first();

            if (!$wallet) {
                return response()->json([
                    'success' => true,
                    'transactions' => [],
                    'pagination' => [
                        'current_page' => 1,
                        'last_page' => 1,
                        'has_more' => false,
                    ],
                ]);
            }

            // دریافت ۱۵ تراکنش در هر صفحه
            $transactions = $wallet->transactions()
                ->latest('id')
                ->paginate(15);

            return response()->json([
                'success' => true,

                'transactions' => $transactions->getCollection()
                    ->map(function ($transaction) {
                        return [
                            'id' => $transaction->id,
                            'type' => $transaction->type,
                            'amount' => $transaction->amount,
                            'balance_before' => $transaction->balance_before,
                            'balance_after' => $transaction->balance_after,
                            'description' => $transaction->description,
                            'created_at' => $transaction->created_at?->toIso8601String(),
                        ];
                    })
                    ->values(),

                'pagination' => [
                    'current_page' => $transactions->currentPage(),
                    'last_page' => $transactions->lastPage(),
                    'has_more' => $transactions->hasMorePages(),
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
