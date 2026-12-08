<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meal_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('client_profiles')->cascadeOnDelete();
            $table->foreignId('food_item_id')->constrained('food_items')->restrictOnDelete();
            $table->date('consumed_at')->index();
            $table->enum('meal_time', ['breakfast', 'lunch', 'dinner', 'snack']);
            $table->decimal('serving_grams', 7, 2);
            $table->decimal('logged_kcal', 7, 2);
            $table->decimal('logged_protein_g', 6, 2);
            $table->decimal('logged_carbs_g', 6, 2);
            $table->decimal('logged_fat_g', 6, 2);
            $table->timestamps();

            $table->index(['client_id', 'consumed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meal_logs');
    }
};
