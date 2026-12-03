<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('workout_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('training_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('training_day_id')->nullable()->constrained()->nullOnDelete();
            $table->string('plan_name', 150)->nullable();
            $table->string('day_name', 150)->nullable();
            $table->uuid('client_request_id');
            $table->timestampTz('started_at');
            $table->timestampTz('ended_at')->nullable();
            $table->string('status', 20)->default('in_progress');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'client_request_id']);
            $table->index(['user_id', 'status', 'started_at']);
        });

        Schema::create('workout_exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('client_request_id')->nullable();
            $table->unsignedSmallInteger('position');
            $table->string('name', 150);
            $table->string('primary_muscle_group', 50);
            $table->string('equipment', 50);
            $table->text('instructions')->nullable();
            $table->unsignedSmallInteger('planned_sets')->nullable();
            $table->unsignedSmallInteger('planned_reps_min')->nullable();
            $table->unsignedSmallInteger('planned_reps_max')->nullable();
            $table->decimal('planned_load_kg', 9, 2)->nullable();
            $table->string('planned_effort_type', 10)->nullable();
            $table->decimal('planned_effort', 4, 1)->nullable();
            $table->unsignedInteger('planned_rest_seconds')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['workout_session_id', 'position']);
            $table->unique(['workout_session_id', 'client_request_id']);
        });

        Schema::create('workout_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_exercise_id')->constrained()->cascadeOnDelete();
            $table->uuid('client_request_id')->nullable();
            $table->unsignedSmallInteger('position');
            $table->string('set_type', 20)->default('working');
            $table->decimal('load_kg', 9, 2)->nullable();
            $table->unsignedSmallInteger('repetitions')->nullable();
            $table->string('effort_type', 10)->nullable();
            $table->decimal('effort_value', 4, 1)->nullable();
            $table->unsignedInteger('rest_seconds')->nullable();
            $table->boolean('is_completed')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['workout_exercise_id', 'position']);
            $table->unique(['workout_exercise_id', 'client_request_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workout_sets');
        Schema::dropIfExists('workout_exercises');
        Schema::dropIfExists('workout_sessions');
    }
};
