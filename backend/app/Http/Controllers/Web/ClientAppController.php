<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ClientProfile;
use App\Models\MealLog;
use App\Services\FoodSearchService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientAppController extends Controller
{
    public function dashboard(Request $request): View
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $date = $validated['date'] ?? Carbon::today()->toDateString();
        $selectedDate = Carbon::parse($date);
        $clientProfile = $this->currentClientProfile($request);
        $summary = $clientProfile->getDailySummary($date);

        return view('client.dashboard', [
            'user' => $request->user(),
            'clientProfile' => $clientProfile,
            'summary' => $summary,
            'selectedDate' => $selectedDate,
            'prevDate' => $selectedDate->copy()->subDay()->toDateString(),
            'nextDate' => $selectedDate->copy()->addDay()->toDateString(),
            'apiToken' => $this->ensureSessionApiToken($request),
        ]);
    }

    public function search(Request $request, FoodSearchService $foodSearchService): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'meal_time' => ['nullable', 'in:breakfast,lunch,dinner,snack'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $clientProfile = $this->currentClientProfile($request);
        $clientProfile->loadMissing('activeTarget');

        $initialQuery = $validated['q'] ?? '';
        $initialFoods = $foodSearchService->search($initialQuery, 25);

        $hour = (int) now()->format('H');
        $autoMealTime = match (true) {
            $hour < 11 => MealLog::TIME_BREAKFAST,
            $hour < 15 => MealLog::TIME_LUNCH,
            $hour < 18 => MealLog::TIME_SNACK,
            default => MealLog::TIME_DINNER,
        };

        $selectedMealTime = $validated['meal_time'] ?? $autoMealTime;
        $selectedDate = $validated['date'] ?? Carbon::today()->toDateString();

        return view('client.search', [
            'user' => $request->user(),
            'clientProfile' => $clientProfile,
            'activeTarget' => $clientProfile->activeTarget,
            'initialQuery' => $initialQuery,
            'initialFoods' => $initialFoods,
            'selectedMealTime' => $selectedMealTime,
            'selectedDate' => $selectedDate,
            'apiToken' => $this->ensureSessionApiToken($request),
        ]);
    }

    public function settings(Request $request): View
    {
        $clientProfile = $this->currentClientProfile($request);
        $clientProfile->loadMissing(['coach.user', 'activeTarget']);

        return view('client.settings', [
            'user' => $request->user(),
            'clientProfile' => $clientProfile,
            'coach' => $clientProfile->coach,
            'activeTarget' => $clientProfile->activeTarget,
            'isTargetLocked' => $clientProfile->isTargetLocked(),
            'hasActiveCoach' => $clientProfile->hasActiveCoach(),
            'apiToken' => $this->ensureSessionApiToken($request),
        ]);
    }

    private function currentClientProfile(Request $request): ClientProfile
    {
        return $request->user()->clientProfile()->firstOrFail();
    }

    private function ensureSessionApiToken(Request $request): string
    {
        $user = $request->user();
        $existingToken = $request->session()->get('nutricoach_api_token');
        $existingTokenId = $request->session()->get('nutricoach_api_token_id');

        if (is_string($existingToken) && $existingToken !== '' && $existingTokenId) {
            $stillValid = $user->tokens()->whereKey($existingTokenId)->exists();
            if ($stillValid) {
                return $existingToken;
            }
        }

        $newToken = $user->createToken('web_mobile_client');
        $request->session()->put('nutricoach_api_token', $newToken->plainTextToken);
        $request->session()->put('nutricoach_api_token_id', $newToken->accessToken->id);

        return $newToken->plainTextToken;
    }
}
