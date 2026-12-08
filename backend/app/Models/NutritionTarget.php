<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class NutritionTarget extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'coach_id',
        'daily_calories',
        'protein_g',
        'carbs_g',
        'fat_g',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'daily_calories' => 'integer',
            'protein_g' => 'float',
            'carbs_g' => 'float',
            'fat_g' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(ClientProfile::class, 'client_id');
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(CoachProfile::class, 'coach_id');
    }

    public static function assignNewTarget(ClientProfile $client, array $attributes, ?int $coachId = null): self
    {
        return DB::transaction(function () use ($client, $attributes, $coachId): self {
            $client->nutritionTargets()
                ->where('is_active', true)
                ->update(['is_active' => false]);

            return $client->nutritionTargets()->create([
                'coach_id' => $coachId,
                'daily_calories' => $attributes['daily_calories'],
                'protein_g' => $attributes['protein_g'],
                'carbs_g' => $attributes['carbs_g'],
                'fat_g' => $attributes['fat_g'],
                'is_active' => true,
            ]);
        });
    }

    public function calculateAdherence(float $consumedCalories, float $consumedProtein): array
    {
        $calorieProgressPct = $this->daily_calories > 0
            ? round(($consumedCalories / $this->daily_calories) * 100, 1)
            : 0.0;

        $proteinProgressPct = $this->protein_g > 0
            ? round(($consumedProtein / $this->protein_g) * 100, 1)
            : 0.0;

        $isOverCalories = $this->daily_calories > 0
            && $consumedCalories > ($this->daily_calories * 1.05);

        $isUnderCalories = $this->daily_calories > 0
            && $consumedCalories < ($this->daily_calories * 0.85);

        $isLowProtein = $this->protein_g > 0
            && $consumedProtein < ($this->protein_g * 0.85);

        $isCompliant = ! $isOverCalories && ! $isUnderCalories && ! $isLowProtein && $consumedCalories > 0;

        return [
            'calorie_progress_pct' => $calorieProgressPct,
            'protein_progress_pct' => $proteinProgressPct,
            'is_over_calories' => $isOverCalories,
            'is_low_protein' => $isLowProtein,
            'is_compliant' => $isCompliant,
        ];
    }
}
