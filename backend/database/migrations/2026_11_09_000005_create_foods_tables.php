<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('foods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('brand', 150)->nullable();
            $table->decimal('energy_kcal', 10, 2)->nullable();
            $table->decimal('protein_g', 10, 3)->nullable();
            $table->decimal('carbohydrates_g', 10, 3)->nullable();
            $table->decimal('fat_g', 10, 3)->nullable();
            $table->decimal('fiber_g', 10, 3)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'name']);
            $table->index(['user_id', 'brand']);
        });

        Schema::create('food_servings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_id')->constrained('foods')->cascadeOnDelete();
            $table->string('name', 100);
            $table->decimal('grams', 10, 3);
            $table->timestamps();

            $table->unique(['food_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_servings');
        Schema::dropIfExists('foods');
    }
};
