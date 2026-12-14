<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('api-login', function (Request $request): Limit {
            $identifier = Str::lower((string) (
                $request->input('login')
                ?? $request->input('email')
                ?? $request->input('username')
                ?? 'guest'
            ));

            return Limit::perMinute((int) config('api.login_rate_limit', 5))
                ->by($identifier.'|'.$request->ip());
        });
    }
}
