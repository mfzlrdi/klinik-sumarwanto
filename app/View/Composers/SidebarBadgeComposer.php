<?php

namespace App\View\Composers;

use App\Models\Kunjungan;
use App\Models\Notifikasi;
use App\Models\Obat;
use App\Models\PemenuhanResep;
use App\Models\Pengguna;
use App\Models\Resep;
use Illuminate\View\View;

class SidebarBadgeComposer
{
    /**
     * Memoisasi ringan per instance agar satu permintaan HTTP tidak mengulang query yang sama.
     *
     * @var array<int, array<string, int>>
     */
    private array $memo = [];

    public function compose(View $view): void
    {
        $pengguna = $view->getData()['pengguna'] ?? auth()->user();

        $view->with(
            'sidebarBadges',
            $this->hitungUntukPengguna($pengguna instanceof Pengguna ? $pengguna : null),
        );
    }

    /**
     * Hitung angka badge sidebar menggunakan query COUNT(*) terindeks
     * hanya untuk menu yang memang diizinkan bagi peran pengguna aktif.
     *
     * @return array<string, int>
     */
    public function hitungUntukPengguna(?Pengguna $pengguna): array
    {
        if ($pengguna === null) {
            return [];
        }

        $idPengguna = (int) $pengguna->id_pengguna;
        if (isset($this->memo[$idPengguna])) {
            return $this->memo[$idPengguna];
        }

        $pengguna->loadMissing('peran');

        $hasil = [];

        if ($pengguna->memilikiPeran('dokter', 'resepsionis', 'administrator')) {
            $hasil['antrean_kunjungan'] = Kunjungan::query()
                ->whereDate('tanggal_kunjungan', today()->toDateString())
                ->whereIn('status_kunjungan', ['menunggu', 'dipanggil', 'sedang_konsultasi'])
                ->count();
        }

        if ($pengguna->memilikiPeran('resepsionis', 'administrator')) {
            $hasil['tindak_lanjut_obat'] = PemenuhanResep::query()
                ->whereIn('status_pemenuhan', ['menunggu', 'sedang_diproses', 'siap_diserahkan'])
                ->count();
        }

        if ($pengguna->memilikiPeran('dokter', 'administrator')) {
            $hasil['resep'] = Resep::query()
                ->where('status_resep', 'draf')
                ->count();
        }

        if ($pengguna->memilikiPeran('administrator')) {
            $hasil['katalog_obat'] = Obat::query()
                ->where('status_aktif', true)
                ->whereColumn('stok', '<=', 'stok_minimum')
                ->count();
        }

        $hasil['riwayat_notifikasi'] = Notifikasi::query()
            ->where('id_pengguna_penerima', $idPengguna)
            ->whereNull('dibaca_pada')
            ->count();

        $this->memo[$idPengguna] = $hasil;

        return $hasil;
    }
}
