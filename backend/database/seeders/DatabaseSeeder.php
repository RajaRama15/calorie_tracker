<?php

namespace Database\Seeders;

use App\Models\FoodItem;
use App\Models\MealLog;
use App\Models\NutritionTarget;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Singgahan Makanan Lokal (food_items) - Nilai per 100 gram
        $foodsData = [
            ['external_api_id' => 'local_chicken_breast_grilled', 'name' => 'Dada Ayam Panggang (Tanpa Kulit)', 'kcal_per_100g' => 165, 'protein_per_100g' => 31.0, 'carbs_per_100g' => 0.0, 'fat_per_100g' => 3.6],
            ['external_api_id' => 'local_chicken_breast_fried', 'name' => 'Dada Ayam Goreng Tepung', 'kcal_per_100g' => 260, 'protein_per_100g' => 22.0, 'carbs_per_100g' => 11.0, 'fat_per_100g' => 14.0],
            ['external_api_id' => 'local_brown_rice', 'name' => 'Nasi Merah Kukus', 'kcal_per_100g' => 111, 'protein_per_100g' => 2.6, 'carbs_per_100g' => 23.0, 'fat_per_100g' => 0.9],
            ['external_api_id' => 'local_white_rice', 'name' => 'Nasi Putih Kukus', 'kcal_per_100g' => 130, 'protein_per_100g' => 2.7, 'carbs_per_100g' => 28.2, 'fat_per_100g' => 0.3],
            ['external_api_id' => 'local_rolled_oats', 'name' => 'Oatmeal Utuh (Rolled Oats)', 'kcal_per_100g' => 389, 'protein_per_100g' => 16.9, 'carbs_per_100g' => 66.3, 'fat_per_100g' => 6.9],
            ['external_api_id' => 'local_boiled_egg', 'name' => 'Telur Ayam Rebus', 'kcal_per_100g' => 155, 'protein_per_100g' => 13.0, 'carbs_per_100g' => 1.1, 'fat_per_100g' => 11.0],
            ['external_api_id' => 'local_grilled_salmon', 'name' => 'Ikan Salmon Panggang', 'kcal_per_100g' => 208, 'protein_per_100g' => 20.0, 'carbs_per_100g' => 0.0, 'fat_per_100g' => 13.0],
            ['external_api_id' => 'local_tempeh_grilled', 'name' => 'Tempe Panggang', 'kcal_per_100g' => 192, 'protein_per_100g' => 20.3, 'carbs_per_100g' => 7.6, 'fat_per_100g' => 10.8],
            ['external_api_id' => 'local_steamed_tofu', 'name' => 'Tahu Putih Kukus', 'kcal_per_100g' => 76, 'protein_per_100g' => 8.0, 'carbs_per_100g' => 1.9, 'fat_per_100g' => 4.8],
            ['external_api_id' => 'local_banana_cavendish', 'name' => 'Pisang Cavendish', 'kcal_per_100g' => 89, 'protein_per_100g' => 1.1, 'carbs_per_100g' => 22.8, 'fat_per_100g' => 0.3],
            ['external_api_id' => 'local_steamed_broccoli', 'name' => 'Brokoli Kukus', 'kcal_per_100g' => 35, 'protein_per_100g' => 2.4, 'carbs_per_100g' => 7.2, 'fat_per_100g' => 0.4],
            ['external_api_id' => 'local_whey_isolate', 'name' => 'Whey Protein Isolate', 'kcal_per_100g' => 370, 'protein_per_100g' => 82.0, 'carbs_per_100g' => 4.0, 'fat_per_100g' => 2.5],
        ];

        $foods = [];
        foreach ($foodsData as $item) {
            $food = FoodItem::updateOrCreate(
                ['external_api_id' => $item['external_api_id']],
                $item
            );
            $foods[$item['external_api_id']] = $food;
        }

        // 2. Seed Akun Pelatih (Aktif & Non-Aktif)
        $coachAndiUser = User::updateOrCreate(
            ['email' => 'andi.coach@nutricoach.id'],
            [
                'name' => 'Andi Pratama',
                'password' => 'password',
                'role' => User::ROLE_COACH,
                'is_active' => true,
            ]
        );
        $coachAndi = $coachAndiUser->coachProfile()->updateOrCreate(
            ['user_id' => $coachAndiUser->id],
            [
                'certification' => 'CSCS • Sports Nutritionist',
                'gym_name' => 'Pro Gym Menteng',
                'referral_code' => 'COACHANDI-99',
            ]
        );

        $coachMayaUser = User::updateOrCreate(
            ['email' => 'maya.coach@nutricoach.id'],
            [
                'name' => 'Maya Kusuma',
                'password' => 'password',
                'role' => User::ROLE_COACH,
                'is_active' => true,
            ]
        );
        $coachMayaUser->coachProfile()->updateOrCreate(
            ['user_id' => $coachMayaUser->id],
            [
                'certification' => 'ISSN Sports Nutrition Specialist',
                'gym_name' => 'Apex Performance Studio',
                'referral_code' => 'COACHMAYA-77',
            ]
        );

        $coachHendraInactive = User::updateOrCreate(
            ['email' => 'hendra.inactive@nutricoach.id'],
            [
                'name' => 'Hendra Wijaya',
                'password' => 'password',
                'role' => User::ROLE_COACH,
                'is_active' => false,
                'deactivated_at' => now()->subDays(10),
            ]
        );
        $coachHendraInactive->coachProfile()->updateOrCreate(
            ['user_id' => $coachHendraInactive->id],
            [
                'certification' => 'Certified Personal Trainer',
                'gym_name' => 'Fit Studio Kemang',
                'referral_code' => 'COACHHENDRA-00',
            ]
        );

        // 3. Seed Akun Atlet / Klien Binaan & Mandiri
        $budiUser = User::updateOrCreate(
            ['email' => 'budi@nutricoach.id'],
            [
                'name' => 'Budi Santoso',
                'password' => 'password',
                'role' => User::ROLE_CLIENT,
                'is_active' => true,
            ]
        );
        $budiProfile = $budiUser->clientProfile()->updateOrCreate(
            ['user_id' => $budiUser->id],
            [
                'coach_id' => $coachAndi->id,
                'coach_linked_at' => now()->subDays(30),
                'weight_kg' => 76.5,
                'height_cm' => 174.0,
                'goal' => 'cutting',
                'coach_note' => 'Pertahankan asupan kalori di kisaran 2.100 kkal. Tambahkan 1 porsi dada ayam atau whey protein di sore hari untuk memenuhi target 150g protein.',
                'coach_note_updated_at' => now()->subHours(3),
            ]
        );
        NutritionTarget::assignNewTarget($budiProfile, [
            'daily_calories' => 2100,
            'protein_g' => 150,
            'carbs_g' => 210,
            'fat_g' => 70,
        ], $coachAndi->id);

        $sitiUser = User::updateOrCreate(
            ['email' => 'siti@nutricoach.id'],
            [
                'name' => 'Siti Aminah',
                'password' => 'password',
                'role' => User::ROLE_CLIENT,
                'is_active' => true,
            ]
        );
        $sitiProfile = $sitiUser->clientProfile()->updateOrCreate(
            ['user_id' => $sitiUser->id],
            [
                'coach_id' => $coachAndi->id,
                'coach_linked_at' => now()->subDays(25),
                'weight_kg' => 58.0,
                'height_cm' => 162.0,
                'goal' => 'maintenance',
            ]
        );
        NutritionTarget::assignNewTarget($sitiProfile, [
            'daily_calories' => 1900,
            'protein_g' => 130,
            'carbs_g' => 200,
            'fat_g' => 60,
        ], $coachAndi->id);

        $rikoUser = User::updateOrCreate(
            ['email' => 'riko@nutricoach.id'],
            [
                'name' => 'Riko Pratama',
                'password' => 'password',
                'role' => User::ROLE_CLIENT,
                'is_active' => true,
            ]
        );
        $rikoProfile = $rikoUser->clientProfile()->updateOrCreate(
            ['user_id' => $rikoUser->id],
            [
                'coach_id' => $coachAndi->id,
                'coach_linked_at' => now()->subDays(20),
                'weight_kg' => 68.0,
                'height_cm' => 176.0,
                'goal' => 'bulking',
            ]
        );
        NutritionTarget::assignNewTarget($rikoProfile, [
            'daily_calories' => 2700,
            'protein_g' => 180,
            'carbs_g' => 320,
            'fat_g' => 75,
        ], $coachAndi->id);

        // Atlet mandiri (sudah lepas dari pelatih)
        $dewiUser = User::updateOrCreate(
            ['email' => 'dewi@nutricoach.id'],
            [
                'name' => 'Dewi Lestari',
                'password' => 'password',
                'role' => User::ROLE_CLIENT,
                'is_active' => true,
            ]
        );
        $dewiProfile = $dewiUser->clientProfile()->updateOrCreate(
            ['user_id' => $dewiUser->id],
            [
                'coach_id' => null,
                'coach_linked_at' => null,
                'weight_kg' => 60.0,
                'height_cm' => 165.0,
                'goal' => 'cutting',
            ]
        );
        NutritionTarget::assignNewTarget($dewiProfile, [
            'daily_calories' => 1750,
            'protein_g' => 120,
            'carbs_g' => 180,
            'fat_g' => 55,
        ], null);

        // Atlet binaan yang akunnya sudah non-aktif
        $dimasInactive = User::updateOrCreate(
            ['email' => 'dimas.inactive@nutricoach.id'],
            [
                'name' => 'Dimas Saputra',
                'password' => 'password',
                'role' => User::ROLE_CLIENT,
                'is_active' => false,
                'deactivated_at' => now()->subDays(5),
            ]
        );
        $dimasInactive->clientProfile()->updateOrCreate(
            ['user_id' => $dimasInactive->id],
            [
                'coach_id' => $coachAndi->id,
                'coach_linked_at' => now()->subDays(60),
                'weight_kg' => 82.0,
                'height_cm' => 178.0,
                'goal' => 'cutting',
            ]
        );

        // 4. Seed Histori Meal Logs 14 Hari untuk Budi Santoso & Siti Aminah
        $budiProfile->mealLogs()->delete();
        for ($i = 13; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i)->toDateString();
            $isLowProteinDay = ($i === 0 || $i === 4);

            MealLog::create([
                'client_id' => $budiProfile->id,
                'food_item_id' => $foods['local_rolled_oats']->id,
                'consumed_at' => $date,
                'meal_time' => MealLog::TIME_BREAKFAST,
                'serving_grams' => 80,
            ]);
            MealLog::create([
                'client_id' => $budiProfile->id,
                'food_item_id' => $foods['local_boiled_egg']->id,
                'consumed_at' => $date,
                'meal_time' => MealLog::TIME_BREAKFAST,
                'serving_grams' => 120,
            ]);
            MealLog::create([
                'client_id' => $budiProfile->id,
                'food_item_id' => $foods['local_brown_rice']->id,
                'consumed_at' => $date,
                'meal_time' => MealLog::TIME_LUNCH,
                'serving_grams' => 350,
            ]);
            MealLog::create([
                'client_id' => $budiProfile->id,
                'food_item_id' => $foods['local_chicken_breast_grilled']->id,
                'consumed_at' => $date,
                'meal_time' => MealLog::TIME_LUNCH,
                'serving_grams' => $isLowProteinDay ? 120 : 220,
            ]);
            MealLog::create([
                'client_id' => $budiProfile->id,
                'food_item_id' => $foods['local_grilled_salmon']->id,
                'consumed_at' => $date,
                'meal_time' => MealLog::TIME_DINNER,
                'serving_grams' => $isLowProteinDay ? 100 : 200,
            ]);
            MealLog::create([
                'client_id' => $budiProfile->id,
                'food_item_id' => $foods['local_white_rice']->id,
                'consumed_at' => $date,
                'meal_time' => MealLog::TIME_DINNER,
                'serving_grams' => 280,
            ]);
        }

        $sitiProfile->mealLogs()->delete();
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i)->toDateString();

            MealLog::create([
                'client_id' => $sitiProfile->id,
                'food_item_id' => $foods['local_rolled_oats']->id,
                'consumed_at' => $date,
                'meal_time' => MealLog::TIME_BREAKFAST,
                'serving_grams' => 100,
            ]);
            MealLog::create([
                'client_id' => $sitiProfile->id,
                'food_item_id' => $foods['local_brown_rice']->id,
                'consumed_at' => $date,
                'meal_time' => MealLog::TIME_LUNCH,
                'serving_grams' => 350,
            ]);
            MealLog::create([
                'client_id' => $sitiProfile->id,
                'food_item_id' => $foods['local_chicken_breast_grilled']->id,
                'consumed_at' => $date,
                'meal_time' => MealLog::TIME_LUNCH,
                'serving_grams' => 250,
            ]);
            MealLog::create([
                'client_id' => $sitiProfile->id,
                'food_item_id' => $foods['local_tempeh_grilled']->id,
                'consumed_at' => $date,
                'meal_time' => MealLog::TIME_DINNER,
                'serving_grams' => 220,
            ]);
            MealLog::create([
                'client_id' => $sitiProfile->id,
                'food_item_id' => $foods['local_banana_cavendish']->id,
                'consumed_at' => $date,
                'meal_time' => MealLog::TIME_SNACK,
                'serving_grams' => 300,
            ]);
        }

        // Seed log Riko Pratama (contoh kelebihan kalori hari ini untuk filter peringatan)
        $rikoProfile->mealLogs()->delete();
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i)->toDateString();
            $isOverCalorieDay = ($i === 0);

            MealLog::create([
                'client_id' => $rikoProfile->id,
                'food_item_id' => $foods['local_rolled_oats']->id,
                'consumed_at' => $date,
                'meal_time' => MealLog::TIME_BREAKFAST,
                'serving_grams' => 150,
            ]);
            MealLog::create([
                'client_id' => $rikoProfile->id,
                'food_item_id' => $foods['local_white_rice']->id,
                'consumed_at' => $date,
                'meal_time' => MealLog::TIME_LUNCH,
                'serving_grams' => $isOverCalorieDay ? 550 : 420,
            ]);
            MealLog::create([
                'client_id' => $rikoProfile->id,
                'food_item_id' => $foods['local_chicken_breast_fried']->id,
                'consumed_at' => $date,
                'meal_time' => MealLog::TIME_LUNCH,
                'serving_grams' => $isOverCalorieDay ? 350 : 250,
            ]);
            MealLog::create([
                'client_id' => $rikoProfile->id,
                'food_item_id' => $foods['local_white_rice']->id,
                'consumed_at' => $date,
                'meal_time' => MealLog::TIME_DINNER,
                'serving_grams' => 400,
            ]);
            MealLog::create([
                'client_id' => $rikoProfile->id,
                'food_item_id' => $foods['local_grilled_salmon']->id,
                'consumed_at' => $date,
                'meal_time' => MealLog::TIME_DINNER,
                'serving_grams' => 280,
            ]);
        }
    }
}
