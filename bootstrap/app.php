<?php

use App\Http\Middleware\BagikanPengaturanSistem;
use App\Http\Middleware\BatalkanKunjunganLewatHari;
use App\Http\Middleware\CatatKehadiranPengguna;
use App\Http\Middleware\PeriksaPeran;
use App\Http\Middleware\RekamRiwayatBreadcrumb;
use App\Http\Middleware\TambahkanHeaderKeamanan;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            RateLimiter::for('login', fn (Request $request): Limit => Limit::perMinute(10)->by($request->ip()));
            RateLimiter::for('profil', fn (Request $request): Limit => Limit::perMinute(20)->by($request->user()?->id_pengguna ?? $request->ip()));

            // Heartbeat presence tiap ~40 detik; batas longgar agar aman saat banyak tab terbuka.
            RateLimiter::for('presence', fn (Request $request): Limit => Limit::perMinute(60)->by($request->user()?->id_pengguna ?? $request->ip()));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['role' => PeriksaPeran::class]);
        $middleware->web(
            prepend: [
                BatalkanKunjunganLewatHari::class,
            ],
            append: [
                BagikanPengaturanSistem::class,
                CatatKehadiranPengguna::class,
                RekamRiwayatBreadcrumb::class,
                TambahkanHeaderKeamanan::class,
            ],
        );

        // Penanda mode "peek" sidebar dibaca server-side agar state sudah benar
        // pada paint pertama (tidak bergantung pada JavaScript saat pindah halaman).
        $middleware->encryptCookies(except: ['sidebar_peek']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
