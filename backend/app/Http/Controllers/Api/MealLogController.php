<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MealLog;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class MealLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $clientProfile = $request->user()->clientProfile()->firstOrFail();

        $logs = $clientProfile->mealLogs()
            ->with('foodItem')
            ->when(isset($validated['date']), fn ($q) => $q->whereDate('consumed_at', $validated['date']))
            ->when(isset($validated['start_date']), fn ($q) => $q->whereDate('consumed_at', '>=', $validated['start_date']))
            ->when(isset($validated['end_date']), fn ($q) => $q->whereDate('consumed_at', '<=', $validated['end_date']))
            ->orderByDesc('consumed_at')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'count' => $logs->count(),
            'meal_logs' => $logs,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'food_item_id' => ['required', 'integer', 'exists:food_items,id'],
            'serving_grams' => ['required', 'numeric', 'min:1', 'max:5000'],
            'meal_time' => ['required', Rule::in([
                MealLog::TIME_BREAKFAST,
                MealLog::TIME_LUNCH,
                MealLog::TIME_DINNER,
                MealLog::TIME_SNACK,
            ])],
            'consumed_at' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $clientProfile = $request->user()->clientProfile()->firstOrFail();
        $consumedAt = $validated['consumed_at'] ?? Carbon::today()->toDateString();

        $mealLog = $clientProfile->mealLogs()->create([
            'food_item_id' => $validated['food_item_id'],
            'serving_grams' => $validated['serving_grams'],
            'meal_time' => $validated['meal_time'],
            'consumed_at' => $consumedAt,
        ]);

        $mealLog->load('foodItem');

        return response()->json([
            'message' => 'Catatan makanan berhasil disimpan.',
            'meal_log' => $mealLog,
            'daily_summary' => $clientProfile->getDailySummary($consumedAt),
        ], Response::HTTP_CREATED);
    }

    public function update(Request $request, MealLog $mealLog): JsonResponse
    {
        $clientProfile = $request->user()->clientProfile()->firstOrFail();

        if ((int) $mealLog->client_id !== (int) $clientProfile->id) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses untuk mengubah catatan makanan ini.',
            ], Response::HTTP_FORBIDDEN);
        }

        $validated = $request->validate([
            'food_item_id' => ['sometimes', 'integer', 'exists:food_items,id'],
            'serving_grams' => ['sometimes', 'numeric', 'min:1', 'max:5000'],
            'meal_time' => ['sometimes', Rule::in([
                MealLog::TIME_BREAKFAST,
                MealLog::TIME_LUNCH,
                MealLog::TIME_DINNER,
                MealLog::TIME_SNACK,
            ])],
            'consumed_at' => ['sometimes', 'date_format:Y-m-d'],
        ]);

        $mealLog->update($validated);
        $mealLog->load('foodItem');

        $summaryDate = $mealLog->consumed_at instanceof Carbon
            ? $mealLog->consumed_at->toDateString()
            : Carbon::parse($mealLog->consumed_at)->toDateString();

        return response()->json([
            'message' => 'Catatan makanan berhasil diperbarui.',
            'meal_log' => $mealLog,
            'daily_summary' => $clientProfile->getDailySummary($summaryDate),
        ]);
    }

    public function destroy(Request $request, MealLog $mealLog): JsonResponse
    {
        $clientProfile = $request->user()->clientProfile()->firstOrFail();

        if ((int) $mealLog->client_id !== (int) $clientProfile->id) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses untuk menghapus catatan makanan ini.',
            ], Response::HTTP_FORBIDDEN);
        }

        $summaryDate = $mealLog->consumed_at instanceof Carbon
            ? $mealLog->consumed_at->toDateString()
            : Carbon::parse($mealLog->consumed_at)->toDateString();

        $mealLog->delete();

        return response()->json([
            'message' => 'Catatan makanan berhasil dihapus.',
            'daily_summary' => $clientProfile->getDailySummary($summaryDate),
        ]);
    }
}
