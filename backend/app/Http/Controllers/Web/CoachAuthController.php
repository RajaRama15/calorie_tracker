<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CoachProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CoachAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        $user = Auth::user();
        if ($user && $user->isCoach() && $user->is_active) {
            return redirect()->route('coach.clients.index');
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
                'email' => ['Akun pelatih ini sedang berstatus non-aktif.'],
            ]);
        }

        if (! $user->isCoach()) {
            throw ValidationException::withMessages([
                'email' => ['Dasbor Web ini khusus untuk akun Pelatih (Coach). Silakan masuk melalui aplikasi seluler NutriCoach untuk akun Atlet.'],
            ]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('coach.clients.index'));
    }

    public function showRegister(): View|RedirectResponse
    {
        $user = Auth::user();
        if ($user && $user->isCoach() && $user->is_active) {
            return redirect()->route('coach.clients.index');
        }

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'certification' => ['nullable', 'string', 'max:255'],
            'gym_name' => ['nullable', 'string', 'max:255'],
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $user = User::create([
                'name' => trim($validated['name']),
                'email' => Str::lower(trim($validated['email'])),
                'password' => $validated['password'],
                'role' => User::ROLE_COACH,
                'is_active' => true,
            ]);

            $user->coachProfile()->create([
                'certification' => $validated['certification'] ?? null,
                'gym_name' => $validated['gym_name'] ?? null,
                'referral_code' => CoachProfile::generateUniqueReferralCode($user->name),
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('coach.clients.index')
            ->with('success', 'Selamat datang di NutriCoach! Akun pelatih dan kode referral unik Anda telah aktif.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
