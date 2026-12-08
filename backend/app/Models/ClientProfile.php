<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ClientProfile extends Model
{
    use HasFactory;

    public const GOAL_CUTTING = 'cutting';

    public const GOAL_MAINTENANCE = 'maintenance';

    public const GOAL_BULKING = 'bulking';

    protected $fillable = [
        'user_id',
        'coach_id',
        'coach_linked_at',
        'weight_kg',
        'height_cm',
        'goal',
        'coach_note',
        'coach_note_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'coach_linked_at' => 'datetime',
            'coach_note_updated_at' => 'datetime',
            'weight_kg' => 'float',
            'height_cm' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(CoachProfile::class, 'coach_id');
    }

    public function nutritionTargets(): HasMany
    {
        return $this->hasMany(NutritionTarget::class, 'client_id');
    }

    public function activeTarget(): HasOne
    {
        return $this->hasOne(NutritionTarget::class, 'client_id')
            ->where('is_active', true)
            ->latestOfMany();
    }

    public function mealLogs(): HasMany
    {
        return $this->hasMany(MealLog::class, 'client_id');
    }

    public function hasActiveCoach(): bool
    {
        if ($this->coach_id === null) {
            return false;
        }

        $this->loadMissing('coach.user');

        return (bool) ($this->coach && $this->coach->user?->is_active);
    }

    public function isTargetLocked(): bool
    {
        return $this->hasActiveCoach();
    }

    public function getDailySummary(string $date): array
    {
        $this->loadMissing(['activeTarget', 'coach.user']);

        $logs = $this->mealLogs()
            ->with('foodItem')
            ->whereDate('consumed_at', $date)
            ->orderBy('id')
            ->get();

        $consumedCalories = round((float) $logs->sum('logged_kcal'), 2);
        $consumedProtein = round((float) $logs->sum('logged_protein_g'), 2);
        $consumedCarbs = round((float) $logs->sum('logged_carbs_g'), 2);
        $consumedFat = round((float) $logs->sum('logged_fat_g'), 2);

        $target = $this->activeTarget;
        $adherence = $target
            ? $target->calculateAdherence($consumedCalories, $consumedProtein)
            : null;

        $coachExists = $this->coach !== null;
        $coachIsActive = $coachExists ? (bool) $this->coach->user?->is_active : null;

        return [
            'date' => $date,
            'goal' => $this->goal,
            'coach_note' => $this->coach_note,
            'coach_note_updated_at' => $this->coach_note_updated_at?->toIso8601String(),
            'coaching_status' => [
                'is_linked' => $coachExists,
                'has_active_coach' => $this->hasActiveCoach(),
                'coach_is_active' => $coachIsActive,
                'target_locked' => $this->isTargetLocked(),
                'coach' => $coachExists ? [
                    'id' => $this->coach->id,
                    'name' => $this->coach->user?->name,
                    'certification' => $this->coach->certification,
                    'gym_name' => $this->coach->gym_name,
                    'referral_code' => $this->coach->referral_code,
                    'is_active' => $coachIsActive,
                ] : null,
            ],
            'target' => $target ? [
                'id' => $target->id,
                'daily_calories' => $target->daily_calories,
                'protein_g' => $target->protein_g,
                'carbs_g' => $target->carbs_g,
                'fat_g' => $target->fat_g,
            ] : null,
            'consumed' => [
                'calories' => $consumedCalories,
                'protein_g' => $consumedProtein,
                'carbs_g' => $consumedCarbs,
                'fat_g' => $consumedFat,
            ],
            'remaining' => $target ? [
                'calories' => round($target->daily_calories - $consumedCalories, 2),
                'protein_g' => round($target->protein_g - $consumedProtein, 2),
                'carbs_g' => round($target->carbs_g - $consumedCarbs, 2),
                'fat_g' => round($target->fat_g - $consumedFat, 2),
            ] : null,
            'adherence' => $adherence,
            'meals_by_time' => [
                MealLog::TIME_BREAKFAST => $logs->where('meal_time', MealLog::TIME_BREAKFAST)->values(),
                MealLog::TIME_LUNCH => $logs->where('meal_time', MealLog::TIME_LUNCH)->values(),
                MealLog::TIME_DINNER => $logs->where('meal_time', MealLog::TIME_DINNER)->values(),
                MealLog::TIME_SNACK => $logs->where('meal_time', MealLog::TIME_SNACK)->values(),
            ],
        ];
    }
}
