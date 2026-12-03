<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/up', fn () => response()->json(['status' => 'ok']));

Route::prefix('api/v1')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware(['guest', 'throttle:auth'])->name('register');
    Route::post('login', [AuthController::class, 'login'])->middleware(['guest', 'throttle:auth'])->name('login');
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
});
