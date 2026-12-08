<?php

namespace App\Models;

use App\Services\FoodSearchService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FoodItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'external_api_id',
        'name',
        'kcal_per_100g',
        'protein_per_100g',
        'carbs_per_100g',
        'fat_per_100g',
    ];

    protected $appends = [
        'provider',
        'provider_label',
    ];

    protected function casts(): array
    {
        return [
            'kcal_per_100g' => 'float',
            'protein_per_100g' => 'float',
            'carbs_per_100g' => 'float',
            'fat_per_100g' => 'float',
        ];
    }

    public function mealLogs(): HasMany
    {
        return $this->hasMany(MealLog::class, 'food_item_id');
    }

    public function getProviderAttribute(): string
    {
        $extId = (string) ($this->external_api_id ?? '');

        if (str_starts_with($extId, 'edamam:')) {
            return 'edamam';
        }

        if (str_starts_with($extId, 'fatsecret:')) {
            return 'fatsecret';
        }

        return 'local';
    }

    public function getProviderLabelAttribute(): string
    {
        return match ($this->provider) {
            'edamam' => 'Edamam API',
            'fatsecret' => 'FatSecret API',
            default => 'Singgahan Lokal',
        };
    }

    /**
     * Metode domain sesuai Bab 2.5 UML Class Diagram:
     * mencari & menyinkronkan makanan melalui API nutrisi eksternal dan cache lokal.
     *
     * @return Collection<int, self>
     */
    public static function fetchFromExternalAPI(string $keyword, int $limit = 20): Collection
    {
        return app(FoodSearchService::class)->search($keyword, $limit, forceRefresh: true);
    }
}
