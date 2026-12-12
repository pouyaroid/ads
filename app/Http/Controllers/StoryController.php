<?php

namespace App\Http\Controllers;

use App\Models\Story;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Services\TelegramMiniAppService;
use RuntimeException;

class StoryController extends Controller
{
    public function index(
        Request $request,
        TelegramMiniAppService $telegramMiniAppService
    ): JsonResponse {
        $request->validate([
            'init_data' => ['nullable', 'string'],
        ]);

        try {
            $telegramMiniAppService->authenticateRequest($request);

            $stories = Story::where('is_active', true)
                ->with(['items' => function ($query) {
                    $query->orderBy('sort_order')
                        ->orderBy('id');
                }])
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(function ($story) {
                    return [
                        'id' => $story->id,
                        'title' => $story->title,
                        'description' => $story->description,
                        'images' => $story->items->map(function ($item) {
                            return [
                                'id' => $item->id,
                                'url' => asset('storage/' . $item->image_path),
                            ];
                        })->values(),
                    ];
                });

            return response()->json([
                'success' => true,
                'stories' => $stories,
            ]);

        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 401);
        }
    }
}
