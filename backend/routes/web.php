<?php

use App\Http\Controllers\Web\ClientAppController;
use App\Http\Controllers\Web\CoachAuthController;
use App\Http\Controllers\Web\CoachDashboardController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $user = Auth::user();
    if ($user && $user->is_active) {
        return $user->isCoach()
            ? redirect()->route('coach.clients.index')
            : redirect()->route('client.dashboard');
    }

    return redirect()->route('login');
})->name('home');

// Autentikasi Web Terpadu (Pelatih & Atlet/Klien — UC-01)
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [CoachAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [CoachAuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
    Route::get('/register', [CoachAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [CoachAuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
});

Route::post('/logout', [CoachAuthController::class, 'logout'])->middleware('auth')->name('logout');

// Aplikasi Web Mobile Klien / Atlet (Terproteksi Session Auth + Status Akun Aktif + RBAC role:client)
Route::middleware(['auth', 'active', 'role:client'])
    ->prefix('app')
    ->name('client.')
    ->group(function (): void {
        Route::get('/', [ClientAppController::class, 'dashboard'])->name('dashboard');
        Route::get('/search', [ClientAppController::class, 'search'])->name('search');
        Route::get('/settings', [ClientAppController::class, 'settings'])->name('settings');
    });

// Dasbor Web Pelatih (Terproteksi Session Auth + Status Akun Aktif + RBAC role:coach)
Route::middleware(['auth', 'active', 'role:coach'])
    ->prefix('coach')
    ->name('coach.')
    ->group(function (): void {
        // Layar 1: Ringkasan & Daftar Atlet
        Route::get('/clients', [CoachDashboardController::class, 'clientsIndex'])->name('clients.index');

        // Layar 2: Analitik Time-Series Atlet
        Route::get('/analytics', [CoachDashboardController::class, 'analyticsRedirect'])->name('analytics.index');
        Route::get('/clients/{clientProfile}/analytics', [CoachDashboardController::class, 'clientAnalytics'])->name('clients.analytics');
        Route::post('/clients/{clientProfile}/note', [CoachDashboardController::class, 'updateCoachNote'])->name('clients.note.update');
        Route::delete('/clients/{clientProfile}', [CoachDashboardController::class, 'releaseClient'])->name('clients.release');

        // Layar 3: Atur Target & Profil Pelatih
        Route::get('/settings', [CoachDashboardController::class, 'settingsEdit'])->name('settings.edit');
        Route::post('/targets', [CoachDashboardController::class, 'storeTarget'])->name('targets.store');
        Route::put('/profile', [CoachDashboardController::class, 'updateProfile'])->name('profile.update');
    });
