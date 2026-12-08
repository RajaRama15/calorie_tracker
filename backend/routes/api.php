<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\CoachController;
use App\Http\Controllers\Api\FoodController;
use App\Http\Controllers\Api\MealLogController;
use Illuminate\Support\Facades\Route;

// Proses 1.0: Autentikasi Publik
Route::prefix('auth')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register'])->name('api.auth.register');
    Route::post('/login', [AuthController::class, 'login'])->name('api.auth.login');
});

// Rute Terproteksi Sanctum + Status Akun Aktif
Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
    Route::prefix('auth')->group(function (): void {
        Route::get('/me', [AuthController::class, 'me'])->name('api.auth.me');
        Route::post('/logout', [AuthController::class, 'logout'])->name('api.auth.logout');
        Route::post('/deactivate', [AuthController::class, 'deactivate'])->name('api.auth.deactivate');
    });

    // Proses 2.0: Pencarian Makanan (Cache Lokal / API Nutrisi)
    Route::get('/foods/search', [FoodController::class, 'search'])->name('api.foods.search');

    // Proses 1.0 & 3.0: Rute Khusus Klien / Atlet (RBAC role:client)
    Route::middleware('role:client')->group(function (): void {
        Route::prefix('client')->group(function (): void {
            Route::post('/link-coach', [ClientController::class, 'linkCoach'])->name('api.client.link-coach');
            Route::delete('/coach', [ClientController::class, 'unlinkCoach'])->name('api.client.unlink-coach');
            Route::put('/profile', [ClientController::class, 'updateProfile'])->name('api.client.profile.update');
            Route::put('/target', [ClientController::class, 'updateOwnTarget'])->name('api.client.target.update');
            Route::get('/summary', [ClientController::class, 'dailySummary'])->name('api.client.summary');
        });

        Route::get('/meal-logs', [MealLogController::class, 'index'])->name('api.meal-logs.index');
        Route::post('/meal-logs', [MealLogController::class, 'store'])->name('api.meal-logs.store');
        Route::put('/meal-logs/{mealLog}', [MealLogController::class, 'update'])->name('api.meal-logs.update');
        Route::delete('/meal-logs/{mealLog}', [MealLogController::class, 'destroy'])->name('api.meal-logs.destroy');
    });

    // Proses 4.0: Rute Khusus Pelatih / Coach (RBAC role:coach)
    Route::middleware('role:coach')->prefix('coach')->group(function (): void {
        Route::get('/profile', [CoachController::class, 'showProfile'])->name('api.coach.profile.show');
        Route::put('/profile', [CoachController::class, 'updateProfile'])->name('api.coach.profile.update');
        Route::get('/clients', [CoachController::class, 'listClients'])->name('api.coach.clients.index');
        Route::get('/clients/{clientProfile}/analytics', [CoachController::class, 'clientAnalytics'])->name('api.coach.clients.analytics');
        Route::post('/clients/{clientProfile}/targets', [CoachController::class, 'setClientTarget'])->name('api.coach.clients.targets.store');
        Route::delete('/clients/{clientProfile}', [CoachController::class, 'releaseClient'])->name('api.coach.clients.release');
    });
});
