<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MealLog extends Model
{
    use HasFactory;

    public const TIME_BREAKFAST = 'breakfast';

    public const TIME_LUNCH = 'lunch';

    public const TIME_DINNER = 'dinner';

    public const TIME_SNACK = 'snack';

    protected $fillable = [
        'client_id',
        'food_item_id',
        'consumed_at',
        'meal_time',
        'serving_grams',
        'logged_kcal',
        'logged_protein_g',
        'logged_carbs_g',
        'logged_fat_g',
    ];

    protected function casts(): array
    {
        return [
            'consumed_at' => 'date:Y-m-d',
            'serving_grams' => 'float',
            'logged_kcal' => 'float',
            'logged_protein_g' => 'float',
            'logged_carbs_g' => 'float',
            'logged_fat_g' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (MealLog $mealLog): void {
            if ($mealLog->isDirty(['food_item_id', 'serving_grams']) || $mealLog->logged_kcal === null) {
                $food = $mealLog->relationLoaded('foodItem') && $mealLog->foodItem
                    ? $mealLog->foodItem
                    : FoodItem::findOrFail($mealLog->food_item_id);

                $computed = static::computeMacros($food, (float) $mealLog->serving_grams);

                $mealLog->logged_kcal = $computed['logged_kcal'];
                $mealLog->logged_protein_g = $computed['logged_protein_g'];
                $mealLog->logged_carbs_g = $computed['logged_carbs_g'];
                $mealLog->logged_fat_g = $computed['logged_fat_g'];
            }
        });
    }

    /**
     * Rumus Bab 3.3: N_log = (W / 100) * N_100
     *
     * @return array{logged_kcal: float, logged_protein_g: float, logged_carbs_g: float, logged_fat_g: float}
     */
    public static function computeMacros(FoodItem $food, float $servingGrams): array
    {
        $ratio = $servingGrams / 100.0;

        return [
            'logged_kcal' => round($ratio * (float) $food->kcal_per_100g, 2),
            'logged_protein_g' => round($ratio * (float) $food->protein_per_100g, 2),
            'logged_carbs_g' => round($ratio * (float) $food->carbs_per_100g, 2),
            'logged_fat_g' => round($ratio * (float) $food->fat_per_100g, 2),
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(ClientProfile::class, 'client_id');
    }

    public function foodItem(): BelongsTo
    {
        return $this->belongsTo(FoodItem::class, 'food_item_id');
    }
}
