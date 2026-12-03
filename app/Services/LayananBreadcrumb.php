<?php

namespace App\Services;

use App\Models\Kunjungan;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\Pengguna;
use App\Models\Resep;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class LayananBreadcrumb
{
    public const KUNCI_SESI = 'riwayat_breadcrumb';

    public const BATAS_TAMPIL = 5;

    public const BATAS_RIWAYAT = 20;

    /**
     * Rute yang tidak direkam ke riwayat breadcrumb (publik, API, unduhan, atau cetak terpisah).
     *
     * @var list<string>
     */
    private const RUTE_DIKECUALIKAN = [
        'beranda',
        'login',
        'login.store',
        'logout',
        'antrean.monitor',
        'antrean.monitor.data',
        'pasien.cari',
        'pasien.cek-duplikat',
        'kunjungan.pendaftaran.pasien',
        'kunjungan.pendaftaran.ringkasan-tanggal',
        'laporan.ekspor',
        'laporan.cetak',
        'analitik.csv',
        'analitik.excel',
        'resep.cetak',
        'surat-sakit.cetak',
        'notifikasi.terbaru',
        'notifikasi.push.konfigurasi',
        'notifikasi.push.simpan',
        'notifikasi.push.hapus',
        'notifikasi.push.uji',
        'presence.heartbeat',
        'dashboard.tim-praktik',
    ];

    /**
     * Ekstensi berkas aset/unduhan yang tidak boleh masuk ke riwayat halaman.
     *
     * @var list<string>
     */
    private const EKSTENSI_ASET = [
        'css', 'js', 'mjs', 'map', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg',
        'ico', 'woff', 'woff2', 'ttf', 'eot', 'pdf', 'csv', 'xlsx', 'zip',
    ];

    /**
     * Pemetaan label halaman yang mudah dibaca untuk setiap nama rute statis.
     *
     * @var array<string, string>
     */
    private const PETA_LABEL = [
        'dashboard' => 'Dashboard',
        'pasien.index' => 'Data Pasien',
        'pasien.create' => 'Tambah Pasien',
        'pasien.show' => 'Detail Pasien',
        'pasien.edit' => 'Edit Pasien',
        'pasien.riwayat-medis' => 'Riwayat Medis',
        'kunjungan.index' => 'Antrean & Kunjungan',
        'kunjungan.create' => 'Pendaftaran',
        'kunjungan.show' => 'Detail Kunjungan',
        'kunjungan.cetak' => 'Cetak Tiket',
        'pemeriksaan.show' => 'Pemeriksaan',
        'rekam-medis.show' => 'Detail Rekam Medis',
        'rekam-medis.create' => 'Tambah Rekam Medis',
        'rekam-medis.edit' => 'Edit Rekam Medis',
        'resep.index' => 'Resep',
        'resep.create' => 'Tambah Resep',
        'resep.show' => 'Detail Resep',
        'resep.edit' => 'Edit Resep',
        'obat.index' => 'Katalog Obat',
        'obat.create' => 'Tambah Obat',
        'obat.edit' => 'Edit Obat',
        'pemenuhan.index' => 'Tindak Lanjut Obat',
        'pemenuhan.show' => 'Detail Tindak Lanjut',
        'pengguna.index' => 'Pengguna',
        'pengguna.create' => 'Tambah Pengguna',
        'pengguna.edit' => 'Edit Pengguna',
        'dokter.index' => 'Data Dokter',
        'dokter.create' => 'Tambah Dokter',
        'dokter.edit' => 'Edit Dokter',
        'laporan.index' => 'Laporan',
        'analitik.index' => 'Analitik Praktik',
        'pengaturan.index' => 'Pengaturan',
        'catatan-aktivitas.index' => 'Catatan Aktivitas',
        'notifikasi.index' => 'Riwayat Notifikasi',
        'profil.index' => 'Profil',
    ];

    /**
     * Menentukan apakah request saat ini merupakan navigasi halaman yang sah untuk direkam.
     */
    public function bolehDirekam(Request $request): bool
    {
        if ($request->user() === null || ! $request->hasSession()) {
            return false;
        }

        if ($request->getMethod() !== 'GET') {
            return false;
        }

        if ($request->expectsJson() || $request->wantsJson()) {
            return false;
        }

        // Navigasi shell klien (navigasi.js) mengirim X-Klinik-Navigasi: 1 bersama X-Requested-With.
        if ($request->ajax() && ! $request->hasHeader('X-Klinik-Navigasi')) {
            return false;
        }

        if ($request->is('api/*') || $this->adalahJalurAset($request->path())) {
            return false;
        }

        $namaRute = $request->route()?->getName();

        if (! is_string($namaRute) || $namaRute === '') {
            return false;
        }

        return ! in_array($namaRute, self::RUTE_DIKECUALIKAN, true);
    }

    /**
     * Membaca seluruh stack riwayat breadcrumb yang tersimpan di session.
     *
     * @return list<array{label: string, url: string}>
     */
    public function semua(Request $request): array
    {
        if (! $request->hasSession()) {
            return [];
        }

        $tersimpan = $request->session()->get(self::KUNCI_SESI, []);

        if (! is_array($tersimpan)) {
            return [];
        }

        $hasil = [];

        foreach ($tersimpan as $item) {
            if (! is_array($item)) {
                continue;
            }

            $label = isset($item['label']) && is_string($item['label']) ? trim($item['label']) : '';
            $url = isset($item['url']) && is_string($item['url']) ? trim($item['url']) : '';

            if ($label === '' || $url === '') {
                continue;
            }

            $hasil[] = [
                'label' => $label,
                'url' => $url,
            ];
        }

        return $hasil;
    }

    /**
     * Menyimpan stack riwayat breadcrumb ke session (termasuk saat rollback).
     *
     * @param  list<array{label: string, url: string}>  $riwayat
     */
    public function simpan(Request $request, array $riwayat): void
    {
        if (! $request->hasSession()) {
            return;
        }

        $request->session()->put(self::KUNCI_SESI, array_values($riwayat));
    }

    /**
     * Merekam kunjungan halaman aktif ke dalam stack session dengan aturan reset,
     * anti-duplikasi, pemotongan trail (truncate), dan batas panjang session.
     *
     * @return list<array{label: string, url: string}>
     */
    public function rekam(Request $request): array
    {
        $namaRute = (string) ($request->route()?->getName() ?? '');
        $url = $this->normalisasiUrl($request->getRequestUri());
        $label = $this->labelUntukRequest($request);

        // Root reset: kembali ke Dashboard selalu mengosongkan jejak sebelumnya.
        if ($namaRute === 'dashboard') {
            $riwayat = [['label' => 'Dashboard', 'url' => $url]];
            $this->simpan($request, $riwayat);

            return $riwayat;
        }

        $riwayat = $this->semua($request);

        // Jaga agar Dashboard selalu menjadi jangkar awal saat halaman dibuka langsung (deep link).
        if ($riwayat === []) {
            $riwayat[] = $this->entriDashboard();
        }

        $jalurTujuan = $this->ekstrakJalur($url);
        $indeksCocok = $this->cariIndeksJalur($riwayat, $jalurTujuan);

        if ($indeksCocok !== null) {
            // Refresh atau kembali ke halaman di tengah trail: potong hingga posisi tersebut.
            $riwayat = array_slice($riwayat, 0, $indeksCocok + 1);
            $riwayat[$indeksCocok] = ['label' => $label, 'url' => $url];
        } else {
            $riwayat[] = ['label' => $label, 'url' => $url];
        }

        if (count($riwayat) > self::BATAS_RIWAYAT) {
            $riwayat = array_merge(
                [$riwayat[0]],
                array_slice($riwayat, -(self::BATAS_RIWAYAT - 1)),
            );
        }

        $this->simpan($request, $riwayat);

        return $riwayat;
    }

    /**
     * Menyusun payload siap-tampil untuk komponen Blade breadcrumb dan tombol kembali.
     *
     * @param  list<array{label: string, url: string}>  $riwayat
     * @return array{
     *     tampil: bool,
     *     adalah_dashboard: bool,
     *     kembali: array{label: string, url: string}|null,
     *     item_awal: array{label: string, url: string}|null,
     *     tersembunyi: list<array{label: string, url: string}>,
     *     item_akhir: list<array{label: string, url: string}>,
     *     semua: list<array{label: string, url: string}>
     * }
     */
    public function susunTampilan(array $riwayat): array
    {
        $total = count($riwayat);

        if ($total === 0) {
            return [
                'tampil' => false,
                'adalah_dashboard' => false,
                'kembali' => null,
                'item_awal' => null,
                'tersembunyi' => [],
                'item_akhir' => [],
                'semua' => [],
            ];
        }

        $itemAwal = $riwayat[0];
        $jalurDashboard = $this->ekstrakJalur($this->entriDashboard()['url']);
        $adalahDashboard = $total === 1 && $this->ekstrakJalur($itemAwal['url']) === $jalurDashboard;
        $kembali = $total > 1 ? $riwayat[$total - 2] : null;

        if ($total > self::BATAS_TAMPIL) {
            $tersembunyi = array_slice($riwayat, 1, $total - 4);
            $itemAkhir = array_slice($riwayat, -3);
        } else {
            $tersembunyi = [];
            $itemAkhir = array_slice($riwayat, 1);
        }

        return [
            'tampil' => true,
            'adalah_dashboard' => $adalahDashboard,
            'kembali' => $kembali,
            'item_awal' => $itemAwal,
            'tersembunyi' => array_values($tersembunyi),
            'item_akhir' => array_values($itemAkhir),
            'semua' => array_values($riwayat),
        ];
    }

    /**
     * Menghasilkan label halaman yang rapi dan mendukung konteks dinamis pada halaman detail/edit.
     */
    public function labelUntukRequest(Request $request): string
    {
        $rute = $request->route();
        $namaRute = (string) ($rute?->getName() ?? '');

        $labelDinamis = $this->labelDinamis($namaRute, $rute?->parameters() ?? []);

        if ($labelDinamis !== null) {
            return $labelDinamis;
        }

        if (isset(self::PETA_LABEL[$namaRute])) {
            return self::PETA_LABEL[$namaRute];
        }

        $segmen = explode('.', $namaRute);
        $basis = $segmen[0] ?? 'Halaman';
        $judulBasis = Str::headline(str_replace('-', ' ', $basis));

        return $judulBasis !== '' ? $judulBasis : 'Halaman';
    }

    /**
     * Menyusun label dinamis dari model route-binding tanpa memicu query database tambahan.
     *
     * @param  array<string, mixed>  $parameter
     */
    private function labelDinamis(string $namaRute, array $parameter): ?string
    {
        $pasien = $parameter['pasien'] ?? null;
        if ($pasien instanceof Pasien && filled($pasien->nama_lengkap)) {
            $nama = Str::limit(trim($pasien->nama_lengkap), 28);

            return match ($namaRute) {
                'pasien.show' => 'Detail Pasien: '.$nama,
                'pasien.edit' => 'Edit Pasien: '.$nama,
                'pasien.riwayat-medis' => 'Riwayat Medis: '.$nama,
                default => null,
            };
        }

        $kunjungan = $parameter['kunjungan'] ?? null;
        if ($kunjungan instanceof Kunjungan) {
            $kode = $kunjungan->kodeAntrean();

            return match ($namaRute) {
                'kunjungan.show' => 'Detail Kunjungan '.$kode,
                'kunjungan.cetak' => 'Cetak Tiket '.$kode,
                'pemeriksaan.show' => 'Pemeriksaan '.$kode,
                default => null,
            };
        }

        $resep = $parameter['resep'] ?? null;
        if ($resep instanceof Resep && filled($resep->nomor_resep)) {
            return match ($namaRute) {
                'resep.show' => 'Detail Resep '.$resep->nomor_resep,
                'resep.edit' => 'Edit Resep '.$resep->nomor_resep,
                default => null,
            };
        }

        $obat = $parameter['obat'] ?? null;
        if ($obat instanceof Obat && filled($obat->nama_obat) && $namaRute === 'obat.edit') {
            return 'Edit Obat: '.Str::limit(trim($obat->nama_obat), 24);
        }

        $pengguna = $parameter['pengguna'] ?? null;
        if ($pengguna instanceof Pengguna && filled($pengguna->nama_lengkap) && $namaRute === 'pengguna.edit') {
            return 'Edit Pengguna: '.Str::limit(trim($pengguna->nama_lengkap), 24);
        }

        return null;
    }

    /**
     * @return array{label: string, url: string}
     */
    private function entriDashboard(): array
    {
        $url = Route::has('dashboard') ? route('dashboard', [], false) : '/dashboard';

        return [
            'label' => 'Dashboard',
            'url' => $this->normalisasiUrl($url),
        ];
    }

    /**
     * @param  list<array{label: string, url: string}>  $riwayat
     */
    private function cariIndeksJalur(array $riwayat, string $jalurTujuan): ?int
    {
        foreach ($riwayat as $indeks => $item) {
            if ($this->ekstrakJalur($item['url']) === $jalurTujuan) {
                return $indeks;
            }
        }

        return null;
    }

    private function normalisasiUrl(string $uri): string
    {
        $jalur = $this->ekstrakJalur($uri);
        $query = parse_url($uri, PHP_URL_QUERY);

        if (is_string($query) && $query !== '') {
            return $jalur.'?'.$query;
        }

        return $jalur;
    }

    private function ekstrakJalur(string $uri): string
    {
        $jalur = parse_url($uri, PHP_URL_PATH);

        if (! is_string($jalur) || $jalur === '') {
            return '/';
        }

        $bersih = '/'.ltrim($jalur, '/');
        $tanpaGarisAkhir = rtrim($bersih, '/');

        return $tanpaGarisAkhir !== '' ? $tanpaGarisAkhir : '/';
    }

    private function adalahJalurAset(string $jalur): bool
    {
        $ekstensi = strtolower((string) pathinfo($jalur, PATHINFO_EXTENSION));

        return $ekstensi !== '' && in_array($ekstensi, self::EKSTENSI_ASET, true);
    }
}
