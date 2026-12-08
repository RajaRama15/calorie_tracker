<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('food_items', function (Blueprint $table) {
            $table->id();
            $table->string('external_api_id')->nullable()->unique();
            $table->string('name')->index();
            $table->decimal('kcal_per_100g', 7, 2);
            $table->decimal('protein_per_100g', 6, 2);
            $table->decimal('carbs_per_100g', 6, 2);
            $table->decimal('fat_per_100g', 6, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_items');
    }
};
