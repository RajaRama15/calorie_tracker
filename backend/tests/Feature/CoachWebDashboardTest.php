<?php

namespace Tests\Feature;

use App\Models\FoodItem;
use App\Models\MealLog;
use App\Models\NutritionTarget;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoachWebDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_accessing_coach_dashboard(): void
    {
        $response = $this->get('/coach/clients');

        $response->assertRedirect(route('login'));
    }

    public function test_coach_can_register_on_web_and_access_empty_analytics_onboarding(): void
    {
        $response = $this->post('/register', [
            'name' => 'Coach Baru',
            'email' => 'baru.coach@nutricoach.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'certification' => 'CSCS',
            'gym_name' => 'Garuda Gym',
        ]);

        $response->assertRedirect(route('coach.clients.index'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'baru.coach@nutricoach.id',
            'role' => User::ROLE_COACH,
        ]);
        $this->assertDatabaseHas('coach_profiles', [
            'certification' => 'CSCS',
            'gym_name' => 'Garuda Gym',
        ]);

        $analyticsResponse = $this->get('/coach/analytics');

        $analyticsResponse->assertOk()
            ->assertSee('Belum Ada Data Analitik Atlet');
    }

    public function test_client_account_is_rejected_on_coach_web_login_and_dashboard_routes(): void
    {
        $client = User::factory()->client()->create([
            'email' => 'atlet@nutricoach.id',
            'password' => 'password123',
        ]);
        $client->clientProfile()->create(['goal' => 'cutting']);

        $loginResponse = $this->from(route('login'))->post('/login', [
            'email' => 'atlet@nutricoach.id',
            'password' => 'password123',
        ]);

        $loginResponse->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $dashboardResponse = $this->actingAs($client)->get('/coach/clients');

        $dashboardResponse->assertForbidden();
    }

    public function test_inactive_coach_session_is_logged_out_when_accessing_dashboard(): void
    {
        $inactiveCoach = User::factory()->coach()->inactive()->create();
        $inactiveCoach->coachProfile()->create(['referral_code' => 'COACHOFF-77']);

        $response = $this->actingAs($inactiveCoach)->get('/coach/clients');

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_coach_can_view_and_filter_athletes_overview_screen(): void
    {
        $coach = User::factory()->coach()->create(['name' => 'Andi Pratama']);
        $coachProfile = $coach->coachProfile()->create(['referral_code' => 'COACHANDI-99']);

        $budi = User::factory()->client()->create(['name' => 'Budi Santoso']);
        $budiProfile = $budi->clientProfile()->create([
            'coach_id' => $coachProfile->id,
            'coach_linked_at' => now(),
            'goal' => 'cutting',
        ]);
        NutritionTarget::assignNewTarget($budiProfile, [
            'daily_calories' => 2100,
            'protein_g' => 150,
            'carbs_g' => 210,
            'fat_g' => 70,
        ], $coachProfile->id);

        $siti = User::factory()->client()->create(['name' => 'Siti Belum Catat']);
        $siti->clientProfile()->create([
            'coach_id' => $coachProfile->id,
            'coach_linked_at' => now(),
            'goal' => 'maintenance',
        ]);

        $rice = FoodItem::create([
            'name' => 'Nasi Merah',
            'kcal_per_100g' => 111,
            'protein_per_100g' => 2.6,
            'carbs_per_100g' => 23,
            'fat_per_100g' => 0.9,
        ]);

        // Budi mencatat makanan dengan protein rendah (26g < 85% dari 150g)
        MealLog::create([
            'client_id' => $budiProfile->id,
            'food_item_id' => $rice->id,
            'consumed_at' => Carbon::today()->toDateString(),
            'meal_time' => MealLog::TIME_LUNCH,
            'serving_grams' => 1000,
        ]);

        $overview = $this->actingAs($coach)->get('/coach/clients');

        $overview->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Siti Belum Catat')
            ->assertSee('Kurang Protein');

        $lowProteinFiltered = $this->actingAs($coach)->get('/coach/clients?filter=low_protein');

        $lowProteinFiltered->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('Siti Belum Catat');

        $noLogFiltered = $this->actingAs($coach)->get('/coach/clients?filter=no_log');

        $noLogFiltered->assertOk()
            ->assertSee('Siti Belum Catat')
            ->assertDontSee('Budi Santoso');
    }

    public function test_coach_can_view_time_series_analytics_and_persist_coach_note(): void
    {
        $coach = User::factory()->coach()->create(['name' => 'Andi Pratama']);
        $coachProfile = $coach->coachProfile()->create(['referral_code' => 'COACHANDI-99']);

        $budi = User::factory()->client()->create(['name' => 'Budi Santoso']);
        $budiProfile = $budi->clientProfile()->create([
            'coach_id' => $coachProfile->id,
            'coach_linked_at' => now(),
            'weight_kg' => 74.0,
            'height_cm' => 175.0,
            'goal' => 'cutting',
        ]);
        NutritionTarget::assignNewTarget($budiProfile, [
            'daily_calories' => 2100,
            'protein_g' => 150,
            'carbs_g' => 210,
            'fat_g' => 70,
        ], $coachProfile->id);

        $analyticsPage = $this->actingAs($coach)->get("/coach/clients/{$budiProfile->id}/analytics?days=14");

        $analyticsPage->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Asupan Kalori vs Garis Target (14 Hari)')
            ->assertSee('Distribusi Makronutrisi Harian');

        $noteResponse = $this->actingAs($coach)
            ->from("/coach/clients/{$budiProfile->id}/analytics")
            ->post("/coach/clients/{$budiProfile->id}/note", [
                'coach_note' => 'Tambahkan 1 scoop whey isolate setelah latihan sore.',
            ]);

        $noteResponse->assertRedirect("/coach/clients/{$budiProfile->id}/analytics")
            ->assertSessionHas('success');

        $budiProfile->refresh();
        $this->assertSame('Tambahkan 1 scoop whey isolate setelah latihan sore.', $budiProfile->coach_note);
        $this->assertNotNull($budiProfile->coach_note_updated_at);
    }

    public function test_coach_cannot_access_or_modify_uncoached_client_on_web_routes(): void
    {
        $coachA = User::factory()->coach()->create();
        $coachA->coachProfile()->create(['referral_code' => 'COACHA-01']);

        $coachB = User::factory()->coach()->create();
        $coachProfileB = $coachB->coachProfile()->create(['referral_code' => 'COACHB-02']);

        $otherClient = User::factory()->client()->create();
        $otherClientProfile = $otherClient->clientProfile()->create([
            'coach_id' => $coachProfileB->id,
            'coach_linked_at' => now(),
        ]);

        $this->actingAs($coachA)
            ->get("/coach/clients/{$otherClientProfile->id}/analytics")
            ->assertForbidden();

        $this->actingAs($coachA)
            ->post('/coach/targets', [
                'client_profile_id' => $otherClientProfile->id,
                'goal' => 'cutting',
                'daily_calories' => 1800,
                'protein_g' => 140,
                'carbs_g' => 180,
                'fat_g' => 50,
            ])
            ->assertForbidden();
    }

    public function test_coach_can_sync_target_update_profile_and_release_client_from_settings_screen(): void
    {
        $coach = User::factory()->coach()->create(['name' => 'Andi Pratama']);
        $coachProfile = $coach->coachProfile()->create([
            'referral_code' => 'COACHANDI-99',
            'certification' => 'CSCS',
        ]);

        $budi = User::factory()->client()->create(['name' => 'Budi Santoso']);
        $budiProfile = $budi->clientProfile()->create([
            'coach_id' => $coachProfile->id,
            'coach_linked_at' => now(),
            'goal' => 'maintenance',
        ]);

        $oldTarget = NutritionTarget::assignNewTarget($budiProfile, [
            'daily_calories' => 2300,
            'protein_g' => 140,
            'carbs_g' => 250,
            'fat_g' => 75,
        ], $coachProfile->id);

        $this->actingAs($coach)->get('/coach/settings')
            ->assertOk()
            ->assertSee('COACHANDI-99')
            ->assertSee('Budi Santoso');

        // 1. Simpan & sinkronkan target baru
        $targetResponse = $this->actingAs($coach)->post('/coach/targets', [
            'client_profile_id' => $budiProfile->id,
            'goal' => 'cutting',
            'daily_calories' => 2050,
            'protein_g' => 155,
            'carbs_g' => 200,
            'fat_g' => 65,
        ]);

        $targetResponse->assertRedirect(route('coach.settings.edit', ['client_id' => $budiProfile->id]));
        $this->assertDatabaseHas('nutrition_targets', [
            'id' => $oldTarget->id,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('nutrition_targets', [
            'client_id' => $budiProfile->id,
            'daily_calories' => 2050,
            'protein_g' => 155,
            'is_active' => true,
        ]);
        $this->assertSame('cutting', $budiProfile->fresh()->goal);

        // 2. Perbarui profil pelatih
        $profileResponse = $this->actingAs($coach)->put('/coach/profile', [
            'name' => 'Coach Andi Pratama',
            'certification' => 'CSCS • ISSN',
            'gym_name' => 'Pro Gym Menteng',
        ]);

        $profileResponse->assertRedirect(route('coach.settings.edit'));
        $this->assertSame('Coach Andi Pratama', $coach->fresh()->name);
        $this->assertSame('Pro Gym Menteng', $coachProfile->fresh()->gym_name);

        // 3. Akhiri hubungan binaan atlet
        $releaseResponse = $this->actingAs($coach)->delete("/coach/clients/{$budiProfile->id}");

        $releaseResponse->assertRedirect(route('coach.clients.index'));
        $this->assertNull($budiProfile->fresh()->coach_id);
    }
}
