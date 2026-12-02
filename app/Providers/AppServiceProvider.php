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
    }

    public function boot(): void
    {
        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('miner-pool-update', function (Request $request) {
            return [
                Limit::perMinute(5)->by('pool-user:'.$request->user()?->id),
                Limit::perMinute(20)->by('pool-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('miner-create', function (Request $request) {
            return Limit::perMinute(10)->by('miner-create:'.$request->user()?->id);
        });

        RateLimiter::for('two-factor-toggle', function (Request $request) {
            return Limit::perMinute(5)->by('two-factor-toggle:'.$request->user()?->id);
        });

        RateLimiter::for('profile-photo', function (Request $request) {
            return Limit::perMinute(5)->by('profile-photo:'.$request->user()?->id);
        });
    }
}
