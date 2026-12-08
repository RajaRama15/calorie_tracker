<?php

namespace Tests\Feature;

use App\Models\FoodItem;
use App\Models\MealLog;
use App\Models\NutritionTarget;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NutriCoachApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_coach_and_client_registration_with_referral_linking(): void
    {
        // 1. Registrasi Pelatih
        $coachResponse = $this->postJson('/api/auth/register', [
            'name' => 'Andi Pratama',
            'email' => 'andi@nutricoach.id',
            'password' => 'password123',
            'role' => 'coach',
            'certification' => 'CSCS',
            'gym_name' => 'Pro Gym',
        ]);

        $coachResponse->assertCreated()
            ->assertJsonStructure([
                'token',
                'user' => ['id', 'role', 'coach_profile' => ['id', 'referral_code']],
            ]);

        $referralCode = $coachResponse->json('user.coach_profile.referral_code');
        $coachProfileId = $coachResponse->json('user.coach_profile.id');
        $this->assertNotEmpty($referralCode);

        // 2. Registrasi Klien dengan kode referral pelatih
        $clientResponse = $this->postJson('/api/auth/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@nutricoach.id',
            'password' => 'password123',
            'role' => 'client',
            'referral_code' => strtolower($referralCode),
            'weight_kg' => 75.5,
            'height_cm' => 175,
            'goal' => 'cutting',
        ]);

        $clientResponse->assertCreated()
            ->assertJsonPath('user.role', 'client')
            ->assertJsonPath('user.client_profile.coach_id', $coachProfileId)
            ->assertJsonPath('user.client_profile.has_active_coach', true)
            ->assertJsonPath('user.client_profile.target_locked', true);
    }

    public function test_rbac_blocks_cross_role_endpoints(): void
    {
        $coach = User::factory()->coach()->create();
        $coach->coachProfile()->create(['referral_code' => 'COACHA-11']);

        $client = User::factory()->client()->create();
        $client->clientProfile()->create(['goal' => 'maintenance']);

        // Klien mencoba akses endpoint Pelatih -> 403
        Sanctum::actingAs($client);
        $this->getJson('/api/coach/clients')->assertForbidden()
            ->assertJsonPath('code', 'FORBIDDEN_ROLE');

        // Pelatih mencoba akses endpoint Klien -> 403
        Sanctum::actingAs($coach);
        $this->getJson('/api/client/summary')->assertForbidden()
            ->assertJsonPath('code', 'FORBIDDEN_ROLE');
    }

    public function test_meal_log_proportional_calculation_and_daily_summary(): void
    {
        $coach = User::factory()->coach()->create();
        $coachProfile = $coach->coachProfile()->create(['referral_code' => 'COACHA-22']);

        $client = User::factory()->client()->create();
        $clientProfile = $client->clientProfile()->create([
            'coach_id' => $coachProfile->id,
            'coach_linked_at' => now(),
            'goal' => 'cutting',
        ]);

        NutritionTarget::assignNewTarget($clientProfile, [
            'daily_calories' => 2100,
            'protein_g' => 150,
            'carbs_g' => 210,
            'fat_g' => 70,
        ], $coachProfile->id);

        $chicken = FoodItem::create([
            'external_api_id' => 'food_chicken_100',
            'name' => 'Dada Ayam Panggang',
            'kcal_per_100g' => 165.0,
            'protein_per_100g' => 31.0,
            'carbs_per_100g' => 0.0,
            'fat_per_100g' => 3.6,
        ]);

        Sanctum::actingAs($client);

        // Pencarian Makanan
        $this->getJson('/api/foods/search?q=Ayam')
            ->assertOk()
            ->assertJsonPath('count', 1);

        $today = Carbon::today()->toDateString();

        // Catat 150g Dada Ayam -> Rumus Bab 3.3: (150/100) * N_100
        // Kkal: 247.5 | Protein: 46.5 | Karbo: 0 | Lemak: 5.4
        $logResponse = $this->postJson('/api/meal-logs', [
            'food_item_id' => $chicken->id,
            'serving_grams' => 150,
            'meal_time' => 'lunch',
            'consumed_at' => $today,
        ]);

        $logResponse->assertCreated()
            ->assertJsonPath('meal_log.logged_kcal', 247.5)
            ->assertJsonPath('meal_log.logged_protein_g', 46.5)
            ->assertJsonPath('meal_log.logged_carbs_g', 0)
            ->assertJsonPath('meal_log.logged_fat_g', 5.4)
            ->assertJsonPath('daily_summary.consumed.calories', 247.5)
            ->assertJsonPath('daily_summary.remaining.calories', 1852.5);
    }

    public function test_coach_sets_targets_and_views_time_series_analytics(): void
    {
        $coach = User::factory()->coach()->create();
        $coachProfile = $coach->coachProfile()->create(['referral_code' => 'COACHA-33']);

        $client = User::factory()->client()->create(['name' => 'Budi Santoso']);
        $clientProfile = $client->clientProfile()->create([
            'coach_id' => $coachProfile->id,
            'coach_linked_at' => now(),
            'goal' => 'maintenance',
        ]);

        Sanctum::actingAs($coach);

        // Set target pertama
        $this->postJson("/api/coach/clients/{$clientProfile->id}/targets", [
            'daily_calories' => 2400,
            'protein_g' => 160,
            'carbs_g' => 250,
            'fat_g' => 75,
        ])->assertCreated();

        // Set target kedua (cutting) -> target pertama otomatis non-aktif tapi tetap ada di histori
        $this->postJson("/api/coach/clients/{$clientProfile->id}/targets", [
            'daily_calories' => 2000,
            'protein_g' => 150,
            'carbs_g' => 200,
            'fat_g' => 65,
            'goal' => 'cutting',
        ])->assertCreated()
            ->assertJsonPath('goal', 'cutting')
            ->assertJsonPath('target.daily_calories', 2000);

        $this->assertEquals(2, $clientProfile->nutritionTargets()->count());
        $this->assertEquals(1, $clientProfile->nutritionTargets()->where('is_active', true)->count());

        $food = FoodItem::create([
            'name' => 'Menu Harian Komplet',
            'kcal_per_100g' => 200,
            'protein_per_100g' => 15,
            'carbs_per_100g' => 20,
            'fat_per_100g' => 6.5,
        ]);

        // 1000g => 2000 kkal, 150g protein (patuh / compliant)
        MealLog::create([
            'client_id' => $clientProfile->id,
            'food_item_id' => $food->id,
            'consumed_at' => Carbon::today()->toDateString(),
            'meal_time' => 'lunch',
            'serving_grams' => 1000,
        ]);

        $analytics = $this->getJson("/api/coach/clients/{$clientProfile->id}/analytics?days=7");
        $analytics->assertOk()
            ->assertJsonPath('summary.logged_days', 1)
            ->assertJsonPath('summary.compliant_days', 1)
            ->assertJsonCount(7, 'time_series');
    }

    public function test_client_switching_coaches_revokes_previous_coach_access_and_preserves_history(): void
    {
        $coachA = User::factory()->coach()->create(['name' => 'Coach A']);
        $coachProfileA = $coachA->coachProfile()->create(['referral_code' => 'COACHA-01']);

        $coachB = User::factory()->coach()->create(['name' => 'Coach B']);
        $coachProfileB = $coachB->coachProfile()->create(['referral_code' => 'COACHB-02']);

        $client = User::factory()->client()->create(['name' => 'Atlet Pindah']);
        $clientProfile = $client->clientProfile()->create([
            'coach_id' => $coachProfileA->id,
            'coach_linked_at' => now()->subDays(10),
        ]);

        $targetFromA = NutritionTarget::assignNewTarget($clientProfile, [
            'daily_calories' => 2200,
            'protein_g' => 150,
            'carbs_g' => 220,
            'fat_g' => 70,
        ], $coachProfileA->id);

        // Atlet pindah ke Coach B
        Sanctum::actingAs($client);
        $this->postJson('/api/client/link-coach', [
            'referral_code' => 'COACHB-02',
        ])->assertOk()
            ->assertJsonPath('previous_coach_id', $coachProfileA->id)
            ->assertJsonPath('coach.id', $coachProfileB->id);

        // Coach A mencoba mengakses analitik & menetapkan target -> ditolak 403
        Sanctum::actingAs($coachA);
        $this->getJson("/api/coach/clients/{$clientProfile->id}/analytics")
            ->assertForbidden()
            ->assertJsonPath('code', 'CLIENT_NOT_COACHED');
        $this->postJson("/api/coach/clients/{$clientProfile->id}/targets", [
            'daily_calories' => 1800,
            'protein_g' => 140,
            'carbs_g' => 180,
            'fat_g' => 50,
        ])->assertForbidden();

        // Coach B memiliki akses penuh & menetapkan target baru
        Sanctum::actingAs($coachB);
        $this->getJson("/api/coach/clients/{$clientProfile->id}/analytics")->assertOk();
        $this->postJson("/api/coach/clients/{$clientProfile->id}/targets", [
            'daily_calories' => 2500,
            'protein_g' => 170,
            'carbs_g' => 280,
            'fat_g' => 75,
        ])->assertCreated();

        // Histori target Coach A tetap tersimpan utuh sebagai riwayat (is_active = false)
        $this->assertDatabaseHas('nutrition_targets', [
            'id' => $targetFromA->id,
            'coach_id' => $coachProfileA->id,
            'is_active' => false,
        ]);
    }

    public function test_unlinking_or_releasing_client_unlocks_self_managed_nutrition_target(): void
    {
        $coach = User::factory()->coach()->create();
        $coachProfile = $coach->coachProfile()->create(['referral_code' => 'COACHA-99']);

        $client = User::factory()->client()->create();
        $clientProfile = $client->clientProfile()->create([
            'coach_id' => $coachProfile->id,
            'coach_linked_at' => now(),
        ]);

        // Saat masih punya pelatih aktif, klien tidak boleh ubah target sendiri -> 403
        Sanctum::actingAs($client);
        $this->putJson('/api/client/target', [
            'daily_calories' => 1900,
            'protein_g' => 140,
            'carbs_g' => 190,
            'fat_g' => 60,
        ])->assertForbidden()
            ->assertJsonPath('code', 'TARGET_LOCKED_BY_COACH');

        // Pelatih mengakhiri hubungan binaan dengan klien (release)
        Sanctum::actingAs($coach);
        $this->deleteJson("/api/coach/clients/{$clientProfile->id}")->assertOk();

        // Kini klien menjadi mandiri (target_locked = false) dan dapat mengatur target sendiri
        Sanctum::actingAs($client);
        $this->putJson('/api/client/target', [
            'daily_calories' => 1900,
            'protein_g' => 140,
            'carbs_g' => 190,
            'fat_g' => 60,
            'goal' => 'cutting',
        ])->assertOk()
            ->assertJsonPath('target.daily_calories', 1900)
            ->assertJsonPath('target.coach_id', null);

        // Jika klien menautkan pelatih lagi lalu melepas sendiri via DELETE /api/client/coach
        $this->postJson('/api/client/link-coach', ['referral_code' => 'COACHA-99'])->assertOk();
        $this->deleteJson('/api/client/coach')
            ->assertOk()
            ->assertJsonPath('target_locked', false);
    }

    public function test_inactive_coach_and_inactive_client_scenarios(): void
    {
        // 1. Pelatih yang kemudian menonaktifkan akunnya
        $coach = User::factory()->coach()->create([
            'email' => 'coach.off@nutricoach.id',
            'password' => 'password123',
        ]);
        $coachProfile = $coach->coachProfile()->create(['referral_code' => 'COACHOFF-01']);

        $linkedClient = User::factory()->client()->create();
        $linkedClientProfile = $linkedClient->clientProfile()->create([
            'coach_id' => $coachProfile->id,
            'coach_linked_at' => now(),
        ]);

        $coachToken = $coach->createToken('test')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$coachToken)
            ->postJson('/api/auth/deactivate')
            ->assertOk();

        // Pelatih non-aktif tidak dapat login
        $this->postJson('/api/auth/login', [
            'email' => 'coach.off@nutricoach.id',
            'password' => 'password123',
        ])->assertForbidden()
            ->assertJsonPath('code', 'ACCOUNT_INACTIVE');

        // Kode referral pelatih non-aktif ditolak untuk klien baru
        $otherClient = User::factory()->client()->create();
        $otherClient->clientProfile()->create();
        Sanctum::actingAs($otherClient);
        $this->postJson('/api/client/link-coach', [
            'referral_code' => 'COACHOFF-01',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['referral_code']);

        // Klien lama yang masih tertaut melihat coach_is_active = false & target_locked = false
        Sanctum::actingAs($linkedClient);
        $this->getJson('/api/client/summary')
            ->assertOk()
            ->assertJsonPath('coaching_status.coach_is_active', false)
            ->assertJsonPath('coaching_status.target_locked', false);

        $this->putJson('/api/client/target', [
            'daily_calories' => 2050,
            'protein_g' => 145,
            'carbs_g' => 210,
            'fat_g' => 65,
        ])->assertOk();

        // 2. Klien non-aktif pada daftar binaan pelatih aktif
        $activeCoach = User::factory()->coach()->create();
        $activeCoachProfile = $activeCoach->coachProfile()->create(['referral_code' => 'COACHON-02']);

        $inactiveClientUser = User::factory()->client()->inactive()->create(['name' => 'Atlet Nonaktif']);
        $inactiveClientProfile = $inactiveClientUser->clientProfile()->create([
            'coach_id' => $activeCoachProfile->id,
            'coach_linked_at' => now()->subDays(30),
        ]);

        Sanctum::actingAs($activeCoach);

        // Default list (status=active) mengecualikan atlet non-aktif
        $this->getJson('/api/coach/clients')
            ->assertOk()
            ->assertJsonPath('total', 0);

        // Filter status=inactive menampilkannya
        $this->getJson('/api/coach/clients?status=inactive')
            ->assertOk()
            ->assertJsonPath('total', 1);

        // Pelatih tidak bisa menetapkan target baru pada atlet non-aktif -> 422
        $this->postJson("/api/coach/clients/{$inactiveClientProfile->id}/targets", [
            'daily_calories' => 2000,
            'protein_g' => 150,
            'carbs_g' => 200,
            'fat_g' => 60,
        ])->assertUnprocessable()
            ->assertJsonPath('code', 'CLIENT_ACCOUNT_INACTIVE');
    }
}
