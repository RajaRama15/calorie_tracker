<?php

namespace Tests\Feature;

use App\Models\FoodItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NutritionExternalApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_application_timezone_defaults_to_asia_jakarta(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('Asia/Jakarta', date_default_timezone_get());
    }

    public function test_edamam_search_caches_foods_locally_and_serves_repeat_queries_from_cache(): void
    {
        Http::preventStrayRequests();

        config([
            'services.nutrition.provider' => 'edamam',
            'services.nutrition.min_local_results' => 3,
            'services.nutrition.edamam.base_url' => 'https://api.edamam.com',
            'services.nutrition.edamam.app_id' => 'test-edamam-id',
            'services.nutrition.edamam.app_key' => 'test-edamam-key',
        ]);

        Http::fake([
            'https://api.edamam.com/api/food-database/v2/parser*' => Http::response([
                'parsed' => [
                    [
                        'food' => [
                            'foodId' => 'food_quinoa_cooked_01',
                            'label' => 'Quinoa Rebus',
                            'nutrients' => [
                                'ENERC_KCAL' => 120.0,
                                'PROCNT' => 4.4,
                                'CHOCDF' => 21.3,
                                'FAT' => 1.9,
                            ],
                        ],
                    ],
                ],
                'hints' => [
                    [
                        'food' => [
                            'foodId' => 'food_quinoa_raw_02',
                            'label' => 'Quinoa Mentah Organik',
                            'brand' => 'NutriGrain',
                            'nutrients' => [
                                'ENERC_KCAL' => 368.0,
                                'PROCNT' => 14.1,
                                'CHOCDF' => 64.2,
                                'FAT' => 6.1,
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $client = User::factory()->client()->create();
        $client->clientProfile()->create(['goal' => 'cutting']);
        Sanctum::actingAs($client);

        // Pencarian pertama memanggil Edamam API dan menyimpan ke tabel food_items
        $firstResponse = $this->getJson('/api/foods/search?q=Quinoa');

        $firstResponse->assertOk()
            ->assertJsonPath('source', 'edamam_api')
            ->assertJsonPath('provider', 'edamam')
            ->assertJsonPath('cached_new_items', 2)
            ->assertJsonPath('count', 2)
            ->assertJsonPath('foods.0.provider_label', 'Edamam API');

        $this->assertDatabaseHas('food_items', [
            'external_api_id' => 'edamam:food_quinoa_cooked_01',
            'name' => 'Quinoa Rebus',
            'kcal_per_100g' => 120.0,
            'protein_per_100g' => 4.4,
        ]);

        // Pencarian kedua dengan kata kunci sama dilayani langsung dari cache lokal tanpa HTTP call tambahan
        $secondResponse = $this->getJson('/api/foods/search?q=Quinoa');

        $secondResponse->assertOk()
            ->assertJsonPath('source', 'local_cache')
            ->assertJsonPath('count', 2);

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/api/food-database/v2/parser')
            && $request['ingr'] === 'Quinoa');

        // Item hasil cache eksternal langsung bisa dicatat ke meal_logs klien
        $cachedFoodId = $firstResponse->json('foods.0.id');
        $this->postJson('/api/meal-logs', [
            'food_item_id' => $cachedFoodId,
            'serving_grams' => 150,
            'meal_time' => 'lunch',
        ])->assertCreated();
    }

    public function test_fatsecret_search_authenticates_oauth_and_normalizes_macros_to_per_100g(): void
    {
        Http::preventStrayRequests();

        config([
            'services.nutrition.provider' => 'fatsecret',
            'services.nutrition.min_local_results' => 3,
            'services.nutrition.fatsecret.token_url' => 'https://oauth.fatsecret.com/connect/token',
            'services.nutrition.fatsecret.api_url' => 'https://platform.fatsecret.com/rest/server.api',
            'services.nutrition.fatsecret.client_id' => 'fs-client-id',
            'services.nutrition.fatsecret.client_secret' => 'fs-client-secret',
        ]);

        Http::fake([
            'https://oauth.fatsecret.com/connect/token' => Http::response([
                'access_token' => 'fatsecret-oauth-bearer-xyz',
                'token_type' => 'Bearer',
                'expires_in' => 86400,
            ], 200),
            'https://platform.fatsecret.com/rest/server.api*' => Http::response([
                'foods' => [
                    'food' => [
                        [
                            'food_id' => '99101',
                            'food_name' => 'Greek Yogurt Plain',
                            'food_description' => 'Per 100g - Calories: 59kcal | Fat: 0.40g | Carbs: 3.60g | Protein: 10.00g',
                        ],
                        [
                            'food_id' => '99102',
                            'food_name' => 'Greek Yogurt Honey',
                            'brand_name' => 'FitDairy',
                            // Basis 200g -> dinormalisasi ke per 100g (separuhnya)
                            'food_description' => 'Per 200g - Calories: 220kcal | Fat: 4.00g | Carbs: 26.00g | Protein: 18.00g',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $client = User::factory()->client()->create();
        $client->clientProfile()->create(['goal' => 'maintenance']);
        Sanctum::actingAs($client);

        $response = $this->getJson('/api/foods/search?q=Yogurt');

        $response->assertOk()
            ->assertJsonPath('source', 'fatsecret_api')
            ->assertJsonPath('provider', 'fatsecret')
            ->assertJsonPath('cached_new_items', 2)
            ->assertJsonPath('count', 2);

        $this->assertDatabaseHas('food_items', [
            'external_api_id' => 'fatsecret:99101',
            'name' => 'Greek Yogurt Plain',
            'kcal_per_100g' => 59.0,
            'protein_per_100g' => 10.0,
        ]);

        // Pastikan normalisasi Per 200g -> Per 100g akurat (220 -> 110 kkal, 18g -> 9g protein)
        $this->assertDatabaseHas('food_items', [
            'external_api_id' => 'fatsecret:99102',
            'name' => 'Greek Yogurt Honey (FitDairy)',
            'kcal_per_100g' => 110.0,
            'protein_per_100g' => 9.0,
            'carbs_per_100g' => 13.0,
            'fat_per_100g' => 2.0,
        ]);
    }

    public function test_food_search_gracefully_falls_back_to_local_cache_when_external_api_fails(): void
    {
        Http::preventStrayRequests();

        config([
            'services.nutrition.provider' => 'edamam',
            'services.nutrition.min_local_results' => 5,
            'services.nutrition.edamam.base_url' => 'https://api.edamam.com',
            'services.nutrition.edamam.app_id' => 'test-edamam-id',
            'services.nutrition.edamam.app_key' => 'test-edamam-key',
        ]);

        FoodItem::create([
            'external_api_id' => 'local_tempeh_01',
            'name' => 'Tempe Panggang Lokal',
            'kcal_per_100g' => 192.0,
            'protein_per_100g' => 20.3,
            'carbs_per_100g' => 7.6,
            'fat_per_100g' => 10.8,
        ]);

        Http::fake([
            'https://api.edamam.com/api/food-database/v2/parser*' => Http::failedConnection(),
        ]);

        $client = User::factory()->client()->create();
        $client->clientProfile()->create(['goal' => 'bulking']);
        Sanctum::actingAs($client);

        $response = $this->getJson('/api/foods/search?q=Tempe');

        $response->assertOk()
            ->assertJsonPath('source', 'local_fallback')
            ->assertJsonPath('count', 1)
            ->assertJsonPath('foods.0.name', 'Tempe Panggang Lokal');
    }

    public function test_local_only_and_short_queries_never_call_external_nutrition_api(): void
    {
        Http::preventStrayRequests();
        Http::fake();

        config([
            'services.nutrition.provider' => 'fatsecret',
            'services.nutrition.min_local_results' => 1,
            'services.nutrition.min_query_length' => 3,
            'services.nutrition.fatsecret.client_id' => 'fs-client-id',
            'services.nutrition.fatsecret.client_secret' => 'fs-client-secret',
        ]);

        $client = User::factory()->client()->create();
        $client->clientProfile()->create(['goal' => 'maintenance']);
        Sanctum::actingAs($client);

        // Saat mengetik di search bar (local_only=1), meskipun DB lokal kosong, API eksternal tidak dipanggil
        $this->getJson('/api/foods/search?q=Blueberry&local_only=1')
            ->assertOk()
            ->assertJsonPath('source', 'local_cache')
            ->assertJsonPath('rate_limited', false)
            ->assertJsonPath('count', 0);

        // Kata kunci pendek (< 3 huruf) juga hanya memakai data lokal
        $this->getJson('/api/foods/search?q=ab')
            ->assertOk()
            ->assertJsonPath('source', 'local_cache')
            ->assertJsonPath('count', 0);

        Http::assertNothingSent();
    }

    public function test_default_search_uses_local_data_when_match_exists_unless_explicitly_refreshed(): void
    {
        Http::preventStrayRequests();

        config([
            'services.nutrition.provider' => 'edamam',
            'services.nutrition.min_local_results' => 1,
            'services.nutrition.edamam.base_url' => 'https://api.edamam.com',
            'services.nutrition.edamam.app_id' => 'test-edamam-id',
            'services.nutrition.edamam.app_key' => 'test-edamam-key',
        ]);

        FoodItem::create([
            'external_api_id' => 'local_avocado_01',
            'name' => 'Alpukat Mentega Lokal',
            'kcal_per_100g' => 160.0,
            'protein_per_100g' => 2.0,
            'carbs_per_100g' => 8.5,
            'fat_per_100g' => 14.7,
        ]);

        Http::fake([
            'https://api.edamam.com/api/food-database/v2/parser*' => Http::response([
                'parsed' => [
                    [
                        'food' => [
                            'foodId' => 'food_avocado_hass_01',
                            'label' => 'Hass Avocado Fresh',
                            'nutrients' => [
                                'ENERC_KCAL' => 167.0,
                                'PROCNT' => 1.9,
                                'CHOCDF' => 8.6,
                                'FAT' => 15.4,
                            ],
                        ],
                    ],
                ],
                'hints' => [],
            ], 200),
        ]);

        $client = User::factory()->client()->create();
        $client->clientProfile()->create(['goal' => 'cutting']);
        Sanctum::actingAs($client);

        // Default search: karena sudah ada 1 item lokal cocok ("Alpukat"), API eksternal TIDAK dipanggil
        $localResponse = $this->getJson('/api/foods/search?q=Alpukat');
        $localResponse->assertOk()
            ->assertJsonPath('source', 'local_cache')
            ->assertJsonPath('count', 1);

        Http::assertNothingSent();

        // Hanya saat user menekan tombol "Cari di API Nutrisi" (refresh=1), API dipanggil (dengan translasi alpukat -> avocado)
        $refreshResponse = $this->getJson('/api/foods/search?q=Alpukat&refresh=1');
        $refreshResponse->assertOk()
            ->assertJsonPath('source', 'edamam_api')
            ->assertJsonPath('cached_new_items', 1)
            ->assertJsonPath('count', 2);

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request['ingr'] === 'avocado');
    }

    public function test_external_api_quota_and_rate_limiter_block_excessive_calls(): void
    {
        Http::preventStrayRequests();

        config([
            'services.nutrition.provider' => 'edamam',
            'services.nutrition.min_local_results' => 1,
            'services.nutrition.rate_limit_per_minute' => 1,
            'services.nutrition.daily_limit' => 2,
            'services.nutrition.edamam.base_url' => 'https://api.edamam.com',
            'services.nutrition.edamam.app_id' => 'test-edamam-id',
            'services.nutrition.edamam.app_key' => 'test-edamam-key',
        ]);

        Http::fake([
            'https://api.edamam.com/api/food-database/v2/parser*' => Http::response([
                'parsed' => [],
                'hints' => [],
            ], 200),
        ]);

        $client = User::factory()->client()->create();
        $client->clientProfile()->create(['goal' => 'maintenance']);
        Sanctum::actingAs($client);

        // Panggilan ke-1 (kata kunci belum ada di lokal) diizinkan & memakai 1 kuota
        $this->getJson('/api/foods/search?q=Macadamia')
            ->assertOk()
            ->assertJsonPath('source', 'edamam_api')
            ->assertJsonPath('rate_limited', false)
            ->assertJsonPath('remaining_daily_quota', 1);

        // Panggilan ke-2 di menit yang sama dengan kata kunci baru diblokir oleh rate_limit_per_minute = 1
        $this->getJson('/api/foods/search?q=Pistachio')
            ->assertOk()
            ->assertJsonPath('source', 'rate_limited_local')
            ->assertJsonPath('rate_limited', true)
            ->assertJsonPath('remaining_daily_quota', 1);

        Http::assertSentCount(1);
    }
}
