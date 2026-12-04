<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(\App\Contracts\MeasurementExtractionService::class, \App\Services\ArboleafPdfExtractionService::class);
    }

    public function boot(): void
    {
        RateLimiter::for('auth', function (Request $request) {
            $scope = $request->route()?->getName() ?? 'auth';
            $email = mb_strtolower(is_string($request->input('email')) ? $request->input('email') : '');

            return [
                Limit::perMinute(20)->by($scope.'|'.$request->ip()),
                Limit::perMinute(5)->by($scope.'|'.$email.'|'.$request->ip()),
            ];
        });
        RateLimiter::for('uploads', fn (Request $r) => Limit::perMinute(10)->by($r->user()->id));
        RateLimiter::for('account', fn (Request $r) => Limit::perMinute(5)->by('account|'.$r->user()->id));
        RateLimiter::for('extractions', fn (Request $r) => Limit::perMinute(3)->by('extraction|'.$r->user()->id));
        RateLimiter::for('reports', fn (Request $r) => Limit::perMinute(10)->by('reports|'.$r->user()->id));
    }
}
