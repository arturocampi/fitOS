<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('fitos:make-admin {email : Correo de una cuenta existente}', function () {
    $email = mb_strtolower(trim($this->argument('email')));
    $user = \App\Models\User::whereRaw('LOWER(email) = ?', [$email])->first();
    if (! $user || ! $user->is_active) {
        $this->error('La cuenta debe existir y estar activa. No se ha cambiado ningún permiso.');

        return 1;
    }
    app(\App\Services\AdministrationService::class)->updateUser(null, $user->id, ['role' => 'admin']);
    $this->info('La cuenta ya tiene permisos de administrador. Recarga FitOS para acceder al panel.');

    return 0;
})->purpose('Asignar permisos de administrador a una cuenta existente desde la consola local');
