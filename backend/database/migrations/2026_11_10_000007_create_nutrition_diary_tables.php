<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('nutrition_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->decimal('energy_kcal', 10, 2)->nullable();
            $table->decimal('protein_g', 10, 3)->nullable();
            $table->decimal('carbohydrates_g', 10, 3)->nullable();
            $table->decimal('fat_g', 10, 3)->nullable();
            $table->decimal('fiber_g', 10, 3)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'starts_on', 'ends_on']);
        });

        Schema::create('food_intakes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('meal_template_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('client_request_id');
            $table->timestampTz('consumed_at');
            $table->string('meal_type', 20);
            $table->string('name', 150)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'client_request_id']);
            $table->index(['user_id', 'consumed_at']);
        });

        Schema::create('food_intake_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_intake_id')->constrained()->cascadeOnDelete();
            $table->foreignId('food_id')->nullable()->constrained('foods')->nullOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('name_snapshot', 150);
            $table->string('brand_snapshot', 150)->nullable();
            $table->decimal('grams', 10, 3);
            $table->decimal('energy_kcal_per_100g', 10, 2)->nullable();
            $table->decimal('protein_g_per_100g', 10, 3)->nullable();
            $table->decimal('carbohydrates_g_per_100g', 10, 3)->nullable();
            $table->decimal('fat_g_per_100g', 10, 3)->nullable();
            $table->decimal('fiber_g_per_100g', 10, 3)->nullable();
            $table->timestamps();

            $table->unique(['food_intake_id', 'position']);
            $table->index(['food_intake_id', 'food_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_intake_items');
        Schema::dropIfExists('food_intakes');
        Schema::dropIfExists('nutrition_targets');
    }
};
