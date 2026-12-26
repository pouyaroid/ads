<?php

namespace App\Http\Controllers;

use App\Services\AdTextOptimizerQuota;
use App\Services\AdTextOptimizerService;
use App\Services\TelegramMiniAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

final class AdTextOptimizerController extends Controller
{
    public function status(
        Request $request,
        TelegramMiniAppService $auth,
        AdTextOptimizerService $optimizer,
        AdTextOptimizerQuota $quota,
    ): JsonResponse {
        $request->validate(['init_data' => ['nullable', 'string']]);

        try {
            $user = $auth->authenticateRequest($request);
        } catch (RuntimeException) {
            return $this->unauthenticated();
        }

        return response()->json([
            'success' => true,
            'enabled' => $optimizer->available(),
            'quota' => $quota->status($user),
        ])->header('Cache-Control', 'no-store');
    }

    public function optimize(
        Request $request,
        TelegramMiniAppService $auth,
        AdTextOptimizerService $optimizer,
        AdTextOptimizerQuota $quota,
    ): JsonResponse {
        $data = $request->validate([
            'init_data' => ['nullable', 'string'],
            'text' => ['required', 'string', 'max:160'],
            'style' => ['required', 'string', Rule::in(array_keys(AdTextOptimizerService::STYLES))],
            'target_type' => ['required', 'string', Rule::in(['channel', 'bot'])],
        ]);

        try {
            $user = $auth->authenticateRequest($request);
        } catch (RuntimeException) {
            return $this->unauthenticated();
        }

        $text = trim($data['text']);
        if ($text === '' || ! mb_check_encoding($text, 'UTF-8')
            || AdTextOptimizerService::textLength($text) > AdTextOptimizerService::MAX_TEXT_LENGTH) {
            return response()->json([
                'success' => false,
                'message' => 'متن تبلیغ باید بین ۱ تا ۱۶۰ کاراکتر باشد.',
                'quota' => $quota->status($user),
            ], 422);
        }

        if (! $optimizer->available()) {
            return response()->json([
                'success' => false,
                'message' => 'بهینه‌ساز هوش مصنوعی در حال حاضر در دسترس نیست.',
                'quota' => $quota->status($user),
            ], 503);
        }

        if (! $quota->reserve($user)) {
            return response()->json([
                'success' => false,
                'message' => 'سهمیه امروز شما تمام شده است. فردا دوباره تلاش کنید.',
                'quota' => $quota->status($user),
            ], 429);
        }

        try {
            $suggestions = $optimizer->optimize($text, $data['style'], $data['target_type']);
        } catch (Throwable $error) {
            // Do not log request content, credentials, or raw provider errors.
            Log::warning('Ad text optimizer failed', ['exception' => get_class($error)]);

            $providerLimited = $error instanceof RequestException && $error->response->status() === 429;

            return response()->json([
                'success' => false,
                'message' => $providerLimited
                    ? 'ظرفیت سرویس هوش مصنوعی موقتاً پر شده است. متن اصلی شما محفوظ است.'
                    : 'هوش مصنوعی نتوانست سه متن معتبر تولید کند. متن اصلی شما محفوظ است.',
                'quota' => $quota->status($user),
            ], 502);
        }

        return response()->json([
            'success' => true,
            'suggestions' => $suggestions,
            'quota' => $quota->status($user),
        ])->header('Cache-Control', 'no-store');
    }

    private function unauthenticated(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'نشست شما معتبر نیست. دوباره از تلگرام وارد شوید.',
        ], 401);
    }
}
