<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CoachProfile;
use App\Models\NutritionTarget;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CoachAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        $user = Auth::user();
        if ($user && $user->is_active) {
            return $this->redirectByRole($user);
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $user = User::where('email', Str::lower(trim($validated['email'])))->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau kata sandi yang Anda masukkan tidak sesuai.'],
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => ['Akun ini sedang berstatus non-aktif.'],
            ]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $defaultTarget = $user->isCoach()
            ? route('coach.clients.index')
            : route('client.dashboard');

        return redirect()->intended($defaultTarget);
    }

    public function showRegister(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        if ($user && $user->is_active) {
            return $this->redirectByRole($user);
        }

        $initialRole = $request->query('role') === User::ROLE_COACH
            ? User::ROLE_COACH
            : ($request->query('role') === User::ROLE_CLIENT ? User::ROLE_CLIENT : User::ROLE_CLIENT);

        return view('auth.register', [
            'initialRole' => $initialRole,
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::in([User::ROLE_CLIENT, User::ROLE_COACH])],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            // Coach fields
            'certification' => ['nullable', 'string', 'max:255'],
            'gym_name' => ['nullable', 'string', 'max:255'],
            // Client fields
            'referral_code' => ['nullable', 'string', 'max:32'],
            'goal' => ['nullable', Rule::in(['cutting', 'maintenance', 'bulking'])],
            'weight_kg' => ['nullable', 'numeric', 'min:20', 'max:500'],
            'height_cm' => ['nullable', 'numeric', 'min:50', 'max:300'],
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

        $user = DB::transaction(function () use ($validated, $linkedCoach): User {
            $user = User::create([
                'name' => trim($validated['name']),
                'email' => Str::lower(trim($validated['email'])),
                'password' => $validated['password'],
                'role' => $validated['role'],
                'is_active' => true,
            ]);

            if ($user->isCoach()) {
                $user->coachProfile()->create([
                    'certification' => ! empty($validated['certification']) ? trim($validated['certification']) : null,
                    'gym_name' => ! empty($validated['gym_name']) ? trim($validated['gym_name']) : null,
                    'referral_code' => CoachProfile::generateUniqueReferralCode($user->name),
                ]);
            } else {
                $goal = $validated['goal'] ?? 'maintenance';
                $clientProfile = $user->clientProfile()->create([
                    'coach_id' => $linkedCoach?->id,
                    'coach_linked_at' => $linkedCoach ? now() : null,
                    'weight_kg' => $validated['weight_kg'] ?? null,
                    'height_cm' => $validated['height_cm'] ?? null,
                    'goal' => $goal,
                ]);

                // Berikan target awal default agar beranda klien langsung memiliki acuan kalori harian
                $defaultCalories = match ($goal) {
                    'cutting' => 1900,
                    'bulking' => 2600,
                    default => 2100,
                };
                NutritionTarget::assignNewTarget($clientProfile, [
                    'daily_calories' => $defaultCalories,
                    'protein_g' => 140,
                    'carbs_g' => 210,
                    'fat_g' => 65,
                ], $linkedCoach?->id);
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        if ($user->isCoach()) {
            return redirect()->route('coach.clients.index')
                ->with('success', 'Selamat datang di NutriCoach! Akun pelatih dan kode referral unik Anda telah aktif.');
        }

        return redirect()->route('client.dashboard')
            ->with('success', 'Selamat datang di NutriCoach! Akun atlet Anda siap digunakan.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $tokenId = $request->session()->get('nutricoach_api_token_id');
        if ($tokenId && $request->user()) {
            $request->user()->tokens()->whereKey($tokenId)->delete();
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function redirectByRole(User $user): RedirectResponse
    {
        return $user->isCoach()
            ? redirect()->route('coach.clients.index')
            : redirect()->route('client.dashboard');
    }
}
