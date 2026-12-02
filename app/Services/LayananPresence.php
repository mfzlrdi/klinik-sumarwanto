<?php

namespace App\Services;

use App\Models\PengaturanSistem;
use App\Models\Pengguna;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Pelacakan kehadiran (presence) petugas praktik.
 *
 * Cache menjadi sumber utama status online karena hanya berupa satu entri kecil
 * per pengguna, sedangkan kolom `pengguna.terakhir_aktif_pada` menjadi cadangan
 * tahan-restart sekaligus sumber urutan "terakhir aktif" pada widget dashboard.
 * Penulisan database dibatasi satu kali per menit per pengguna agar tidak
 * membebani server pada setiap request.
 */
class LayananPresence
{
    /** Batas waktu (detik) sejak aktivitas terakhir agar dianggap online. */
    public const JENDELA_ONLINE_DETIK = 120;

    /** Jeda minimum antar penulisan kolom presence ke database. */
    private const INTERVAL_SINKRON_DETIK = 60;

    /** Umur entri cache presence; cukup panjang agar teks "terakhir aktif" tetap akurat. */
    private const TTL_PRESENCE_DETIK = 86400;

    /**
     * Menandai pengguna aktif sekarang. Dipanggil middleware dan endpoint heartbeat.
     */
    public function tandaiAktif(Pengguna $pengguna): void
    {
        $sekarang = now();

        $this->simpanCache($pengguna, $sekarang, true);

        // Cache::add bersifat "tulis sekali" dalam jendela waktu: pembatas beban tulis DB.
        if (Cache::add($this->kunciSinkron($pengguna), 1, self::INTERVAL_SINKRON_DETIK)) {
            $this->simpanKolom($pengguna, $sekarang);
        }

        $pengguna->setAttribute('terakhir_aktif_pada', $sekarang);
    }

    /**
     * Menandai pengguna langsung offline saat keluar dari aplikasi.
     */
    public function tandaiKeluar(Pengguna $pengguna): void
    {
        $sekarang = now();

        $this->simpanCache($pengguna, $sekarang, false);
        $this->simpanKolom($pengguna, $sekarang);

        Cache::forget($this->kunciSinkron($pengguna));
        $pengguna->setAttribute('terakhir_aktif_pada', $sekarang);
    }

    /**
     * Mengambil status presence satu pengguna dari cache, dengan cadangan kolom database.
     *
     * @return array{online: bool, terakhir_aktif: CarbonInterface|null}
     */
    public function status(Pengguna $pengguna): array
    {
        $terakhirAktif = null;
        $ditandaiOnline = false;

        try {
            $tersimpan = Cache::get($this->kunciCache($pengguna));

            if (is_array($tersimpan) && isset($tersimpan['aktif_pada'])) {
                $terakhirAktif = now()->setTimestamp((int) $tersimpan['aktif_pada']);
                $ditandaiOnline = (bool) ($tersimpan['online'] ?? false);
            }
        } catch (Throwable) {
            // Cache bermasalah tidak boleh memutus render dashboard; gunakan kolom database.
            $tersimpan = null;
        }

        if ($terakhirAktif === null) {
            $terakhirAktif = $pengguna->terakhir_aktif_pada;
        }

        $online = $ditandaiOnline
            && (bool) $pengguna->status_aktif
            && $terakhirAktif !== null
            && $terakhirAktif->diffInSeconds(now()) <= self::JENDELA_ONLINE_DETIK;

        return [
            'online' => $online,
            'terakhir_aktif' => $terakhirAktif,
        ];
    }

    /**
     * Ringkasan seluruh petugas terdaftar untuk widget "Tim praktik hari ini".
     *
     * @return array{
     *     anggota: list<array<string, mixed>>,
     *     online_count: int,
     *     total_count: int,
     *     ringkasan: string,
     *     diperbarui_pada: string
     * }
     */
    public function ringkasTimPraktik(): array
    {
        $jamPraktik = $this->jamPraktikLabel();

        $anggota = Pengguna::query()
            ->with('peran')
            ->orderBy('nama_lengkap')
            ->get()
            ->map(fn (Pengguna $pengguna): array => $this->barisPetugas($pengguna, $jamPraktik))
            ->sort(fn (array $a, array $b): int => $this->bandingkan($a, $b))
            ->values()
            ->map(function (array $baris): array {
                unset($baris['_rank'], $baris['_waktu']);

                return $baris;
            })
            ->all();

        $online = count(array_filter($anggota, fn (array $baris): bool => $baris['is_online']));
        $total = count($anggota);

        return [
            'anggota' => $anggota,
            'online_count' => $online,
            'total_count' => $total,
            'ringkasan' => $this->ringkasan($online, $total),
            'diperbarui_pada' => now()->toIso8601String(),
        ];
    }

    /**
     * @param  array{_rank: int, _waktu: int, nama: string}  $a
     * @param  array{_rank: int, _waktu: int, nama: string}  $b
     */
    private function bandingkan(array $a, array $b): int
    {
        if ($a['_rank'] !== $b['_rank']) {
            return $a['_rank'] <=> $b['_rank'];
        }

        // Petugas offline: yang terakhir aktif lebih dulu. Online & nonaktif: urut nama.
        if ($a['_rank'] === 1 && $a['_waktu'] !== $b['_waktu']) {
            return $b['_waktu'] <=> $a['_waktu'];
        }

        // Abaikan besar-kecil huruf agar "dr. Sumarwanto" tidak terlempar ke bawah.
        $hasil = strcmp(mb_strtolower($a['nama']), mb_strtolower($b['nama']));

        return $hasil !== 0 ? $hasil : strcmp($a['nama'], $b['nama']);
    }

    /**
     * @return array{
     *     id: int,
     *     nama: string,
     *     peran: string,
     *     jam_praktik: string,
     *     avatar_url: string|null,
     *     inisial: string,
     *     is_online: bool,
     *     is_aktif: bool,
     *     last_seen_human: string,
     *     last_seen_iso: string|null,
     *     status_label: string,
     *     status_judul: string,
     *     _rank: int,
     *     _waktu: int
     * }
     */
    private function barisPetugas(Pengguna $pengguna, string $jamPraktik): array
    {
        $status = $this->status($pengguna);
        $aktif = (bool) $pengguna->status_aktif;
        $terakhirAktif = $status['terakhir_aktif'];
        $lastSeenHuman = $this->labelAktifTerakhir($terakhirAktif, $status['online']);

        if (! $aktif) {
            $statusLabel = 'Nonaktif';
            $statusJudul = 'Akun nonaktif';
        } elseif ($status['online']) {
            $statusLabel = 'Online';
            $statusJudul = 'Online, sedang bertugas';
        } else {
            $statusLabel = $lastSeenHuman;
            $statusJudul = $terakhirAktif === null
                ? 'Belum pernah aktif'
                : 'Terakhir aktif '.lcfirst($lastSeenHuman);
        }

        return [
            'id' => (int) $pengguna->id_pengguna,
            'nama' => $pengguna->nama_lengkap,
            'peran' => $this->labelPeran($pengguna),
            'jam_praktik' => $jamPraktik,
            'avatar_url' => $pengguna->urlFotoProfil(),
            'inisial' => $pengguna->inisial(),
            'is_online' => $status['online'],
            'is_aktif' => $aktif,
            'last_seen_human' => $lastSeenHuman,
            'last_seen_iso' => $terakhirAktif?->toIso8601String(),
            'status_label' => $statusLabel,
            'status_judul' => $statusJudul,
            '_rank' => ! $aktif ? 2 : ($status['online'] ? 0 : 1),
            '_waktu' => $status['online'] || ! $aktif ? 0 : (int) ($terakhirAktif?->getTimestamp() ?? 0),
        ];
    }

    private function ringkasan(int $online, int $total): string
    {
        if ($total === 0) {
            return 'Belum ada petugas terdaftar.';
        }

        if ($online === 0) {
            return 'Semua petugas sedang offline.';
        }

        return $online.' dari '.$total.' petugas sedang online.';
    }

    private function labelAktifTerakhir(?CarbonInterface $waktu, bool $online): string
    {
        if ($online) {
            return 'Online';
        }

        if ($waktu === null) {
            return 'Belum aktif';
        }

        $detik = (int) $waktu->diffInSeconds(now());

        if ($detik < 60) {
            return 'Baru saja';
        }

        $menit = (int) floor($detik / 60);

        if ($menit < 60) {
            return $menit.' mnt lalu';
        }

        $jam = (int) floor($menit / 60);

        if ($jam < 24) {
            return $jam.' jam lalu';
        }

        $hari = (int) floor($jam / 24);

        if ($hari <= 7) {
            return $hari.' hr lalu';
        }

        return 'Lama tidak aktif';
    }

    private function labelPeran(Pengguna $pengguna): string
    {
        $peta = [
            'dokter' => 'Dokter umum',
            'resepsionis' => 'Resepsionis',
            'administrator' => 'Administrator',
        ];

        $urutan = ['dokter' => 0, 'resepsionis' => 1, 'administrator' => 2];

        /** @var Collection<int, string> $nama */
        $nama = $pengguna->peran
            ->pluck('nama_peran')
            ->unique()
            ->sortBy(fn (string $peran): int => $urutan[$peran] ?? 9)
            ->values();

        if ($nama->isEmpty()) {
            return 'Petugas';
        }

        return $nama->map(fn (string $peran): string => $peta[$peran] ?? ucfirst($peran))->implode(' · ');
    }

    /**
     * Label jam praktik dari pengaturan sistem (contoh "08.00-20.00").
     */
    private function jamPraktikLabel(): string
    {
        $teks = PengaturanSistem::nilai('jam_operasional', 'Senin-Sabtu, 08.00-20.00 WIB')
            ?? 'Senin-Sabtu, 08.00-20.00 WIB';

        if (preg_match('/(\d{1,2})[.:](\d{2})\s*[-\x{2013}]\s*(\d{1,2})[.:](\d{2})/u', $teks, $cocok) === 1
            && ((int) $cocok[3] * 60 + (int) $cocok[4]) > ((int) $cocok[1] * 60 + (int) $cocok[2])) {
            return sprintf('%02d.%02d-%02d.%02d', $cocok[1], $cocok[2], $cocok[3], $cocok[4]);
        }

        return '08.00-20.00';
    }

    private function kunciCache(Pengguna $pengguna): string
    {
        return 'user_presence:'.$pengguna->id_pengguna;
    }

    private function kunciSinkron(Pengguna $pengguna): string
    {
        return 'user_presence_sinkron:'.$pengguna->id_pengguna;
    }

    private function simpanCache(Pengguna $pengguna, CarbonInterface $waktu, bool $online): void
    {
        try {
            Cache::put(
                $this->kunciCache($pengguna),
                ['aktif_pada' => $waktu->getTimestamp(), 'online' => $online],
                self::TTL_PRESENCE_DETIK,
            );
        } catch (Throwable) {
            // Presence bersifat pelengkap: kegagalan cache tidak boleh menggagalkan request.
        }
    }

    /**
     * Menulis kolom tanpa menyentuh `diperbarui_pada` karena ini data operasional,
     * bukan perubahan profil pengguna.
     */
    private function simpanKolom(Pengguna $pengguna, CarbonInterface $waktu): void
    {
        try {
            Pengguna::query()
                ->whereKey($pengguna->getKey())
                ->toBase()
                ->update(['terakhir_aktif_pada' => $waktu]);
        } catch (Throwable) {
            // Kolom presence belum dimigrasikan atau database sibuk: abaikan.
        }
    }
}
