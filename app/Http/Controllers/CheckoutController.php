<?php

namespace App\Http\Controllers;

use App\Services\CampaignCheckout;
use App\Services\CampaignReceipt;
use App\Services\TelegramMiniAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

final class CheckoutController extends Controller
{
    public function __invoke(Request $request, string $action, TelegramMiniAppService $auth, CampaignCheckout $checkout): JsonResponse
    {
        try {
            $user = $auth->authenticateRequest($request);
        } catch (RuntimeException) {
            abort(401, 'مینی‌اپ را دوباره از تلگرام باز کنید.');
        }
        $rules = ['campaign_id' => 'required|integer|min:1'];
        if ($action === 'open') {
            $rules += ['tariff' => 'required|integer|min:1', 'budget' => 'required|integer|min:1|max:9007199254740991', 'expected' => 'required|integer|min:1|max:9007199254740991'];
        }
        if (in_array($action, ['cancel', 'prompt'], true)) {
            $rules['tracking'] = 'required|string|max:40';
        }
        $v = $request->validate($rules);
        if (in_array($action, ['open', 'resume'], true)) {
            $result = $checkout->open($user->id, $v['campaign_id'], $v['budget'] ?? null, $v['expected'] ?? null, $v['tariff'] ?? null);

            return response()->json($result)->header('Cache-Control', 'private, no-store');
        }
        if ($action === 'prompt') {
            app(CampaignReceipt::class)->prompt($user, $v['campaign_id'], $v['tracking']);

            return response()->json(['success' => true]);
        }
        abort_unless($action === 'cancel', 404);
        $checkout->cancel($user->id, $v['campaign_id'], $v['tracking']);

        return response()->json(['success' => true]);
    }
}
