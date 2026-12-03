<?php

namespace App\Http\Controllers;

use App\Models\LanggananPush;
use App\Services\WebPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class WebPushController extends Controller
{
    public function __construct(private WebPushService $webPush) {}

    public function konfigurasi(Request $request): JsonResponse
    {
        $pengguna = $request->user();

        return response()->json([
            'aktif' => $this->webPush->siapDigunakan(),
            'public_key' => $this->webPush->kunciPublik(),
            'jumlah_perangkat' => $pengguna->langgananPush()->count(),
        ]);
    }

    public function simpan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url', 'max:2048'],
            'keys' => ['required', 'array'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'contentEncoding' => ['nullable', 'string', 'in:aes128gcm,aesgcm'],
        ]);

        $pengguna = $request->user();
        $endpoint = trim($data['endpoint']);
        $hash = LanggananPush::hashEndpoint($endpoint);

        // Satu endpoint browser hanya terikat pada 1 akun aktif terakhir (privasi perangkat klinik bersama).
        LanggananPush::query()->updateOrCreate(
            ['endpoint_hash' => $hash],
            [
                'id_pengguna' => $pengguna->id_pengguna,
                'endpoint' => $endpoint,
                'public_key' => $data['keys']['p256dh'],
                'auth_token' => $data['keys']['auth'],
                'content_encoding' => $data['contentEncoding'] ?? 'aes128gcm',
                'perangkat' => Str::limit((string) $request->userAgent(), 255, ''),
            ],
        );

        return response()->json([
            'tersimpan' => true,
            'jumlah_perangkat' => $pengguna->langgananPush()->count(),
        ]);
    }

    public function hapus(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:2048'],
        ]);

        $pengguna = $request->user();
        $hash = LanggananPush::hashEndpoint($data['endpoint']);

        $terhapus = LanggananPush::query()
            ->where('endpoint_hash', $hash)
            ->where('id_pengguna', $pengguna->id_pengguna)
            ->delete() > 0;

        return response()->json([
            'terhapus' => $terhapus,
            'jumlah_perangkat' => $pengguna->langgananPush()->count(),
        ]);
    }

    public function uji(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['nullable', 'string', 'max:2048'],
        ]);

        $pengguna = $request->user();
        $endpointHash = ! empty($data['endpoint'])
            ? LanggananPush::hashEndpoint($data['endpoint'])
            : null;

        $timestamp = now()->valueOf();
        $hasil = $this->webPush->kirimKePengguna(
            $pengguna->id_pengguna,
            [
                'id_notifikasi' => 'uji-'.$timestamp,
                'judul' => 'Uji Notifikasi Desktop',
                'pesan' => 'Praktik Dokter dr. Sumarwanto: Web Push aktif di semua kondisi tab (termasuk saat tab ditutup).',
                'url' => route('notifikasi.index'),
                'jenis' => 'uji',
                'tag' => 'klinik-uji-'.$timestamp,
                'ikon' => '/images/ikon-notifikasi.png',
                'badge' => '/images/ikon-notifikasi.png',
                'dikirim_pada' => now()->toIso8601String(),
            ],
            $endpointHash,
        );

        $berhasil = $hasil['terkirim'] > 0;
        $pesan = $berhasil
            ? 'Notifikasi Web Push terkirim dari server ke browser ini.'
            : ($hasil['pesan'] ?: 'Tidak ada perangkat aktif yang berhasil menerima Web Push.');

        return response()->json([
            'berhasil' => $berhasil,
            'terkirim' => $hasil['terkirim'],
            'gagal' => $hasil['gagal'],
            'kedaluwarsa' => $hasil['kedaluwarsa'],
            'pesan' => $pesan,
        ], $berhasil ? 200 : 422);
    }
}
