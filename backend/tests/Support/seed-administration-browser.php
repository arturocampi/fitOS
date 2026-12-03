<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$project = $argv[1] ?? '';
if (getenv('FITOS_AUDIT_FIXTURES') !== '1' || ! in_array($project, ['desktop', 'mobile'], true)) {
    fwrite(STDERR, "Se exige el entorno audit y el proyecto desktop o mobile.\n");
    exit(1);
}
$email = 'admin-'.$project.'@example.test';
if (User::where('email', $email)->exists()) {
    fwrite(STDERR, "Reinicia el entorno audit antes de preparar estas cuentas de prueba.\n");
    exit(1);
}
$user = User::create(['name' => 'Administrador '.$project, 'email' => $email, 'password' => 'Password12345']);
$user->profile()->create([]);
if (Artisan::call('fitos:make-admin', ['email' => $email]) !== 0) {
    fwrite(STDERR, Artisan::output());
    exit(1);
}
echo "Cuenta sintética de administración preparada mediante el comando local.\n";
