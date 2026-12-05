<?php

namespace App\Providers;

use App\View\Composers\SidebarBadgeComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Menyediakan pengguna aktif beserta perannya ke seluruh view
        // agar navigasi dan otorisasi tampilan konsisten di semua halaman.
        View::composer('*', function ($view): void {
            $view->with('pengguna', auth()->user()?->loadMissing('peran'));
        });

        // Menyediakan hitungan badge sidebar secara terarah hanya saat komponen sidebar dirender.
        View::composer('components.sidebar', SidebarBadgeComposer::class);
    }
}
