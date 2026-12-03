<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('daily_step_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('logged_on');
            $table->unsignedInteger('steps');
            $table->string('source_type', 20)->default('manual');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'logged_on']);
        });
        Schema::create('cardio_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('client_request_id');
            $table->string('activity_type', 30);
            $table->timestampTz('started_at');
            $table->unsignedInteger('duration_seconds');
            $table->decimal('distance_km', 9, 3)->nullable();
            $table->unsignedSmallInteger('average_heart_rate')->nullable();
            $table->unsignedSmallInteger('maximum_heart_rate')->nullable();
            $table->string('source_type', 20)->default('manual');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'client_request_id']);
            $table->index(['user_id', 'started_at']);
        });
        Schema::create('sleep_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('client_request_id');
            $table->timestampTz('started_at');
            $table->timestampTz('ended_at');
            $table->unsignedSmallInteger('quality')->nullable();
            $table->string('source_type', 20)->default('manual');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'client_request_id']);
            $table->index(['user_id', 'ended_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sleep_logs');
        Schema::dropIfExists('cardio_sessions');
        Schema::dropIfExists('daily_step_logs');
    }
};
