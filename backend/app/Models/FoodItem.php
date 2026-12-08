<?php

namespace App\Models;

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
}
