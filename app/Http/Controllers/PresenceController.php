<?php

namespace App\Http\Controllers;

use App\Services\LayananPresence;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoint presence: heartbeat untuk semua pengguna terautentikasi dan
 * polling status tim praktik khusus administrator.
 *
 * Kedua endpoint sengaja tidak memanggil CatatanAktivitas dan nama rutenya
 * dikecualikan dari riwayat breadcrumb agar log sistem tetap bersih.
 */
class PresenceController extends Controller
{
    public function __construct(private LayananPresence $presence) {}

    /**
     * Denyut berkala dari browser pengguna yang sedang login.
     */
    public function heartbeat(Request $request): JsonResponse
    {
        $this->presence->tandaiAktif($request->user());

        return response()->json([
            'ok' => true,
            'diperbarui_pada' => now()->toIso8601String(),
        ]);
    }

    /**
     * Daftar seluruh petugas terdaftar beserta status online/offline terbaru.
     */
    public function timPraktik(Request $request): JsonResponse
    {
        abort_unless($request->user()?->memilikiPeran('administrator'), 403);

        return response()
            ->json($this->presence->ringkasTimPraktik())
            ->header('Cache-Control', 'no-store, max-age=0');
    }
}
