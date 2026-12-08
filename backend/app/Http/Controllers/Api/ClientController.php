<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CoachProfile;
use App\Models\NutritionTarget;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class ClientController extends Controller
{
    public function linkCoach(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'referral_code' => ['required', 'string', 'max:32'],
        ]);

        $code = Str::upper(trim($validated['referral_code']));
        $coach = CoachProfile::with('user')
            ->where('referral_code', $code)
            ->first();

        if (! $coach || ! $coach->user?->is_active) {
            throw ValidationException::withMessages([
                'referral_code' => ['Kode referral tidak ditemukan atau akun pelatih sedang tidak aktif.'],
            ]);
        }

        $clientProfile = $request->user()->clientProfile()->firstOrFail();
        $previousCoachId = $clientProfile->coach_id;

        $clientProfile->update([
            'coach_id' => $coach->id,
            'coach_linked_at' => now(),
        ]);

        $message = ($previousCoachId !== null && (int) $previousCoachId !== (int) $coach->id)
            ? 'Berhasil berpindah ke pelatih baru. Akses pelatih sebelumnya telah dicabut secara otomatis.'
            : 'Akun berhasil ditautkan ke pelatih.';

        return response()->json([
            'message' => $message,
            'previous_coach_id' => $previousCoachId,
            'coach' => [
                'id' => $coach->id,
                'name' => $coach->user->name,
                'certification' => $coach->certification,
                'gym_name' => $coach->gym_name,
                'referral_code' => $coach->referral_code,
            ],
            'coach_linked_at' => $clientProfile->coach_linked_at?->toIso8601String(),
            'target_locked' => true,
        ]);
    }

    public function unlinkCoach(Request $request): JsonResponse
    {
        $clientProfile = $request->user()->clientProfile()->firstOrFail();

        if ($clientProfile->coach_id === null) {
            return response()->json([
                'message' => 'Akun Anda saat ini tidak terhubung dengan pelatih mana pun.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $clientProfile->update([
            'coach_id' => null,
            'coach_linked_at' => null,
        ]);

        return response()->json([
            'message' => 'Tautan dengan pelatih berhasil dilepas. Anda kini berada dalam mode mandiri dan dapat menyesuaikan target nutrisi sendiri.',
            'target_locked' => false,
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'weight_kg' => ['nullable', 'numeric', 'min:20', 'max:500'],
            'height_cm' => ['nullable', 'numeric', 'min:50', 'max:300'],
            'goal' => ['sometimes', Rule::in(['cutting', 'maintenance', 'bulking'])],
        ]);

        $user = $request->user();
        if (array_key_exists('name', $validated)) {
            $user->update(['name' => $validated['name']]);
        }

        $clientProfile = $user->clientProfile()->firstOrFail();
        $profileUpdates = array_intersect_key($validated, array_flip(['weight_kg', 'height_cm', 'goal']));
        if (! empty($profileUpdates)) {
            $clientProfile->update($profileUpdates);
        }

        return response()->json([
            'message' => 'Profil atlet berhasil diperbarui.',
            'profile' => [
                'name' => $user->name,
                'weight_kg' => $clientProfile->weight_kg,
                'height_cm' => $clientProfile->height_cm,
                'goal' => $clientProfile->goal,
            ],
        ]);
    }

    public function updateOwnTarget(Request $request): JsonResponse
    {
        $clientProfile = $request->user()->clientProfile()->with('coach.user')->firstOrFail();

        if ($clientProfile->isTargetLocked()) {
            return response()->json([
                'message' => 'Target nutrisi Anda dikontrol langsung oleh pelatih aktif Anda dan tidak dapat diubah secara mandiri.',
                'code' => 'TARGET_LOCKED_BY_COACH',
            ], Response::HTTP_FORBIDDEN);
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

        $target = NutritionTarget::assignNewTarget($clientProfile, $validated, null);

        return response()->json([
            'message' => 'Target nutrisi mandiri berhasil disimpan.',
            'target' => $target,
        ]);
    }

    public function dailySummary(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $date = $validated['date'] ?? Carbon::today()->toDateString();
        $clientProfile = $request->user()->clientProfile()->firstOrFail();

        return response()->json($clientProfile->getDailySummary($date));
    }
}
