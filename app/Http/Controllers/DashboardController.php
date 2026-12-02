<?php

namespace App\Http\Controllers;

use App\Enums\StatusKunjungan;
use App\Enums\StatusPemenuhan;
use App\Models\CatatanAktivitas;
use App\Models\Kunjungan;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\PemenuhanResep;
use App\Models\Pengguna;
use App\Models\Resep;
use App\Services\LayananPresence;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private LayananPresence $presence) {}

    public function __invoke(Request $request): View
    {
        $pengguna = $request->user()->loadMissing('peran');

        abort_unless($pengguna->memilikiPeran('dokter', 'resepsionis', 'administrator'), 403);

        $peranAktif = $this->peranAktif($request, $pengguna);

        return match ($peranAktif) {
            'dokter' => $this->dashboardDokter($pengguna, $peranAktif),
            'resepsionis' => $this->dashboardResepsionis($pengguna, $peranAktif),
            default => $this->dashboardAdministrator($pengguna, $peranAktif),
        };
    }

    private function peranAktif(Request $request, Pengguna $pengguna): string
    {
        $daftar = $pengguna->peran->pluck('nama_peran')->all();
        $urutan = ['administrator', 'dokter', 'resepsionis'];

        $dipilih = $request->string('sebagai')->toString();
        if ($dipilih !== '' && in_array($dipilih, $daftar, true)) {
            session(['peran_aktif' => $dipilih]);

            return $dipilih;
        }

        $tersimpan = session('peran_aktif');
        if ($tersimpan !== null && in_array($tersimpan, $daftar, true)) {
            return $tersimpan;
        }

        foreach ($urutan as $kandidat) {
            if (in_array($kandidat, $daftar, true)) {
                return $kandidat;
            }
        }

        return 'resepsionis';
    }

    private function dashboardResepsionis(Pengguna $pengguna, string $peranAktif): View
    {
        $hariIni = today();
        $kemarin = $hariIni->copy()->subDay();

        $totalPasien = Pasien::query()->count();
        $pasienBaruBulanIni = Pasien::query()->whereBetween('dibuat_pada', [now()->startOfMonth(), now()])->count();
        $pasienBulanLalu = Pasien::query()->whereBetween('dibuat_pada', [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()])->count();
        $deltaPasien = $this->delta($pasienBaruBulanIni, $pasienBulanLalu);

        $antreanHariIni = Kunjungan::query()->whereDate('tanggal_kunjungan', $hariIni)->count();
        $antreanKemarin = Kunjungan::query()->whereDate('tanggal_kunjungan', $kemarin)->count();
        $sedangDilayani = Kunjungan::query()->whereDate('tanggal_kunjungan', $hariIni)->whereIn('status_kunjungan', ['dipanggil', 'sedang_konsultasi'])->count();
        $selesaiHariIni = Kunjungan::query()->whereDate('tanggal_kunjungan', $hariIni)->where('status_kunjungan', 'selesai')->count();
        $selesaiKemarin = Kunjungan::query()->whereDate('tanggal_kunjungan', $kemarin)->where('status_kunjungan', 'selesai')->count();
        $menungguDipanggil = Kunjungan::query()->whereDate('tanggal_kunjungan', $hariIni)->whereIn('status_kunjungan', ['menunggu', 'dipanggil'])->count();

        return view('dashboard.resepsionis', [
            'pengguna' => $pengguna,
            'peranAktif' => $peranAktif,
            'sapaan' => $this->sapaan(),
            'totalPasien' => $totalPasien,
            'antreanHariIni' => $antreanHariIni,
            'sedangDilayani' => $sedangDilayani,
            'selesaiHariIni' => $selesaiHariIni,
            'pasienBaruBulanIni' => $pasienBaruBulanIni,
            'deltaPasien' => $deltaPasien,
            'deltaAntrean' => $this->delta($antreanHariIni, $antreanKemarin),
            'deltaSelesai' => $this->delta($selesaiHariIni, $selesaiKemarin),
            'menungguDipanggil' => $menungguDipanggil,
            'persenDilayani' => $antreanHariIni > 0 ? (int) round($sedangDilayani / $antreanHariIni * 100) : 0,
            'persenSelesai' => $antreanHariIni > 0 ? (int) round($selesaiHariIni / $antreanHariIni * 100) : 0,
            'pasienHarian' => $this->harian(Pasien::class, 'dibuat_pada'),
            'antreanHarian' => $this->harian(Kunjungan::class, 'tanggal_kunjungan'),
            'selesaiHarian' => $this->harian(Kunjungan::class, 'tanggal_kunjungan', fn ($q) => $q->where('status_kunjungan', 'selesai')),
            'antreanTerbaru' => Kunjungan::query()->with('pasien')->whereDate('tanggal_kunjungan', $hariIni)->orderBy('nomor_antrean')->limit(8)->get(),
            'tindakLanjut' => PemenuhanResep::query()
                ->with(['resep.kunjungan.pasien', 'resep.rincianResep'])
                ->whereHas('resep', fn ($q) => $q->where('status_resep', 'difinalisasi'))
                ->whereIn('status_pemenuhan', ['menunggu', 'sedang_diproses', 'siap_diserahkan', 'diserahkan_sebagian'])
                ->latest('diperbarui_pada')
                ->limit(5)
                ->get(),
            'obatMenipis' => $this->obatMenipis(),
            'grafikArea' => $this->grafikArea(),
        ]);
    }

    private function dashboardDokter(Pengguna $pengguna, string $peranAktif): View
    {
        $hariIni = today();
        $kemarin = $hariIni->copy()->subDay();

        $antreanMenunggu = Kunjungan::query()->whereDate('tanggal_kunjungan', $hariIni)->whereIn('status_kunjungan', ['menunggu', 'dipanggil'])->count();
        $pasienHariIni = Kunjungan::query()->whereDate('tanggal_kunjungan', $hariIni)->count();
        $sedangKonsultasi = Kunjungan::query()->whereDate('tanggal_kunjungan', $hariIni)->where('status_kunjungan', 'sedang_konsultasi')->count();
        $selesaiHariIni = Kunjungan::query()->whereDate('tanggal_kunjungan', $hariIni)->where('status_kunjungan', 'selesai')->count();
        $pasienKemarin = Kunjungan::query()->whereDate('tanggal_kunjungan', $kemarin)->count();
        $selesaiKemarin = Kunjungan::query()->whereDate('tanggal_kunjungan', $kemarin)->where('status_kunjungan', 'selesai')->count();

        $antreanAktif = Kunjungan::query()
            ->with(['pasien', 'rekamMedis', 'dokter.pengguna'])
            ->whereDate('tanggal_kunjungan', $hariIni)
            ->whereIn('status_kunjungan', ['menunggu', 'dipanggil', 'sedang_konsultasi'])
            ->orderBy('nomor_antrean')
            ->get();

        $ruangPeriksa = $antreanAktif->firstWhere('status_kunjungan', StatusKunjungan::SedangKonsultasi)
            ?? $antreanAktif->firstWhere('status_kunjungan', StatusKunjungan::Dipanggil)
            ?? $antreanAktif->firstWhere('status_kunjungan', StatusKunjungan::Menunggu);

        $statusRuangPeriksa = $ruangPeriksa?->status_kunjungan?->value ?? 'kosong';

        $menungguGiliran = $antreanAktif
            ->filter(fn (Kunjungan $item): bool => $item->status_kunjungan === StatusKunjungan::Menunggu)
            ->values();

        return view('dashboard.dokter', [
            'pengguna' => $pengguna,
            'peranAktif' => $peranAktif,
            'sapaan' => $this->sapaan(),
            'antreanMenunggu' => $antreanMenunggu,
            'pasienHariIni' => $pasienHariIni,
            'sedangKonsultasi' => $sedangKonsultasi,
            'selesaiHariIni' => $selesaiHariIni,
            'deltaPasien' => $this->delta($pasienHariIni, $pasienKemarin),
            'deltaSelesai' => $this->delta($selesaiHariIni, $selesaiKemarin),
            'persenKonsultasi' => $pasienHariIni > 0 ? (int) round($sedangKonsultasi / $pasienHariIni * 100) : 0,
            'persenSelesai' => $pasienHariIni > 0 ? (int) round($selesaiHariIni / $pasienHariIni * 100) : 0,
            'pasienHarian' => $this->harian(Kunjungan::class, 'tanggal_kunjungan'),
            'selesaiHarian' => $this->harian(Kunjungan::class, 'tanggal_kunjungan', fn ($q) => $q->where('status_kunjungan', 'selesai')),
            'antrean' => $antreanAktif,
            'ruangPeriksa' => $ruangPeriksa,
            'statusRuangPeriksa' => $statusRuangPeriksa,
            'menungguGiliran' => $menungguGiliran,
            'drafResep' => Resep::query()->where('status_resep', 'draf')->count(),
            'grafikArea' => $this->grafikArea($pengguna->dokter?->id_dokter),
        ]);
    }

    private function dashboardAdministrator(Pengguna $pengguna, string $peranAktif): View
    {
        $hariIni = today();
        $kemarin = $hariIni->copy()->subDay();

        $totalPasien = Pasien::query()->count();
        $pasienBaruBulanIni = Pasien::query()->whereBetween('dibuat_pada', [now()->startOfMonth(), now()])->count();
        $pasienBulanLalu = Pasien::query()->whereBetween('dibuat_pada', [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()])->count();

        $kunjunganHariIni = Kunjungan::query()->whereDate('tanggal_kunjungan', $hariIni)->count();
        $kunjunganKemarin = Kunjungan::query()->whereDate('tanggal_kunjungan', $kemarin)->count();
        $kunjunganMenunggu = Kunjungan::query()->whereDate('tanggal_kunjungan', $hariIni)->whereIn('status_kunjungan', ['menunggu', 'dipanggil'])->count();
        $kunjunganSelesaiHariIni = Kunjungan::query()->whereDate('tanggal_kunjungan', $hariIni)->where('status_kunjungan', 'selesai')->count();

        $totalPengguna = Pengguna::query()->count();
        $penggunaDokter = Pengguna::query()->whereHas('peran', fn ($q) => $q->where('nama_peran', 'dokter'))->count();
        $penggunaResepsionis = Pengguna::query()->whereHas('peran', fn ($q) => $q->where('nama_peran', 'resepsionis'))->count();
        $penggunaAktif = Pengguna::query()->where('status_aktif', true)->count();
        $penggunaBaruBulanIni = Pengguna::query()->whereBetween('dibuat_pada', [now()->startOfMonth(), now()])->count();
        $penggunaBulanLalu = Pengguna::query()->whereBetween('dibuat_pada', [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()])->count();

        $resepHariIni = Resep::query()->whereDate('difinalisasi_pada', $hariIni)->count();
        $resepKemarin = Resep::query()->whereDate('difinalisasi_pada', $kemarin)->count();
        $resepTindakLanjut = PemenuhanResep::query()
            ->whereHas('resep', fn ($q) => $q->where('status_resep', 'difinalisasi'))
            ->whereIn('status_pemenuhan', ['menunggu', 'sedang_diproses', 'siap_diserahkan', 'diserahkan_sebagian'])
            ->count();

        return view('dashboard.administrator', [
            'pengguna' => $pengguna,
            'peranAktif' => $peranAktif,
            'sapaan' => $this->sapaan(),
            'totalPasien' => $totalPasien,
            'kunjunganHariIni' => $kunjunganHariIni,
            'totalPengguna' => $totalPengguna,
            'resepHariIni' => $resepHariIni,
            'pasienBaruBulanIni' => $pasienBaruBulanIni,
            'deltaPasien' => $this->delta($pasienBaruBulanIni, $pasienBulanLalu),
            'deltaKunjungan' => $this->delta($kunjunganHariIni, $kunjunganKemarin),
            'kunjunganMenunggu' => $kunjunganMenunggu,
            'kunjunganSelesaiHariIni' => $kunjunganSelesaiHariIni,
            'penggunaDokter' => $penggunaDokter,
            'penggunaResepsionis' => $penggunaResepsionis,
            'penggunaAktif' => $penggunaAktif,
            'penggunaBaruBulanIni' => $penggunaBaruBulanIni,
            'deltaPengguna' => $this->delta($penggunaBaruBulanIni, $penggunaBulanLalu),
            'deltaResep' => $this->delta($resepHariIni, $resepKemarin),
            'resepTindakLanjut' => $resepTindakLanjut,
            'pasienHarian' => $this->harian(Pasien::class, 'dibuat_pada'),
            'kunjunganHarian' => $this->harian(Kunjungan::class, 'tanggal_kunjungan'),
            'resepHarian' => $this->harian(Resep::class, 'difinalisasi_pada'),
            'penggunaHarian' => $this->harian(Pengguna::class, 'dibuat_pada'),
            'grafikKunjungan' => $this->grafikKunjungan(),
            'grafikArea' => $this->grafikArea(),
            'obatMenipis' => $this->obatMenipis(),
            'timPraktik' => $this->timPraktik(),
            'tindakLanjutResep' => $this->tindakLanjutResep(),
            'aktivitasTerbaru' => CatatanAktivitas::query()->with('pengguna')->latest('dibuat_pada')->limit(8)->get(),
        ]);
    }

    private function delta(int $sekarang, int $sebelum): float
    {
        if ($sebelum === 0) {
            return $sekarang > 0 ? 100.0 : 0.0;
        }

        return round((($sekarang - $sebelum) / $sebelum) * 100, 1);
    }

    /**
     * @param  class-string<Model>  $model
     * @param  (callable(\Illuminate\Database\Eloquent\Builder<*>): void)|null  $kondisi
     * @return array<int, int>
     */
    private function harian(string $model, string $kolom, ?callable $kondisi = null): array
    {
        $data = [];

        for ($i = 6; $i >= 0; $i--) {
            $query = $model::query()->whereDate($kolom, today()->subDays($i));

            if ($kondisi !== null) {
                $kondisi($query);
            }

            $data[] = $query->count();
        }

        return $data;
    }

    /**
     * Obat aktif yang stoknya habis atau berada pada/di bawah batas minimum.
     *
     * @return array{daftar: Collection<int, Obat>, total: int}
     */
    private function obatMenipis(): array
    {
        $query = Obat::query()
            ->aktif()
            ->perluRestock();

        $total = (clone $query)->count();

        $daftar = $query
            ->urutPrioritasRestock()
            ->limit(10)
            ->get();

        return ['daftar' => $daftar, 'total' => $total];
    }

    /**
     * Seluruh petugas terdaftar beserta status presence terbaru.
     * Sumber tunggal data widget dan endpoint polling: LayananPresence.
     *
     * @return array<string, mixed>
     */
    private function timPraktik(): array
    {
        return $this->presence->ringkasTimPraktik();
    }

    /**
     * @return array{daftar: Collection<int, PemenuhanResep>, jumlah: int}
     */
    private function tindakLanjutResep(): array
    {
        $status = [
            StatusPemenuhan::Menunggu->value,
            StatusPemenuhan::SedangDiproses->value,
            StatusPemenuhan::SiapDiserahkan->value,
            StatusPemenuhan::DirujukKeApotekLuar->value,
            StatusPemenuhan::Terhambat->value,
        ];

        $query = PemenuhanResep::query()
            ->with(['resep.kunjungan.pasien'])
            ->whereIn('status_pemenuhan', $status);

        return [
            'daftar' => (clone $query)->latest('diperbarui_pada')->limit(3)->get(),
            'jumlah' => (clone $query)->count(),
        ];
    }

    /**
     * @return array{tujuh: array<string, mixed>, tigaPuluh: array<string, mixed>}
     */
    private function grafikArea(?int $idDokter = null): array
    {
        return [
            'tujuh' => $this->areaPeriode(7, $idDokter),
            'tigaPuluh' => $this->areaPeriode(30, $idDokter),
        ];
    }

    /**
     * @return array{label: array<int, string>, jumlah: array<int, int>, total: int, sebelumnya: int, persen: float, naik: bool}
     */
    private function areaPeriode(int $hari, ?int $idDokter = null): array
    {
        $label = [];
        $jumlah = [];
        $total = 0;
        $sebelumnya = 0;

        for ($i = $hari - 1; $i >= 0; $i--) {
            $tanggal = today()->subDays($i);
            $label[] = $hari <= 7
                ? $tanggal->locale('id')->translatedFormat('D')
                : $tanggal->locale('id')->translatedFormat('j M');
            $nilai = $this->hitungKunjungan($tanggal, $idDokter);
            $jumlah[] = $nilai;
            $total += $nilai;
        }

        for ($i = ($hari * 2) - 1; $i >= $hari; $i--) {
            $sebelumnya += $this->hitungKunjungan(today()->subDays($i), $idDokter);
        }

        $persen = $sebelumnya > 0
            ? (($total - $sebelumnya) / $sebelumnya) * 100
            : ($total > 0 ? 100.0 : 0.0);

        return [
            'label' => $label,
            'jumlah' => $jumlah,
            'total' => $total,
            'sebelumnya' => $sebelumnya,
            'persen' => round($persen, 1),
            'naik' => $total >= $sebelumnya,
        ];
    }

    private function hitungKunjungan(CarbonInterface $tanggal, ?int $idDokter): int
    {
        return Kunjungan::query()
            ->whereDate('tanggal_kunjungan', $tanggal)
            ->when($idDokter !== null, fn ($q) => $q->where('id_dokter', $idDokter))
            ->count();
    }

    /**
     * @return array{tujuh: array<string, mixed>, tigaPuluh: array<string, mixed>, sembilanPuluh: array<string, mixed>}
     */
    private function grafikKunjungan(): array
    {
        return [
            'tujuh' => $this->kunjunganPeriode(7),
            'tigaPuluh' => $this->kunjunganPeriode(30),
            'sembilanPuluh' => $this->kunjunganPeriode(90),
        ];
    }

    /**
     * @return array{label: array<int, string>, jumlah: array<int, int>, total: int, rata: float}
     */
    private function kunjunganPeriode(int $hari): array
    {
        $label = [];
        $jumlah = [];

        for ($i = $hari - 1; $i >= 0; $i--) {
            $tanggal = today()->subDays($i);
            $label[] = $hari <= 7
                ? $tanggal->locale('id')->translatedFormat('D')
                : $tanggal->locale('id')->translatedFormat('j M');
            $jumlah[] = Kunjungan::query()->whereDate('tanggal_kunjungan', $tanggal)->count();
        }

        $total = array_sum($jumlah);

        return [
            'label' => $label,
            'jumlah' => $jumlah,
            'total' => $total,
            'rata' => $hari > 0 ? round($total / $hari, 1) : 0.0,
        ];
    }

    private function sapaan(): string
    {
        return match (true) {
            now()->hour < 11 => 'Selamat pagi',
            now()->hour < 15 => 'Selamat siang',
            now()->hour < 19 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }
}
