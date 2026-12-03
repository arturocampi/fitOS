<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';

$unpooledUrl = getenv('DATABASE_URL_UNPOOLED');

if (is_string($unpooledUrl) && $unpooledUrl !== '') {
    putenv('DB_URL='.$unpooledUrl);
    $_ENV['DB_URL'] = $unpooledUrl;
    $_SERVER['DB_URL'] = $unpooledUrl;
}

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$connection = DB::connection();
$lockConnection = null;

if ($connection->getDriverName() === 'pgsql') {
    $lockConnection = $connection->getPdo();
    $lockConnection->query('SELECT pg_advisory_lock(824713, 1)');
}

try {
    $exitCode = Artisan::call('migrate', ['--force' => true]);
    echo Artisan::output();
} finally {
    if ($lockConnection !== null) {
        $lockConnection->query('SELECT pg_advisory_unlock(824713, 1)');
    }
}

exit($exitCode);
