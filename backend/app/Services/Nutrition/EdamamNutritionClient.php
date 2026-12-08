<?php

namespace App\Services\Nutrition;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Throwable;

class EdamamNutritionClient
{
    public function isConfigured(): bool
    {
        return filled(config('services.nutrition.edamam.app_id'))
            && filled(config('services.nutrition.edamam.app_key'));
    }

    /**
     * Cari data makanan per 100g dari Edamam Food Database API v2.
     *
     * @return array<int, array{external_api_id: string, name: string, kcal_per_100g: float, protein_per_100g: float, carbs_per_100g: float, fat_per_100g: float}>
     */
    public function search(string $keyword, int $limit = 15): array
    {
        $baseUrl = rtrim((string) config('services.nutrition.edamam.base_url', 'https://api.edamam.com'), '/');
        $appId = (string) config('services.nutrition.edamam.app_id');
        $appKey = (string) config('services.nutrition.edamam.app_key');

        $response = Http::baseUrl($baseUrl)
            ->connectTimeout(3)
            ->timeout(6)
            ->acceptJson()
            ->retry([150, 400], function (Throwable $exception): bool {
                return $exception instanceof ConnectionException
                    || ($exception instanceof RequestException
                        && ($exception->response->serverError() || $exception->response->status() === 429));
            }, throw: false)
            ->get('/api/food-database/v2/parser', [
                'app_id' => $appId,
                'app_key' => $appKey,
                'ingr' => $keyword,
                'nutrition-type' => 'logging',
            ])
            ->throw();

        $payload = $response->json();
        if (! is_array($payload)) {
            return [];
        }

        $entries = array_merge(
            is_array($payload['parsed'] ?? null) ? $payload['parsed'] : [],
            is_array($payload['hints'] ?? null) ? $payload['hints'] : []
        );

        $normalized = [];
        $seenIds = [];

        foreach ($entries as $entry) {
            $food = $entry['food'] ?? null;
            if (! is_array($food)) {
                continue;
            }

            $rawId = trim((string) ($food['foodId'] ?? ''));
            $label = trim((string) ($food['label'] ?? ''));
            if ($rawId === '' || $label === '' || isset($seenIds[$rawId])) {
                continue;
            }

            $seenIds[$rawId] = true;
            $brand = trim((string) ($food['brand'] ?? ''));
            $displayName = $brand !== '' && ! str_contains(mb_strtolower($label), mb_strtolower($brand))
                ? "{$label} ({$brand})"
                : $label;

            $nutrients = is_array($food['nutrients'] ?? null) ? $food['nutrients'] : [];

            $normalized[] = [
                'external_api_id' => 'edamam:'.$rawId,
                'name' => mb_substr($displayName, 0, 255),
                'kcal_per_100g' => round(max(0.0, (float) ($nutrients['ENERC_KCAL'] ?? 0)), 2),
                'protein_per_100g' => round(max(0.0, (float) ($nutrients['PROCNT'] ?? 0)), 2),
                'carbs_per_100g' => round(max(0.0, (float) ($nutrients['CHOCDF'] ?? 0)), 2),
                'fat_per_100g' => round(max(0.0, (float) ($nutrients['FAT'] ?? 0)), 2),
            ];

            if (count($normalized) >= $limit) {
                break;
            }
        }

        return $normalized;
    }
}
