<?php

namespace App\Services\Nutrition;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class FatSecretNutritionClient
{
    public function isConfigured(): bool
    {
        return filled(config('services.nutrition.fatsecret.client_id'))
            && filled(config('services.nutrition.fatsecret.client_secret'));
    }

    /**
     * Cari data makanan dari FatSecret Platform API dan normalisasikan ke per 100g.
     *
     * @return array<int, array{external_api_id: string, name: string, kcal_per_100g: float, protein_per_100g: float, carbs_per_100g: float, fat_per_100g: float}>
     */
    public function search(string $keyword, int $limit = 15): array
    {
        $token = $this->getAccessToken();
        $apiUrl = (string) config('services.nutrition.fatsecret.api_url', 'https://platform.fatsecret.com/rest/server.api');

        $response = Http::connectTimeout(3)
            ->timeout(6)
            ->withToken($token)
            ->acceptJson()
            ->retry([150, 400], function (Throwable $exception): bool {
                return $exception instanceof ConnectionException
                    || ($exception instanceof RequestException
                        && ($exception->response->serverError() || $exception->response->status() === 429));
            }, throw: false)
            ->get($apiUrl, [
                'method' => 'foods.search',
                'search_expression' => $keyword,
                'format' => 'json',
                'max_results' => max(1, min($limit, 50)),
            ])
            ->throw();

        $payload = $response->json();
        if (! is_array($payload)) {
            return [];
        }

        if (isset($payload['error']) && is_array($payload['error'])) {
            $errCode = $payload['error']['code'] ?? 'unknown';
            $errMsg = $payload['error']['message'] ?? 'Unknown FatSecret API error';
            throw new RuntimeException("FatSecret API Error ({$errCode}): {$errMsg}");
        }

        $rawFoods = $payload['foods']['food'] ?? [];
        if (! is_array($rawFoods) || $rawFoods === []) {
            return [];
        }

        // FatSecret mengembalikan associative array tunggal jika hanya 1 hasil yang cocok
        if (isset($rawFoods['food_id'])) {
            $rawFoods = [$rawFoods];
        }

        $normalized = [];
        foreach ($rawFoods as $food) {
            if (! is_array($food)) {
                continue;
            }

            $foodId = trim((string) ($food['food_id'] ?? ''));
            $foodName = trim((string) ($food['food_name'] ?? ''));
            if ($foodId === '' || $foodName === '') {
                continue;
            }

            $brand = trim((string) ($food['brand_name'] ?? ''));
            $displayName = $brand !== '' && ! str_contains(mb_strtolower($foodName), mb_strtolower($brand))
                ? "{$foodName} ({$brand})"
                : $foodName;

            $macros = $this->extractMacrosPer100g($food);
            if ($macros === null) {
                continue;
            }

            $normalized[] = [
                'external_api_id' => 'fatsecret:'.$foodId,
                'name' => mb_substr($displayName, 0, 255),
                'kcal_per_100g' => $macros['kcal_per_100g'],
                'protein_per_100g' => $macros['protein_per_100g'],
                'carbs_per_100g' => $macros['carbs_per_100g'],
                'fat_per_100g' => $macros['fat_per_100g'],
            ];

            if (count($normalized) >= $limit) {
                break;
            }
        }

        return $normalized;
    }

    public function getAccessToken(): string
    {
        return (string) Cache::remember('nutrition.fatsecret.oauth_token', now()->addMinutes(50), function (): string {
            $tokenUrl = (string) config('services.nutrition.fatsecret.token_url', 'https://oauth.fatsecret.com/connect/token');
            $clientId = (string) config('services.nutrition.fatsecret.client_id');
            $clientSecret = (string) config('services.nutrition.fatsecret.client_secret');

            $response = Http::connectTimeout(3)
                ->timeout(6)
                ->asForm()
                ->withBasicAuth($clientId, $clientSecret)
                ->acceptJson()
                ->post($tokenUrl, [
                    'grant_type' => 'client_credentials',
                    'scope' => 'basic',
                ])
                ->throw();

            $token = (string) ($response->json('access_token') ?? '');
            if ($token === '') {
                throw new RuntimeException('FatSecret OAuth tidak mengembalikan access_token.');
            }

            return $token;
        });
    }

    /**
     * Ekstrak kalori dan makronutrisi lalu konversi ke basis standar per 100g.
     *
     * @param  array<string, mixed>  $food
     * @return array{kcal_per_100g: float, protein_per_100g: float, carbs_per_100g: float, fat_per_100g: float}|null
     */
    private function extractMacrosPer100g(array $food): ?array
    {
        // 1. Cek struktur servings.serving (foods.search.v3) bila tersedia
        $servings = $food['servings']['serving'] ?? null;
        if (is_array($servings)) {
            $servingList = isset($servings['calories']) ? [$servings] : $servings;
            foreach ($servingList as $serving) {
                if (! is_array($serving)) {
                    continue;
                }
                $unit = mb_strtolower((string) ($serving['metric_serving_unit'] ?? ''));
                $amount = (float) ($serving['metric_serving_amount'] ?? 0);
                if ($unit === 'g' && $amount > 0) {
                    $scale = 100.0 / $amount;

                    return [
                        'kcal_per_100g' => round(((float) ($serving['calories'] ?? 0)) * $scale, 2),
                        'protein_per_100g' => round(((float) ($serving['protein'] ?? 0)) * $scale, 2),
                        'carbs_per_100g' => round(((float) ($serving['carbohydrate'] ?? 0)) * $scale, 2),
                        'fat_per_100g' => round(((float) ($serving['fat'] ?? 0)) * $scale, 2),
                    ];
                }
            }
        }

        // 2. Parse food_description standar FatSecret:
        // Contoh: "Per 100g - Calories: 165kcal | Fat: 3.60g | Carbs: 0.00g | Protein: 31.00g"
        $description = (string) ($food['food_description'] ?? '');
        if ($description === '') {
            return null;
        }

        if (! preg_match('/Calories:\s*([\d.,]+)\s*kcal/i', $description, $calMatch)) {
            return null;
        }

        $calories = (float) str_replace(',', '.', $calMatch[1]);
        $fat = preg_match('/Fat:\s*([\d.,]+)\s*g/i', $description, $fatMatch)
            ? (float) str_replace(',', '.', $fatMatch[1])
            : 0.0;
        $carbs = preg_match('/Carbs:\s*([\d.,]+)\s*g/i', $description, $carbMatch)
            ? (float) str_replace(',', '.', $carbMatch[1])
            : 0.0;
        $protein = preg_match('/Protein:\s*([\d.,]+)\s*g/i', $description, $protMatch)
            ? (float) str_replace(',', '.', $protMatch[1])
            : 0.0;

        $basisGrams = 100.0;
        if (preg_match('/Per\s+([\d.,]+)\s*g\b/i', $description, $gramMatch)) {
            $parsedGrams = (float) str_replace(',', '.', $gramMatch[1]);
            if ($parsedGrams > 0) {
                $basisGrams = $parsedGrams;
            }
        } elseif (preg_match('/Per\s+([\d.,]+)\s*(?:fl\s*)?oz\b/i', $description, $ozMatch)) {
            $parsedOz = (float) str_replace(',', '.', $ozMatch[1]);
            if ($parsedOz > 0) {
                $basisGrams = $parsedOz * 28.3495;
            }
        }

        $scale = 100.0 / $basisGrams;

        return [
            'kcal_per_100g' => round(max(0.0, $calories * $scale), 2),
            'protein_per_100g' => round(max(0.0, $protein * $scale), 2),
            'carbs_per_100g' => round(max(0.0, $carbs * $scale), 2),
            'fat_per_100g' => round(max(0.0, $fat * $scale), 2),
        ];
    }
}
