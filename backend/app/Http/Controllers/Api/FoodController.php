<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FoodSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FoodController extends Controller
{
    public function search(Request $request, FoodSearchService $foodSearchService): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
            'refresh' => ['nullable', 'boolean'],
            'local_only' => ['nullable', 'boolean'],
        ]);

        $keyword = $validated['q'] ?? '';
        $limit = (int) ($validated['limit'] ?? 20);
        $forceRefresh = $request->boolean('refresh');
        $localOnly = $request->boolean('local_only');

        $result = $foodSearchService->searchWithMetadata(
            keyword: $keyword,
            limit: $limit,
            forceRefresh: $forceRefresh,
            localOnly: $localOnly,
            userId: $request->user()?->id,
        );

        return response()->json([
            'query' => $result['query'],
            'source' => $result['source'],
            'provider' => $result['provider'],
            'provider_configured' => $foodSearchService->isActiveProviderConfigured($result['provider']),
            'cached_new_items' => $result['cached_new_items'],
            'rate_limited' => $result['rate_limited'],
            'remaining_daily_quota' => $result['remaining_daily_quota'],
            'count' => $result['foods']->count(),
            'foods' => $result['foods'],
        ]);
    }
}
