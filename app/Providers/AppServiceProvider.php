<?php

namespace App\Providers;

use App\Models\Voter;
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
        RateLimiter::for('login', function (Request $request) {
            $field = $request->has('email') ? 'email' : 'identity_number';
            $key = $field === 'email' ? Str::lower($request->string('email')) : (string) Voter::normalizeIdentity($request->string('identity_number'));
            $reject = fn (string $wait) => fn () => back()->withInput($request->only($field))
                ->withErrors([$field => "Terlalu banyak percobaan. Tunggu {$wait}, lalu coba lagi."]);

            return [
                // dihitung per nomor, karena satu ruangan pemilih bisa memakai IP yang sama
                Limit::perMinute(5)->by("menit|{$key}|" . $request->ip())->response($reject('satu menit')),
                // tetap berlaku walau penebak berganti-ganti IP
                Limit::perMinutes(15, 20)->by("nomor|{$key}")->response($reject('15 menit')),
            ];
        });
    }
}
