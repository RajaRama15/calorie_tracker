<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CoachProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'certification',
        'gym_name',
        'referral_code',
    ];

    protected static function booted(): void
    {
        static::creating(function (CoachProfile $profile): void {
            if (empty($profile->referral_code)) {
                $baseName = $profile->user?->name ?? 'COACH';
                $profile->referral_code = static::generateUniqueReferralCode($baseName);
            } else {
                $profile->referral_code = Str::upper(trim($profile->referral_code));
            }
        });
    }

    public static function generateUniqueReferralCode(string $name = 'COACH'): string
    {
        $cleanPrefix = Str::upper(preg_replace('/[^A-Za-z]/', '', Str::ascii($name)) ?: 'COACH');
        $prefix = 'COACH'.Str::substr($cleanPrefix, 0, 5);

        do {
            $code = $prefix.'-'.random_int(10, 999);
        } while (static::where('referral_code', $code)->exists());

        return $code;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function clients(): HasMany
    {
        return $this->hasMany(ClientProfile::class, 'coach_id');
    }

    public function activeClients(): HasMany
    {
        return $this->clients()->whereHas('user', fn ($query) => $query->where('is_active', true));
    }

    public function nutritionTargets(): HasMany
    {
        return $this->hasMany(NutritionTarget::class, 'coach_id');
    }

    public function isAccountActive(): bool
    {
        return (bool) $this->user?->is_active;
    }
}
