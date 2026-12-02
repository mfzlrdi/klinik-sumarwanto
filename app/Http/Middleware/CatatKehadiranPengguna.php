<?php

namespace App\Http\Middleware;

use App\Services\LayananPresence;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Menandai pengguna terautentikasi sebagai aktif pada setiap request web.
 * Penulisan database di dalam layanan sudah dibatasi satu kali per menit,
 * sehingga middleware ini tetap ringan. Endpoint presence tetap aman karena
 * hanya menyentuh cache + satu kolom, tanpa mencatat apa pun ke log aktivitas.
 */
class CatatKehadiranPengguna
{
    public function __construct(private LayananPresence $presence) {}

    public function handle(Request $request, Closure $next): Response
    {
        $pengguna = $request->user();

        if ($pengguna !== null) {
            try {
                $this->presence->tandaiAktif($pengguna);
            } catch (Throwable $exception) {
                // Presence bersifat pelengkap; jangan pernah menggagalkan request pengguna.
                report($exception);
            }
        }

        return $next($request);
    }
}
