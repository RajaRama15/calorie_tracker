<?php

namespace Tests\Feature;

use App\Models\FoodItem;
use App\Models\MealLog;
use App\Models\NutritionTarget;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientMobileWebAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_accessing_client_mobile_app(): void
    {
        $this->get('/app')->assertRedirect(route('login'));
        $this->get('/app/search')->assertRedirect(route('login'));
        $this->get('/app/settings')->assertRedirect(route('login'));
    }

    public function test_client_can_register_with_coach_referral_code_and_land_on_mobile_dashboard(): void
    {
        $coach = User::factory()->coach()->create(['name' => 'Andi Pratama']);
        $coachProfile = $coach->coachProfile()->create(['referral_code' => 'COACHANDI-99']);

        $response = $this->post('/register', [
            'role' => 'client',
            'name' => 'Budi Santoso',
            'email' => 'budi@nutricoach.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'referral_code' => 'coachandi-99',
            'weight_kg' => 74.5,
            'height_cm' => 175,
            'goal' => 'cutting',
        ]);

        $response->assertRedirect(route('client.dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('client_profiles', [
            'coach_id' => $coachProfile->id,
            'goal' => 'cutting',
        ]);
    }

    public function test_coach_account_cannot_access_client_mobile_web_routes(): void
    {
        $coach = User::factory()->coach()->create();
        $coach->coachProfile()->create(['referral_code' => 'COACHA-11']);

        $this->actingAs($coach)->get('/app')->assertForbidden();
        $this->actingAs($coach)->get('/app/search')->assertForbidden();
        $this->actingAs($coach)->get('/app/settings')->assertForbidden();
    }

    public function test_client_mobile_dashboard_renders_calories_macros_coach_note_and_meals(): void
    {
        $coach = User::factory()->coach()->create(['name' => 'Coach Andi']);
        $coachProfile = $coach->coachProfile()->create(['referral_code' => 'COACHANDI-99']);

        $client = User::factory()->client()->create(['name' => 'Budi Santoso']);
        $clientProfile = $client->clientProfile()->create([
            'coach_id' => $coachProfile->id,
            'coach_linked_at' => now(),
            'goal' => 'cutting',
            'coach_note' => 'Jaga protein makan malam minimal 30 gram!',
            'coach_note_updated_at' => now(),
        ]);

        NutritionTarget::assignNewTarget($clientProfile, [
            'daily_calories' => 2100,
            'protein_g' => 150,
            'carbs_g' => 210,
            'fat_g' => 70,
        ], $coachProfile->id);

        $chicken = FoodItem::create([
            'name' => 'Dada Ayam Panggang',
            'kcal_per_100g' => 165,
            'protein_per_100g' => 31,
            'carbs_per_100g' => 0,
            'fat_per_100g' => 3.6,
        ]);

        MealLog::create([
            'client_id' => $clientProfile->id,
            'food_item_id' => $chicken->id,
            'consumed_at' => Carbon::today()->toDateString(),
            'meal_time' => MealLog::TIME_LUNCH,
            'serving_grams' => 200,
        ]);

        $response = $this->actingAs($client)->get('/app');

        $response->assertOk()
            ->assertSee('Halo, Budi!')
            ->assertSee('Pelatih: Coach Andi [Aktif]')
            ->assertSee('Jaga protein makan malam minimal 30 gram!')
            ->assertSee('Dada Ayam Panggang')
            ->assertSee('330');
    }

    public function test_client_search_and_settings_issue_sanctum_token_usable_against_rest_api_and_revoked_on_logout(): void
    {
        $client = User::factory()->client()->create(['name' => 'Dewi Lestari']);
        $clientProfile = $client->clientProfile()->create([
            'coach_id' => null,
            'goal' => 'cutting',
        ]);

        NutritionTarget::assignNewTarget($clientProfile, [
            'daily_calories' => 1800,
            'protein_g' => 130,
            'carbs_g' => 180,
            'fat_g' => 55,
        ], null);

        $oats = FoodItem::create([
            'name' => 'Oatmeal Utuh',
            'kcal_per_100g' => 389,
            'protein_per_100g' => 16.9,
            'carbs_per_100g' => 66.3,
            'fat_per_100g' => 6.9,
        ]);

        $searchPage = $this->actingAs($client)->get('/app/search');
        $searchPage->assertOk()
            ->assertSee('Oatmeal Utuh')
            ->assertSee('Atur Porsi');

        $apiToken = session('nutricoach_api_token');
        $this->assertNotEmpty($apiToken);

        // Gunakan token sesi dari UI mobile web untuk mencatat makanan ke REST API
        $apiResponse = $this->withHeader('Authorization', 'Bearer '.$apiToken)
            ->postJson('/api/meal-logs', [
                'food_item_id' => $oats->id,
                'serving_grams' => 100,
                'meal_time' => 'breakfast',
                'consumed_at' => Carbon::today()->toDateString(),
            ]);

        $apiResponse->assertCreated()
            ->assertJsonPath('meal_log.logged_kcal', 389);

        // Halaman pengaturan atlet mandiri menampilkan opsi Atur Mandiri (target tidak dikunci)
        $settingsPage = $this->actingAs($client)->get('/app/settings');
        $settingsPage->assertOk()
            ->assertSee('Mode Atlet Mandiri')
            ->assertSee('Atur Mandiri');

        // Logout mencabut token Sanctum sesi web mobile
        $this->actingAs($client)->post('/logout')->assertRedirect(route('login'));
        $this->assertSame(0, $client->tokens()->count());
    }
}
