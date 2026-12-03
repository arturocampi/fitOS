<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->decimal('height_cm', 6, 2)->nullable();
            $t->string('timezone')->default('Europe/Madrid');
            $t->string('unit_system')->default('metric');
            $t->timestamps();
        });
        Schema::create('body_measurements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->timestampTz('measured_at');
            foreach (['weight_kg', 'body_fat_percent', 'fat_mass_kg', 'skeletal_muscle_kg', 'lean_mass_kg', 'body_water_kg', 'basal_metabolic_rate_kcal', 'visceral_fat_level', 'waist_cm', 'chest_cm', 'arm_cm', 'thigh_cm'] as $key) {
                $t->decimal($key, 9, 2)->nullable();
            }
            $t->text('notes')->nullable();
            $t->string('source_type')->default('manual');
            $t->timestamps();
            $t->index(['user_id', 'measured_at']);
        });
        Schema::create('goals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('title', 150);
            $t->string('metric_key');
            $t->decimal('start_value', 9, 2);
            $t->decimal('target_value', 9, 2);
            $t->date('start_date');
            $t->date('target_date')->nullable();
            $t->string('status')->default('active');
            $t->timestamps();
            $t->index(['user_id', 'status']);
        });
        Schema::create('measurement_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('body_measurement_id')->nullable()->constrained()->nullOnDelete();
            $t->string('original_name');
            $t->string('storage_path');
            $t->string('mime_type');
            $t->unsignedBigInteger('size_bytes');
            $t->char('sha256', 64);
            $t->string('status')->default('review_required');
            $t->timestamps();
            $t->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('measurement_documents');
        Schema::dropIfExists('goals');
        Schema::dropIfExists('body_measurements');
        Schema::dropIfExists('user_profiles');
    }
};
