<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CoachProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in([User::ROLE_COACH, User::ROLE_CLIENT])],
            // Coach optional fields
            'certification' => ['nullable', 'string', 'max:255'],
            'gym_name' => ['nullable', 'string', 'max:255'],
            // Client optional fields
            'referral_code' => ['nullable', 'string', 'max:32'],
            'weight_kg' => ['nullable', 'numeric', 'min:20', 'max:500'],
            'height_cm' => ['nullable', 'numeric', 'min:50', 'max:300'],
            'goal' => ['nullable', Rule::in(['cutting', 'maintenance', 'bulking'])],
        ]);

        $linkedCoach = null;
        if ($validated['role'] === User::ROLE_CLIENT && ! empty($validated['referral_code'])) {
            $code = Str::upper(trim($validated['referral_code']));
            $linkedCoach = CoachProfile::with('user')
                ->where('referral_code', $code)
                ->first();

            if (! $linkedCoach || ! $linkedCoach->user?->is_active) {
                throw ValidationException::withMessages([
                    'referral_code' => ['Kode referral tidak ditemukan atau akun pelatih sedang tidak aktif.'],
                ]);
            }
        }

        [$user, $token] = DB::transaction(function () use ($validated, $linkedCoach): array {
            $user = User::create([
                'name' => $validated['name'],
                'email' => Str::lower(trim($validated['email'])),
                'password' => $validated['password'],
                'role' => $validated['role'],
                'is_active' => true,
            ]);

            if ($user->isCoach()) {
                $user->setRelation('coachProfile', $user->coachProfile()->create([
                    'certification' => $validated['certification'] ?? null,
                    'gym_name' => $validated['gym_name'] ?? null,
                    'referral_code' => CoachProfile::generateUniqueReferralCode($user->name),
                ]));
            } else {
                $user->setRelation('clientProfile', $user->clientProfile()->create([
                    'coach_id' => $linkedCoach?->id,
                    'coach_linked_at' => $linkedCoach ? now() : null,
                    'weight_kg' => $validated['weight_kg'] ?? null,
                    'height_cm' => $validated['height_cm'] ?? null,
                    'goal' => $validated['goal'] ?? 'maintenance',
                ]));
            }

            $token = $user->createToken('nutricoach_api')->plainTextToken;

            return [$user, $token];
        });

        return response()->json([
            'message' => 'Registrasi akun berhasil.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->formatUserPayload($user),
        ], Response::HTTP_CREATED);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email', Str::lower(trim($validated['email'])))->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Email atau kata sandi tidak sesuai.',
                'code' => 'INVALID_CREDENTIALS',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'Akun Anda berstatus non-aktif.',
                'code' => 'ACCOUNT_INACTIVE',
            ], Response::HTTP_FORBIDDEN);
        }

        $tokenName = $validated['device_name'] ?? 'nutricoach_api';
        $token = $user->createToken($tokenName)->plainTextToken;

        return response()->json([
            'message' => 'Berhasil masuk.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->formatUserPayload($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->formatUserPayload($request->user()),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Berhasil keluar dari sesi.',
        ]);
    }

    public function deactivate(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->deactivate();

        return response()->json([
            'message' => 'Akun Anda berhasil dinonaktifkan dan seluruh sesi aktif telah dicabut.',
        ]);
    }

    private function formatUserPayload(User $user): array
    {
        if ($user->isCoach()) {
            $user->loadMissing('coachProfile');

            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'is_active' => $user->is_active,
                'coach_profile' => $user->coachProfile ? [
                    'id' => $user->coachProfile->id,
                    'certification' => $user->coachProfile->certification,
                    'gym_name' => $user->coachProfile->gym_name,
                    'referral_code' => $user->coachProfile->referral_code,
                ] : null,
            ];
        }

        $user->loadMissing(['clientProfile.coach.user', 'clientProfile.activeTarget']);
        $profile = $user->clientProfile;
        $coach = $profile?->coach;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'is_active' => $user->is_active,
            'client_profile' => $profile ? [
                'id' => $profile->id,
                'weight_kg' => $profile->weight_kg,
                'height_cm' => $profile->height_cm,
                'goal' => $profile->goal,
                'coach_id' => $profile->coach_id,
                'coach_linked_at' => $profile->coach_linked_at?->toIso8601String(),
                'has_active_coach' => $profile->hasActiveCoach(),
                'coach_is_active' => $coach ? (bool) $coach->user?->is_active : null,
                'target_locked' => $profile->isTargetLocked(),
                'coach' => $coach ? [
                    'id' => $coach->id,
                    'name' => $coach->user?->name,
                    'certification' => $coach->certification,
                    'gym_name' => $coach->gym_name,
                    'referral_code' => $coach->referral_code,
                    'is_active' => (bool) $coach->user?->is_active,
                ] : null,
                'active_target' => $profile->activeTarget ? [
                    'id' => $profile->activeTarget->id,
                    'daily_calories' => $profile->activeTarget->daily_calories,
                    'protein_g' => $profile->activeTarget->protein_g,
                    'carbs_g' => $profile->activeTarget->carbs_g,
                    'fat_g' => $profile->activeTarget->fat_g,
                ] : null,
            ] : null,
        ];
    }
}
