<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// CLI-only verification against the explicitly named disposable audit database.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$driver = config('database.default');
$database = config('database.connections.'.$driver.'.database');
if (! $app->environment('testing') || ! (($driver === 'pgsql' && $database === 'fitos_phase2_audit') || ($driver === 'sqlite' && $database === ':memory:'))) {
    fwrite(STDERR, "Se exige SQLite en memoria o PostgreSQL fitos_phase2_audit, con APP_ENV=testing.\n");
    exit(1);
}

try {
    if (Artisan::call('migrate', ['--force' => true]) !== 0) {
        throw new RuntimeException(Artisan::output());
    }
    $count = DB::table('migrations')->count();
    for ($remaining = $count; $remaining > 0; $remaining--) {
        if (Artisan::call('migrate:rollback', ['--step' => 1, '--force' => true]) !== 0 || DB::table('migrations')->count() !== $remaining - 1) {
            throw new RuntimeException('Rollback incorrecto: '.Artisan::output());
        }
    }
    if (Schema::hasTable('users')) {
        throw new RuntimeException('El rollback completo debe retirar las tablas de aplicación.');
    }
    if (Artisan::call('migrate', ['--force' => true]) !== 0 || DB::table('migrations')->count() !== $count || ! Schema::hasTable('sleep_logs')) {
        throw new RuntimeException('Reaplicación incorrecta: '.Artisan::output());
    }
    echo json_encode(['driver' => $driver, 'migrations' => $count, 'individual_rollbacks' => $count, 'reapplied' => true], JSON_THROW_ON_ERROR).PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage().PHP_EOL);
    exit(1);
}
