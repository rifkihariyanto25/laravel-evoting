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
        // dihitung per email, karena satu ruangan pemilih bisa memakai IP yang sama
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)
            ->by(Str::lower($request->string('email')) . '|' . $request->ip())
            ->response(fn () => back()->withInput($request->only('email'))->withErrors(['email' => 'Terlalu banyak percobaan. Tunggu satu menit, lalu coba lagi.'])));
    }
}
