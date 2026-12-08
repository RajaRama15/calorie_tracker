<?php

namespace App\Services;

use App\Models\FoodItem;
use App\Services\Nutrition\EdamamNutritionClient;
use App\Services\Nutrition\FatSecretNutritionClient;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class FoodSearchService
{
    public function __construct(
        private readonly EdamamNutritionClient $edamamClient,
        private readonly FatSecretNutritionClient $fatSecretClient,
    ) {}

    /**
     * Cari item makanan dengan prioritas data lokal (food_items).
     * API eksternal hanya dipanggil saat pencarian memenuhi syarat & dalam batas kuota.
     *
     * @return Collection<int, FoodItem>
     */
    public function search(
        string $keyword = '',
        int $limit = 20,
        bool $forceRefresh = false,
        bool $localOnly = false,
        ?int $userId = null
    ): Collection {
        $result = $this->searchWithMetadata($keyword, $limit, $forceRefresh, $localOnly, $userId);

        return $result['foods'];
    }

    /**
     * @return array{
     *     query: string,
     *     source: string,
     *     provider: string,
     *     cached_new_items: int,
     *     rate_limited: bool,
     *     remaining_daily_quota: int,
     *     foods: Collection<int, FoodItem>
     * }
     */
    public function searchWithMetadata(
        string $keyword = '',
        int $limit = 20,
        bool $forceRefresh = false,
        bool $localOnly = false,
        ?int $userId = null
    ): array {
        $trimmed = trim($keyword);
        $clampedLimit = max(1, min($limit, 50));
        $provider = $this->activeProvider();
        $minQueryLength = max(2, (int) config('services.nutrition.min_query_length', 3));

        $localMatches = $this->queryLocal($trimmed, $clampedLimit);

        // 1. Default pakai data lokal:
        //    - Saat kata kunci kosong (katalog awal)
        //    - Saat mode local_only=true (mis. saat user baru mengetik per huruf di search bar)
        //    - Saat panjang kata kunci belum mencapai batas minimum (default < 3 huruf)
        //    - Saat provider diset 'local' atau kredensial belum diisi
        if (
            $trimmed === ''
            || $localOnly
            || mb_strlen($trimmed) < $minQueryLength
            || $provider === 'local'
            || ! $this->isActiveProviderConfigured($provider)
        ) {
            return [
                'query' => $trimmed,
                'source' => 'local_cache',
                'provider' => $provider,
                'cached_new_items' => 0,
                'rate_limited' => false,
                'remaining_daily_quota' => $this->remainingDailyQuota(),
                'foods' => $localMatches,
            ];
        }

        $minLocalResults = max(1, (int) config('services.nutrition.min_local_results', 1));
        $cacheKey = $this->queryCacheKey($provider, $trimmed);

        // 2. Jika kata kunci ini sudah pernah dicari ke API dalam 24 jam terakhir, baca dari DB lokal
        if (! $forceRefresh && Cache::has($cacheKey)) {
            $cachedIds = Cache::get($cacheKey, []);
            $merged = $this->mergeLocalWithIds($localMatches, is_array($cachedIds) ? $cachedIds : [], $clampedLimit);

            return [
                'query' => $trimmed,
                'source' => 'local_cache',
                'provider' => $provider,
                'cached_new_items' => 0,
                'rate_limited' => false,
                'remaining_daily_quota' => $this->remainingDailyQuota(),
                'foods' => $merged,
            ];
        }

        // 3. Jika di data lokal sudah ada makanan yang cocok (>= min_local_results, default 1),
        //    tetap gunakan data lokal kecuali user secara eksplisit menekan tombol cari tambahan di API (forceRefresh)
        if (! $forceRefresh && $localMatches->count() >= $minLocalResults) {
            return [
                'query' => $trimmed,
                'source' => 'local_cache',
                'provider' => $provider,
                'cached_new_items' => 0,
                'rate_limited' => false,
                'remaining_daily_quota' => $this->remainingDailyQuota(),
                'foods' => $localMatches,
            ];
        }

        // 4. Cek batas pemanggilan per menit (per-user) & kuota harian global agar API tidak terpanggil berlebihan
        if (! $this->consumeExternalQuota($userId)) {
            return [
                'query' => $trimmed,
                'source' => 'rate_limited_local',
                'provider' => $provider,
                'cached_new_items' => 0,
                'rate_limited' => true,
                'remaining_daily_quota' => $this->remainingDailyQuota(),
                'foods' => $localMatches,
            ];
        }

        $maxExternalResults = max(1, min($clampedLimit, (int) config('services.nutrition.max_external_results', 8)));

        try {
            $externalQuery = $this->translateIndonesianFoodKeyword($trimmed);
            $externalItems = $provider === 'fatsecret'
                ? $this->fatSecretClient->search($externalQuery, $maxExternalResults)
                : $this->edamamClient->search($externalQuery, $maxExternalResults);

            $persistedIds = [];
            $cachedNewCount = 0;

            foreach ($externalItems as $item) {
                $foodModel = FoodItem::updateOrCreate(
                    ['external_api_id' => $item['external_api_id']],
                    [
                        'name' => $item['name'],
                        'kcal_per_100g' => $item['kcal_per_100g'],
                        'protein_per_100g' => $item['protein_per_100g'],
                        'carbs_per_100g' => $item['carbs_per_100g'],
                        'fat_per_100g' => $item['fat_per_100g'],
                    ]
                );

                $persistedIds[] = $foodModel->id;
                if ($foodModel->wasRecentlyCreated) {
                    $cachedNewCount++;
                }
            }

            $ttlHours = max(1, (int) config('services.nutrition.cache_ttl_hours', 24));
            Cache::put($cacheKey, $persistedIds, now()->addHours($ttlHours));

            $freshLocal = $this->queryLocal($trimmed, $clampedLimit);
            $mergedFoods = $this->mergeLocalWithIds($freshLocal, $persistedIds, $clampedLimit);

            return [
                'query' => $trimmed,
                'source' => $provider.'_api',
                'provider' => $provider,
                'cached_new_items' => $cachedNewCount,
                'rate_limited' => false,
                'remaining_daily_quota' => $this->remainingDailyQuota(),
                'foods' => $mergedFoods,
            ];
        } catch (Throwable $exception) {
            Log::warning('Pencarian API nutrisi eksternal gagal, beralih ke singgahan lokal.', [
                'provider' => $provider,
                'query' => $trimmed,
                'error' => $exception->getMessage(),
            ]);

            return [
                'query' => $trimmed,
                'source' => 'local_fallback',
                'provider' => $provider,
                'cached_new_items' => 0,
                'rate_limited' => false,
                'remaining_daily_quota' => $this->remainingDailyQuota(),
                'foods' => $localMatches,
            ];
        }
    }

    public function activeProvider(): string
    {
        $configured = mb_strtolower(trim((string) config('services.nutrition.provider', 'edamam')));

        if ($configured === 'local') {
            return 'local';
        }

        if ($configured === 'edamam' && ! $this->edamamClient->isConfigured() && $this->fatSecretClient->isConfigured()) {
            return 'fatsecret';
        }

        if ($configured === 'fatsecret' && ! $this->fatSecretClient->isConfigured() && $this->edamamClient->isConfigured()) {
            return 'edamam';
        }

        return in_array($configured, ['edamam', 'fatsecret', 'local'], true)
            ? $configured
            : 'local';
    }

    public function isActiveProviderConfigured(?string $provider = null): bool
    {
        $target = $provider ?? $this->activeProvider();

        return match ($target) {
            'edamam' => $this->edamamClient->isConfigured(),
            'fatsecret' => $this->fatSecretClient->isConfigured(),
            default => false,
        };
    }

    public function remainingDailyQuota(): int
    {
        $dailyLimit = max(1, (int) config('services.nutrition.daily_limit', 200));
        $usedToday = (int) Cache::get($this->dailyQuotaCacheKey(), 0);

        return max(0, $dailyLimit - $usedToday);
    }

    private function consumeExternalQuota(?int $userId): bool
    {
        $perMinuteLimit = max(1, (int) config('services.nutrition.rate_limit_per_minute', 5));
        $dailyLimit = max(1, (int) config('services.nutrition.daily_limit', 200));

        $dailyKey = $this->dailyQuotaCacheKey();
        $usedToday = (int) Cache::get($dailyKey, 0);
        if ($usedToday >= $dailyLimit) {
            return false;
        }

        $minuteKey = 'nutrition-api-minute:'.($userId !== null ? 'user-'.$userId : 'global');
        if (RateLimiter::tooManyAttempts($minuteKey, $perMinuteLimit)) {
            return false;
        }

        RateLimiter::hit($minuteKey, 60);
        Cache::put($dailyKey, $usedToday + 1, now()->endOfDay());

        return true;
    }

    private function dailyQuotaCacheKey(): string
    {
        return 'nutrition.daily_calls.'.now()->toDateString();
    }

    /**
     * @return Collection<int, FoodItem>
     */
    private function queryLocal(string $trimmed, int $limit): Collection
    {
        return FoodItem::query()
            ->when($trimmed !== '', function ($query) use ($trimmed): void {
                $query->where('name', 'like', '%'.$trimmed.'%');
            })
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    /**
     * @param  Collection<int, FoodItem>  $localMatches
     * @param  array<int, int>  $extraIds
     * @return Collection<int, FoodItem>
     */
    private function mergeLocalWithIds(Collection $localMatches, array $extraIds, int $limit): Collection
    {
        if ($extraIds === []) {
            return $localMatches;
        }

        $missingIds = array_values(array_diff($extraIds, $localMatches->pluck('id')->all()));
        if ($missingIds === []) {
            return $localMatches;
        }

        $extraModels = FoodItem::whereIn('id', $missingIds)->get();

        /** @var Collection<int, FoodItem> $combined */
        $combined = new Collection(
            $localMatches->concat($extraModels)->unique('id')->take($limit)->values()->all()
        );

        return $combined;
    }

    private function queryCacheKey(string $provider, string $keyword): string
    {
        return 'nutrition.synced_query.'.$provider.'.'.md5(mb_strtolower($keyword));
    }

    private function translateIndonesianFoodKeyword(string $keyword): string
    {
        $dictionary = [
            'dada ayam' => 'chicken breast',
            'paha ayam' => 'chicken thigh',
            'ayam bakar' => 'grilled chicken',
            'ayam goreng' => 'fried chicken',
            'ayam' => 'chicken',
            'daging sapi' => 'beef',
            'sapi' => 'beef',
            'ikan salmon' => 'salmon',
            'ikan tuna' => 'tuna',
            'ikan nila' => 'tilapia',
            'ikan lele' => 'catfish',
            'ikan' => 'fish',
            'udang' => 'shrimp',
            'telur rebus' => 'boiled egg',
            'putih telur' => 'egg white',
            'telur' => 'egg',
            'nasi merah' => 'brown rice',
            'nasi putih' => 'cooked white rice',
            'nasi' => 'cooked rice',
            'roti gandum' => 'whole wheat bread',
            'roti tawar' => 'white bread',
            'roti' => 'bread',
            'kentang' => 'potato',
            'ubi jalar' => 'sweet potato',
            'ubi' => 'sweet potato',
            'jagung' => 'sweet corn',
            'mie' => 'noodles',
            'alpukat' => 'avocado',
            'pisang' => 'banana',
            'apel' => 'apple',
            'jeruk' => 'orange',
            'pepaya' => 'papaya',
            'semangka' => 'watermelon',
            'mangga' => 'mango',
            'bayam' => 'spinach',
            'brokoli' => 'broccoli',
            'wortel' => 'carrot',
            'kacang tanah' => 'peanuts',
            'selai kacang' => 'peanut butter',
            'kacang almond' => 'almonds',
            'susu sapi' => 'milk',
            'susu kedelai' => 'soy milk',
            'susu' => 'milk',
            'keju' => 'cheddar cheese',
            'tahu' => 'tofu',
            'tempe' => 'tempeh',
            'minyak zaitun' => 'olive oil',
            'kopi hitam' => 'black coffee',
        ];

        $trimmed = trim($keyword);
        $lower = mb_strtolower($trimmed);
        if (isset($dictionary[$lower])) {
            return $dictionary[$lower];
        }

        $translated = false;
        foreach ($dictionary as $idTerm => $enTerm) {
            if (preg_match('/\b'.preg_quote($idTerm, '/').'\b/u', $lower)) {
                $lower = (string) preg_replace('/\b'.preg_quote($idTerm, '/').'\b/u', $enTerm, $lower);
                $translated = true;
            }
        }

        return $translated ? $lower : $trimmed;
    }
}
