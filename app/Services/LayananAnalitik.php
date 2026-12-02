<?php

namespace App\Services;

use App\Enums\JenisDiagnosa;
use App\Enums\StatusKunjungan;
use App\Enums\StatusPemenuhan;
use App\Enums\StatusResep;
use App\Models\Diagnosa;
use App\Models\Kunjungan;
use App\Models\PemenuhanResep;
use App\Models\Resep;
use App\Models\RincianResep;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class LayananAnalitik
{
    /**
     * @return array<string, mixed>
     */
    public function ringkas(int $tahun, ?int $bulan = null): array
    {
        $mulai = Carbon::create($tahun, $bulan ?? 1, 1)->startOfDay();
        $akhir = $bulan
            ? Carbon::create($tahun, $bulan, 1)->endOfMonth()->endOfDay()
            : Carbon::create($tahun, 12, 31)->endOfDay();

        $awalTahun = Carbon::create($tahun, 1, 1)->startOfDay();
        $akhirTahun = Carbon::create($tahun, 12, 31)->endOfDay();

        $kunjungan = $this->kunjungan($mulai, $akhir);
        $kunjunganTahun = $this->kunjungan($awalTahun, $akhirTahun);

        $dilayani = $kunjungan->filter(fn (Kunjungan $k) => $k->status_kunjungan !== StatusKunjungan::Dibatalkan);
        $pasienIds = $kunjungan->pluck('id_pasien')->unique()->values();
        $pasien = $kunjungan->pluck('pasien')->filter()->unique('id_pasien')->values();
        $hariPraktik = $kunjungan->pluck('tanggal_kunjungan')->filter()->map(fn ($t) => $t->format('Y-m-d'))->unique()->count();

        $ringkasan = [
            'dilayani' => $dilayani->count(),
            'total' => $kunjungan->count(),
            'pasien_unik' => $pasienIds->count(),
            'pasien_baru' => $this->pasienBaru($pasienIds, $mulai),
            'hari_praktik' => $hariPraktik,
            'rata_pasien_per_hari' => $hariPraktik > 0 ? round($dilayani->count() / $hariPraktik, 1) : 0.0,
            'rata_tunggu' => $this->rataDurasi($kunjungan, 'dibuat_pada', 'dipanggil_pada'),
            'rata_konsultasi' => $this->rataDurasi($kunjungan, 'mulai_konsultasi_pada', 'selesai_pada'),
            ...$this->ringkasanResep($mulai, $akhir),
            ...$this->perbandingan($mulai, $akhir, $dilayani->count()),
        ];

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'tahunTersedia' => $this->tahunTersedia($tahun),
            'ringkasan' => $ringkasan,
            'tren' => $this->trenBulanan($tahun, $kunjunganTahun),
            'demografi' => $this->demografi($pasien),
            'pola_hari' => $this->polaHari($mulai, $akhir, $dilayani),
            'jam' => $this->jamKedatangan($kunjungan),
            'waktu' => $this->waktuBulanan($tahun, $kunjunganTahun),
            'obat' => $this->obatTerbanyak($mulai, $akhir),
            'diagnosa' => $this->diagnosaTerbanyak($mulai, $akhir),
            'status_obat' => $this->statusObat($mulai, $akhir),
        ];
    }

    private function kunjungan(Carbon $mulai, Carbon $akhir): Collection
    {
        return Kunjungan::query()
            ->with(['pasien:id_pasien,jenis_kelamin,tanggal_lahir'])
            ->whereDate('tanggal_kunjungan', '>=', $mulai->toDateString())
            ->whereDate('tanggal_kunjungan', '<=', $akhir->toDateString())
            ->get([
                'id_kunjungan', 'id_pasien', 'tanggal_kunjungan', 'status_kunjungan',
                'dibuat_pada', 'dipanggil_pada', 'mulai_konsultasi_pada', 'selesai_pada',
            ]);
    }

    private function pasienBaru(Collection $pasienIds, Carbon $sebelum): int
    {
        if ($pasienIds->isEmpty()) {
            return 0;
        }

        $lama = Kunjungan::query()
            ->whereIn('id_pasien', $pasienIds->all())
            ->whereDate('tanggal_kunjungan', '<', $sebelum->toDateString())
            ->distinct()
            ->count('id_pasien');

        return max(0, $pasienIds->count() - $lama);
    }

    private function rataDurasi(Collection $kunjungan, string $kolomMulai, string $kolomAkhir): ?int
    {
        $durasi = $kunjungan
            ->map(fn (Kunjungan $k) => $k->{$kolomMulai} && $k->{$kolomAkhir} ? $k->{$kolomMulai}->diffInMinutes($k->{$kolomAkhir}) : null)
            ->filter(fn ($menit) => $menit !== null && $menit >= 0);

        return $durasi->isNotEmpty() ? (int) round($durasi->avg()) : null;
    }

    /**
     * @return array{resep_total: int, resep_tuntas: int, persen_tuntas: float}
     */
    private function ringkasanResep(Carbon $mulai, Carbon $akhir): array
    {
        $resep = Resep::query()
            ->where('status_resep', StatusResep::Difinalisasi->value)
            ->whereHas('kunjungan', fn ($q) => $q->whereDate('tanggal_kunjungan', '>=', $mulai->toDateString())->whereDate('tanggal_kunjungan', '<=', $akhir->toDateString()))
            ->with('pemenuhanResep:id_pemenuhan_resep,id_resep,status_pemenuhan')
            ->get(['id_resep', 'status_resep']);

        $total = $resep->count();
        $tuntas = $resep->filter(fn (Resep $r) => $r->pemenuhanResep?->status_pemenuhan === StatusPemenuhan::SelesaiDiserahkan)->count();

        return [
            'resep_total' => $total,
            'resep_tuntas' => $tuntas,
            'persen_tuntas' => $total > 0 ? round(($tuntas / $total) * 100, 1) : 0.0,
        ];
    }

    /**
     * @return array{sebelumnya: int, perubahan: float|null}
     */
    private function perbandingan(Carbon $mulai, Carbon $akhir, int $dilayani): array
    {
        $sebelumnya = Kunjungan::query()
            ->whereDate('tanggal_kunjungan', '>=', $mulai->copy()->subYear()->toDateString())
            ->whereDate('tanggal_kunjungan', '<=', $akhir->copy()->subYear()->toDateString())
            ->where('status_kunjungan', '!=', StatusKunjungan::Dibatalkan->value)
            ->count();

        return [
            'sebelumnya' => $sebelumnya,
            'perubahan' => $sebelumnya > 0 ? round((($dilayani - $sebelumnya) / $sebelumnya) * 100, 1) : null,
        ];
    }

    /**
     * @return array<int, int>
     */
    private function tahunTersedia(int $tahun): array
    {
        return Kunjungan::query()
            ->pluck('tanggal_kunjungan')
            ->map(fn ($tanggal) => $tanggal ? Carbon::parse($tanggal)->year : null)
            ->filter()
            ->push($tahun)
            ->push((int) now()->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{label: string, dilayani: int, dibatalkan: int, pasien_baru: int}>
     */
    private function trenBulanan(int $tahun, Collection $kunjunganTahun): array
    {
        $pertama = $this->pertamaPerPasien($tahun);
        $tren = [];

        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $data = $kunjunganTahun->filter(fn (Kunjungan $k) => $k->tanggal_kunjungan?->month === $bulan);

            $tren[] = [
                'label' => Carbon::create($tahun, $bulan, 1)->translatedFormat('M'),
                'dilayani' => $data->filter(fn (Kunjungan $k) => $k->status_kunjungan !== StatusKunjungan::Dibatalkan)->count(),
                'dibatalkan' => $data->filter(fn (Kunjungan $k) => $k->status_kunjungan === StatusKunjungan::Dibatalkan)->count(),
                'pasien_baru' => $pertama[$bulan] ?? 0,
            ];
        }

        return $tren;
    }

    /**
     * @return array<int, int>
     */
    private function pertamaPerPasien(int $tahun): array
    {
        $baris = Kunjungan::query()
            ->selectRaw('id_pasien, MIN(tanggal_kunjungan) as tanggal_pertama')
            ->groupBy('id_pasien')
            ->get();

        $perBulan = [];

        foreach ($baris as $item) {
            $tanggal = $item->tanggal_pertama ? Carbon::parse($item->tanggal_pertama) : null;

            if ($tanggal && $tanggal->year === $tahun) {
                $perBulan[$tanggal->month] = ($perBulan[$tanggal->month] ?? 0) + 1;
            }
        }

        return $perBulan;
    }

    /**
     * @return array{jenis: array{label: array<int, string>, nilai: array<int, int>}, usia: array{label: array<int, string>, nilai: array<int, int>}}
     */
    private function demografi(Collection $pasien): array
    {
        $jenis = ['Laki-laki' => 0, 'Perempuan' => 0];
        $usia = ['0-5 th' => 0, '6-17 th' => 0, '18-39 th' => 0, '40-59 th' => 0, '≥60 th' => 0];

        foreach ($pasien as $p) {
            $label = $p->jenis_kelamin?->label();

            if ($label !== null) {
                $jenis[$label] = ($jenis[$label] ?? 0) + 1;
            }

            $umur = $p->usia();

            if ($umur === null) {
                continue;
            }

            if ($umur <= 5) {
                $usia['0-5 th']++;
            } elseif ($umur <= 17) {
                $usia['6-17 th']++;
            } elseif ($umur <= 39) {
                $usia['18-39 th']++;
            } elseif ($umur <= 59) {
                $usia['40-59 th']++;
            } else {
                $usia['≥60 th']++;
            }
        }

        return [
            'jenis' => ['label' => array_keys($jenis), 'nilai' => array_values($jenis)],
            'usia' => ['label' => array_keys($usia), 'nilai' => array_values($usia)],
        ];
    }

    /**
     * @return array<int, array{label: string, nilai: float}>
     */
    private function polaHari(Carbon $mulai, Carbon $akhir, Collection $dilayani): array
    {
        $nama = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
        $kemunculan = [];

        for ($tanggal = $mulai->copy(); $tanggal->lte($akhir); $tanggal->addDay()) {
            $kemunculan[$tanggal->dayOfWeekIso] = ($kemunculan[$tanggal->dayOfWeekIso] ?? 0) + 1;
        }

        $hasil = [];

        for ($hari = 1; $hari <= 7; $hari++) {
            $jumlah = $dilayani->filter(fn (Kunjungan $k) => $k->tanggal_kunjungan?->dayOfWeekIso === $hari)->count();

            $hasil[] = [
                'label' => $nama[$hari],
                'nilai' => ($kemunculan[$hari] ?? 0) > 0 ? round($jumlah / $kemunculan[$hari], 1) : 0.0,
            ];
        }

        return $hasil;
    }

    /**
     * @return array{label: array<int, string>, nilai: array<int, int>}
     */
    private function jamKedatangan(Collection $kunjungan): array
    {
        $nilai = array_fill(0, 24, 0);

        foreach ($kunjungan as $k) {
            $jam = $k->dibuat_pada ? (int) $k->dibuat_pada->format('G') : null;

            if ($jam !== null && $jam >= 0 && $jam <= 23) {
                $nilai[$jam]++;
            }
        }

        $label = [];

        for ($jam = 0; $jam < 24; $jam++) {
            $label[] = str_pad((string) $jam, 2, '0', STR_PAD_LEFT).'.00';
        }

        return ['label' => $label, 'nilai' => $nilai];
    }

    /**
     * @return array<int, array{label: string, tunggu: int, konsultasi: int}>
     */
    private function waktuBulanan(int $tahun, Collection $kunjunganTahun): array
    {
        $hasil = [];

        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $data = $kunjunganTahun->filter(fn (Kunjungan $k) => $k->tanggal_kunjungan?->month === $bulan);

            $hasil[] = [
                'label' => Carbon::create($tahun, $bulan, 1)->translatedFormat('M'),
                'tunggu' => $this->rataDurasi($data, 'dibuat_pada', 'dipanggil_pada') ?? 0,
                'konsultasi' => $this->rataDurasi($data, 'mulai_konsultasi_pada', 'selesai_pada') ?? 0,
            ];
        }

        return $hasil;
    }

    /**
     * @return array{label: array<int, string>, nilai: array<int, int>}
     */
    private function obatTerbanyak(Carbon $mulai, Carbon $akhir): array
    {
        $baris = RincianResep::query()
            ->join('resep', 'resep.id_resep', '=', 'rincian_resep.id_resep')
            ->join('kunjungan', 'kunjungan.id_kunjungan', '=', 'resep.id_kunjungan')
            ->where('resep.status_resep', StatusResep::Difinalisasi->value)
            ->whereDate('kunjungan.tanggal_kunjungan', '>=', $mulai->toDateString())
            ->whereDate('kunjungan.tanggal_kunjungan', '<=', $akhir->toDateString())
            ->select('rincian_resep.nama_obat_saat_diresepkan')
            ->selectRaw('SUM(rincian_resep.jumlah_diresepkan) as jumlah')
            ->groupBy('rincian_resep.nama_obat_saat_diresepkan')
            ->orderByDesc('jumlah')
            ->limit(8)
            ->get();

        $label = [];
        $nilai = [];

        foreach ($baris as $item) {
            $label[] = $item->nama_obat_saat_diresepkan;
            $nilai[] = (int) $item->jumlah;
        }

        return ['label' => $label, 'nilai' => $nilai];
    }

    /**
     * @return array{label: array<int, string>, nilai: array<int, int>}
     */
    private function diagnosaTerbanyak(Carbon $mulai, Carbon $akhir): array
    {
        $baris = Diagnosa::query()
            ->join('rekam_medis', 'rekam_medis.id_rekam_medis', '=', 'diagnosa.id_rekam_medis')
            ->join('kunjungan', 'kunjungan.id_kunjungan', '=', 'rekam_medis.id_kunjungan')
            ->where('diagnosa.jenis_diagnosa', JenisDiagnosa::Utama->value)
            ->where('rekam_medis.status_rekam_medis', 'difinalisasi')
            ->whereDate('kunjungan.tanggal_kunjungan', '>=', $mulai->toDateString())
            ->whereDate('kunjungan.tanggal_kunjungan', '<=', $akhir->toDateString())
            ->select('diagnosa.kode_diagnosa', 'diagnosa.nama_diagnosa')
            ->selectRaw('COUNT(*) as jumlah')
            ->groupBy('diagnosa.kode_diagnosa', 'diagnosa.nama_diagnosa')
            ->orderByDesc('jumlah')
            ->limit(8)
            ->get();

        $label = [];
        $nilai = [];

        foreach ($baris as $item) {
            $label[] = trim(($item->kode_diagnosa ? $item->kode_diagnosa.' ' : '').$item->nama_diagnosa);
            $nilai[] = (int) $item->jumlah;
        }

        return ['label' => $label, 'nilai' => $nilai];
    }

    /**
     * @return array{label: array<int, string>, nilai: array<int, int>, warna: array<int, string>}
     */
    private function statusObat(Carbon $mulai, Carbon $akhir): array
    {
        $baris = PemenuhanResep::query()
            ->join('resep', 'resep.id_resep', '=', 'pemenuhan_resep.id_resep')
            ->join('kunjungan', 'kunjungan.id_kunjungan', '=', 'resep.id_kunjungan')
            ->where('resep.status_resep', StatusResep::Difinalisasi->value)
            ->whereDate('kunjungan.tanggal_kunjungan', '>=', $mulai->toDateString())
            ->whereDate('kunjungan.tanggal_kunjungan', '<=', $akhir->toDateString())
            ->select('pemenuhan_resep.status_pemenuhan')
            ->selectRaw('COUNT(*) as jumlah')
            ->groupBy('pemenuhan_resep.status_pemenuhan')
            ->get();

        $peta = [];

        foreach ($baris as $item) {
            $peta[$item->status_pemenuhan?->value] = (int) $item->jumlah;
        }

        $status = [
            StatusPemenuhan::DiserahkanSebagian,
            StatusPemenuhan::SelesaiDiserahkan,
            StatusPemenuhan::DirujukKeApotekLuar,
        ];
        $warna = ['#f59e0b', '#0f766e', '#0ea5e9'];

        $label = [];
        $nilai = [];

        foreach ($status as $item) {
            $label[] = $item->label();
            $nilai[] = $peta[$item->value] ?? 0;
        }

        return ['label' => $label, 'nilai' => $nilai, 'warna' => $warna];
    }
}
