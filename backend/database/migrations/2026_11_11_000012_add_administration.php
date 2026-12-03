<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 16)->default('user');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('admin_version')->default(0);
            $table->index(['role', 'is_active']);
        });
        Schema::table('user_profiles', function (Blueprint $table) {
            // Existing theme selections are preserved. New registrations follow the site.
            $table->boolean('uses_site_theme')->default(false);
        });
        Schema::create('site_settings', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->string('default_theme', 5)->default('dark');
            $table->unsignedInteger('version')->default(0);
            $table->timestamps();
        });
        DB::table('site_settings')->insert(['id' => 1, 'default_theme' => 'dark', 'version' => 0, 'created_at' => now(), 'updated_at' => now()]);
        Schema::create('admin_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name', 100);
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('target_name', 100);
            $table->string('action', 40)->index();
            $table->json('changes');
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_audit_logs');
        Schema::dropIfExists('site_settings');
        Schema::table('user_profiles', fn (Blueprint $table) => $table->dropColumn('uses_site_theme'));
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role', 'is_active']);
            $table->dropColumn(['role', 'is_active', 'admin_version']);
        });
    }
};
