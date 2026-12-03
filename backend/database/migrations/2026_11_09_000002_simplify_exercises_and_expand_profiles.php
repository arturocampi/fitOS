<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'station_zone']);
            $table->dropColumn(['secondary_muscle_groups', 'station_zone']);
        });

        Schema::table('user_profiles', function (Blueprint $table) {
            $table->date('birth_date')->nullable()->after('height_cm');
            $table->string('sex_at_birth', 30)->nullable()->after('birth_date');
        });
    }

    public function down(): void
    {
        Schema::table('user_profiles', function (Blueprint $table) {
            $table->dropColumn(['birth_date', 'sex_at_birth']);
        });

        Schema::table('exercises', function (Blueprint $table) {
            $table->json('secondary_muscle_groups')->nullable()->after('primary_muscle_group');
            $table->string('station_zone', 50)->default('other')->after('equipment');
            $table->index(['user_id', 'station_zone']);
        });
    }
};
