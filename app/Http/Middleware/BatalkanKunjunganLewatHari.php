<?php

namespace App\Http\Middleware;

use App\Services\KunjunganAutoCancelService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BatalkanKunjunganLewatHari
{
    public function __construct(private KunjunganAutoCancelService $autoCancel) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->harusDiperiksa($request)) {
            $this->autoCancel->jalankanJikaPerlu();
        }

        return $next($request);
    }

    private function harusDiperiksa(Request $request): bool
    {
        if (! $request->isMethod('GET')) {
            return false;
        }

        $namaRute = $request->route()?->getName();

        if ($namaRute === null) {
            return false;
        }

        return in_array($namaRute, [
            'dashboard',
            'kunjungan.index',
            'kunjungan.create',
            'kunjungan.show',
            'pasien.show',
            'pemeriksaan.show',
            'antrean.monitor',
            'antrean.monitor.data',
            'laporan.index',
            'laporan.cetak',
            'analitik.index',
            'catatan-aktivitas.index',
        ], true);
    }
}
