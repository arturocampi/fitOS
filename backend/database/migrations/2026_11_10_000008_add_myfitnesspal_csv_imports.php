<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('body_measurements', function (Blueprint $table) {
            $table->date('measured_on')->nullable();
            $table->string('mfp_import_key', 64)->nullable();
            $table->unique(['user_id', 'mfp_import_key']);
            $table->index(['user_id', 'measured_on']);
        });

        Schema::create('nutrition_meal_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('consumed_on');
            $table->string('meal_name', 150);
            $table->string('meal_type', 20);
            $table->string('source_key', 64);
            $table->decimal('energy_kcal', 10, 2)->nullable();
            foreach (['protein_g', 'carbohydrates_g', 'fat_g', 'fiber_g'] as $field) {
                $table->decimal($field, 10, 3)->nullable();
            }
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'source_key']);
            $table->index(['user_id', 'consumed_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nutrition_meal_summaries');
        Schema::table('body_measurements', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'mfp_import_key']);
            $table->dropIndex(['user_id', 'measured_on']);
            $table->dropColumn(['measured_on', 'mfp_import_key']);
        });
    }
};
