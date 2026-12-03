<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('meal_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'name']);
        });

        Schema::create('meal_template_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meal_template_id')->constrained()->cascadeOnDelete();
            $table->foreignId('food_id')->constrained('foods')->restrictOnDelete();
            $table->foreignId('food_serving_id')->nullable()->constrained('food_servings')->nullOnDelete();
            $table->decimal('grams', 10, 3);
            $table->unsignedSmallInteger('position');
            $table->timestamps();

            $table->unique(['meal_template_id', 'position']);
            $table->index(['meal_template_id', 'food_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meal_template_items');
        Schema::dropIfExists('meal_templates');
    }
};
