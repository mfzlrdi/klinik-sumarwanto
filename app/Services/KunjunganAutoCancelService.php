<?php

namespace App\Services;

use App\Enums\JenisAktivitas;
use App\Enums\StatusKunjungan;
use App\Models\CatatanAktivitas;
use App\Models\Kunjungan;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class KunjunganAutoCancelService
{
    public const ALASAN_OTOMATIS = 'Dibatalkan otomatis oleh sistem karena melewati tanggal kunjungan.';

    private const PREFIX_CACHE = 'kunjungan:auto_cancel:';

    /**
     * Menjalankan pembersihan otomatis maksimal sekali per tanggal operasional
     * menggunakan penanda cache agar tidak membebani database di setiap request.
     */
    public function jalankanJikaPerlu(): int
    {
        $tanggalHariIni = today()->toDateString();
        $kunciCache = self::PREFIX_CACHE.$tanggalHariIni;

        if (Cache::has($kunciCache)) {
            return 0;
        }

        $jumlah = Cache::lock($kunciCache.':lock', 10)->get(function () use ($kunciCache): int {
            if (Cache::has($kunciCache)) {
                return 0;
            }

            $dibatalkan = $this->jalankan();

            Cache::put($kunciCache, now()->toIso8601String(), now()->endOfDay()->addMinutes(5));

            return $dibatalkan;
        });

        return is_int($jumlah) ? $jumlah : 0;
    }

    /**
     * Membatalkan seluruh kunjungan berstatus "menunggu" atau "dipanggil"
     * yang tanggal kunjungannya sudah melewati tanggal acuan (bawaan: hari ini).
     * Kunjungan berstatus "sedang_konsultasi" dan "selesai" tetap dipertahankan.
     */
    public function jalankan(?CarbonInterface $tanggalAcuan = null): int
    {
        $batas = ($tanggalAcuan ? Carbon::instance($tanggalAcuan) : today())->toDateString();
        $statusTarget = [
            StatusKunjungan::Menunggu->value,
            StatusKunjungan::Dipanggil->value,
        ];

        $kandidat = Kunjungan::query()
            ->whereDate('tanggal_kunjungan', '<', $batas)
            ->whereIn('status_kunjungan', $statusTarget)
            ->get(['id_kunjungan', 'tanggal_kunjungan', 'status_kunjungan', 'catatan_administratif']);

        if ($kandidat->isEmpty()) {
            return 0;
        }

        $waktuSekarang = now();
        $alamatIp = app()->runningInConsole() ? null : request()?->ip();

        $totalDibatalkan = DB::transaction(function () use ($kandidat, $statusTarget, $waktuSekarang, $alamatIp): int {
            $idTanpaCatatan = $kandidat
                ->filter(fn (Kunjungan $item): bool => trim((string) $item->catatan_administratif) === '')
                ->pluck('id_kunjungan')
                ->all();

            $denganCatatan = $kandidat
                ->filter(fn (Kunjungan $item): bool => trim((string) $item->catatan_administratif) !== '');

            $jumlahTerubah = 0;

            if ($idTanpaCatatan !== []) {
                $jumlahTerubah += Kunjungan::query()
                    ->whereIn('id_kunjungan', $idTanpaCatatan)
                    ->whereIn('status_kunjungan', $statusTarget)
                    ->update([
                        'status_kunjungan' => StatusKunjungan::Dibatalkan->value,
                        'catatan_administratif' => self::ALASAN_OTOMATIS,
                        'diperbarui_pada' => $waktuSekarang,
                    ]);
            }

            foreach ($denganCatatan as $item) {
                $catatanLama = trim((string) $item->catatan_administratif);
                $catatanBaru = str_contains($catatanLama, self::ALASAN_OTOMATIS)
                    ? $catatanLama
                    : $catatanLama."\n".self::ALASAN_OTOMATIS;

                $jumlahTerubah += Kunjungan::query()
                    ->where('id_kunjungan', $item->id_kunjungan)
                    ->whereIn('status_kunjungan', $statusTarget)
                    ->update([
                        'status_kunjungan' => StatusKunjungan::Dibatalkan->value,
                        'catatan_administratif' => $catatanBaru,
                        'diperbarui_pada' => $waktuSekarang,
                    ]);
            }

            if ($jumlahTerubah === 0) {
                return 0;
            }

            $barisLog = $kandidat->map(fn (Kunjungan $item): array => [
                'id_pengguna' => null,
                'jenis_aktivitas' => JenisAktivitas::Pembatalan->value,
                'nama_entitas' => 'kunjungan',
                'id_data_terkait' => $item->id_kunjungan,
                'ringkasan_perubahan' => json_encode([
                    'otomatis' => true,
                    'dari' => $item->status_kunjungan?->value,
                    'ke' => StatusKunjungan::Dibatalkan->value,
                    'tanggal_kunjungan' => $item->tanggal_kunjungan?->format('Y-m-d'),
                    'alasan' => self::ALASAN_OTOMATIS,
                ], JSON_UNESCAPED_UNICODE),
                'alamat_ip' => $alamatIp,
                'dibuat_pada' => $waktuSekarang,
            ])->all();

            CatatanAktivitas::query()->insert($barisLog);

            return $jumlahTerubah;
        });

        if ($tanggalAcuan === null || $batas === today()->toDateString()) {
            Cache::put(self::PREFIX_CACHE.today()->toDateString(), now()->toIso8601String(), now()->endOfDay()->addMinutes(5));
        }

        return $totalDibatalkan;
    }

    /**
     * Menghapus penanda cache hari ini (berguna untuk pengujian atau pemicuan ulang).
     */
    public function resetPenanda(?CarbonInterface $tanggal = null): void
    {
        $kunci = self::PREFIX_CACHE.($tanggal ? Carbon::instance($tanggal) : today())->toDateString();

        Cache::forget($kunci);
    }
}
