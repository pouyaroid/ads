<?php

namespace App\Http\Controllers;

use App\Models\DepositRequest;
use App\Models\PaymentSetting;
use App\Services\TelegramMiniAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

class DepositRequestController extends Controller
{
    public function store(
        Request $request,
        TelegramMiniAppService $telegramMiniAppService
    ) {
        $request->validate([
            'init_data' => ['nullable', 'string'],
            'amount' => ['required', 'integer', 'min:1', 'max:9007199254740991'],
        ]);

        try {
            $user = $telegramMiniAppService->authenticateRequest($request);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => 'احراز هویت تلگرام ناموفق بود.',
            ], 401);
        }

        $setting = PaymentSetting::current();

        if (!$setting) {
            return response()->json([
                'success' => false,
                'message' => 'در حال حاضر امکان شارژ کیف پول وجود ندارد.',
            ], 503);
        }

        if ($request->amount < $setting->minimum_amount) {
            return response()->json([
                'success' => false,
                'minimum_amount' => $setting->minimum_amount,
                'message' => 'حداقل مبلغ شارژ ' .
                    number_format($setting->minimum_amount) .
                    ' تومان است.',
            ], 422);
        }

        $deposit = DepositRequest::create([
            'tracking_code' => 'DEP-' . strtoupper(Str::random(12)),
            'telegram_user_id' => $user->id,
            'amount' => $request->amount,
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'درخواست شارژ با موفقیت ثبت شد.',
            'deposit' => [
                'tracking_code' => $deposit->tracking_code,
                'amount' => $deposit->amount,
                'status' => $deposit->status,
            ],
            'payment' => [
                'card_number' => $setting->card_number,
                'card_holder' => $setting->card_holder,
                'minimum_amount' => $setting->minimum_amount,
            ],
        ]);
    }
}
