<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('primary_muscle_group', 50);
            $table->json('secondary_muscle_groups')->nullable();
            $table->string('equipment', 50);
            $table->string('station_zone', 50);
            $table->text('instructions')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'name']);
            $table->index(['user_id', 'is_active', 'name']);
            $table->index(['user_id', 'primary_muscle_group']);
            $table->index(['user_id', 'equipment']);
            $table->index(['user_id', 'station_zone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exercises');
    }
};
