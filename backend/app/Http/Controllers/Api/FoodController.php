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
        ]);

        $keyword = $validated['q'] ?? '';
        $limit = (int) ($validated['limit'] ?? 20);
        $foods = $foodSearchService->search($keyword, $limit);

        return response()->json([
            'query' => $keyword,
            'source' => 'local_cache',
            'count' => $foods->count(),
            'foods' => $foods,
        ]);
    }
}
