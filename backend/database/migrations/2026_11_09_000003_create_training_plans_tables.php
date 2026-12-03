<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('training_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamps();
            $table->unique(['user_id', 'name']);
            $table->index(['user_id', 'status', 'name']);
        });

        Schema::create('training_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_plan_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->unsignedSmallInteger('position');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['training_plan_id', 'position']);
        });

        Schema::create('planned_exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_day_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('position');
            $table->unsignedSmallInteger('target_sets');
            $table->unsignedSmallInteger('target_reps_min');
            $table->unsignedSmallInteger('target_reps_max');
            $table->decimal('target_load_kg', 9, 2)->nullable();
            $table->string('effort_type', 10)->nullable();
            $table->decimal('target_effort', 4, 1)->nullable();
            $table->unsignedInteger('rest_seconds')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['training_day_id', 'position']);
            $table->index(['training_day_id', 'exercise_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planned_exercises');
        Schema::dropIfExists('training_days');
        Schema::dropIfExists('training_plans');
    }
};
