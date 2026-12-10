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
        // Batasi percobaan login per kombinasi username + IP, bukan per IP saja,
        // agar beberapa responden di jaringan/NAT yang sama tidak saling mengunci.
        RateLimiter::for('login', function (Request $request) {
            $username = Str::lower(trim((string) $request->input('username')));

            return Limit::perMinute(5)->by($username . '|' . $request->ip());
        });

        // Batasi percobaan verifikasi pemulihan kata sandi dengan pola yang sama.
        RateLimiter::for('reset-password', function (Request $request) {
            $username = Str::lower(trim((string) $request->input('username')));

            return Limit::perMinute(5)->by($username . '|' . $request->ip());
        });
    }
}
