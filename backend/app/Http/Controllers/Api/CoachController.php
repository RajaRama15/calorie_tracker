<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClientProfile;
use App\Models\CoachProfile;
use App\Models\NutritionTarget;
use App\Services\CoachAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class CoachController extends Controller
{
    public function showProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $coach = $user->coachProfile()->firstOrFail();

        $activeClientsCount = $coach->activeClients()->count();
        $inactiveClientsCount = $coach->clients()
            ->whereHas('user', fn ($q) => $q->where('is_active', false))
            ->count();

        return response()->json([
            'coach' => [
                'id' => $coach->id,
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'certification' => $coach->certification,
                'gym_name' => $coach->gym_name,
                'referral_code' => $coach->referral_code,
                'stats' => [
                    'active_clients_count' => $activeClientsCount,
                    'inactive_clients_count' => $inactiveClientsCount,
                ],
            ],
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'certification' => ['nullable', 'string', 'max:255'],
            'gym_name' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        if (array_key_exists('name', $validated)) {
            $user->update(['name' => $validated['name']]);
        }

        $coach = $user->coachProfile()->firstOrFail();
        $coachUpdates = array_intersect_key($validated, array_flip(['certification', 'gym_name']));
        if (! empty($coachUpdates)) {
            $coach->update($coachUpdates);
        }

        return response()->json([
            'message' => 'Profil pelatih berhasil diperbarui.',
            'coach' => [
                'id' => $coach->id,
                'name' => $user->name,
                'certification' => $coach->certification,
                'gym_name' => $coach->gym_name,
                'referral_code' => $coach->referral_code,
            ],
        ]);
    }

    public function listClients(Request $request, CoachAnalyticsService $analyticsService): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['active', 'inactive', 'all'])],
            'filter' => ['nullable', Rule::in(['all', 'low_protein', 'over_calories', 'no_log'])],
            'search' => ['nullable', 'string', 'max:100'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $coach = $request->user()->coachProfile()->firstOrFail();

        $result = $analyticsService->getClientList(
            coach: $coach,
            status: $validated['status'] ?? 'active',
            filter: $validated['filter'] ?? 'all',
            search: $validated['search'] ?? null,
            date: $validated['date'] ?? null,
        );

        return response()->json($result);
    }

    public function clientAnalytics(
        Request $request,
        ClientProfile $clientProfile,
        CoachAnalyticsService $analyticsService
    ): JsonResponse {
        $coach = $request->user()->coachProfile()->firstOrFail();

        if ($denied = $this->ensureOwnsClient($coach, $clientProfile)) {
            return $denied;
        }

        $validated = $request->validate([
            'days' => ['nullable', 'integer', 'min:1', 'max:90'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $result = $analyticsService->getClientTimeSeries(
            client: $clientProfile,
            days: (int) ($validated['days'] ?? 14),
            endDate: $validated['end_date'] ?? null,
        );

        return response()->json($result);
    }

    public function setClientTarget(Request $request, ClientProfile $clientProfile): JsonResponse
    {
        $coach = $request->user()->coachProfile()->firstOrFail();

        if ($denied = $this->ensureOwnsClient($coach, $clientProfile)) {
            return $denied;
        }

        $clientProfile->loadMissing('user');
        if (! $clientProfile->user?->is_active) {
            return response()->json([
                'message' => 'Tidak dapat menetapkan target nutrisi baru karena akun atlet sedang berstatus non-aktif.',
                'code' => 'CLIENT_ACCOUNT_INACTIVE',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validated = $request->validate([
            'daily_calories' => ['required', 'integer', 'min:500', 'max:10000'],
            'protein_g' => ['required', 'numeric', 'min:0', 'max:1000'],
            'carbs_g' => ['required', 'numeric', 'min:0', 'max:1500'],
            'fat_g' => ['required', 'numeric', 'min:0', 'max:500'],
            'goal' => ['sometimes', Rule::in(['cutting', 'maintenance', 'bulking'])],
        ]);

        if (isset($validated['goal'])) {
            $clientProfile->update(['goal' => $validated['goal']]);
        }

        $target = NutritionTarget::assignNewTarget($clientProfile, $validated, $coach->id);

        return response()->json([
            'message' => 'Target nutrisi atlet berhasil disimpan dan disinkronkan.',
            'goal' => $clientProfile->goal,
            'target' => $target,
        ], Response::HTTP_CREATED);
    }

    public function releaseClient(Request $request, ClientProfile $clientProfile): JsonResponse
    {
        $coach = $request->user()->coachProfile()->firstOrFail();

        if ($denied = $this->ensureOwnsClient($coach, $clientProfile)) {
            return $denied;
        }

        $clientProfile->update([
            'coach_id' => null,
            'coach_linked_at' => null,
        ]);

        return response()->json([
            'message' => 'Hubungan binaan dengan atlet berhasil diakhiri. Akun dan riwayat nutrisi atlet tetap tersimpan.',
        ]);
    }

    private function ensureOwnsClient(CoachProfile $coach, ClientProfile $clientProfile): ?JsonResponse
    {
        if ((int) $clientProfile->coach_id !== (int) $coach->id) {
            return response()->json([
                'message' => 'Akses ditolak. Atlet ini tidak berada dalam binaan aktif Anda.',
                'code' => 'CLIENT_NOT_COACHED',
            ], Response::HTTP_FORBIDDEN);
        }

        return null;
    }
}
