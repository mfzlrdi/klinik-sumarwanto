<?php

namespace App\Http\Controllers;

use App\Enums\StatusKunjungan;
use App\Http\Controllers\Concerns\MengurutkanTabel;
use App\Models\Diagnosa;
use App\Models\Kunjungan;
use App\Models\Pasien;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    use MengurutkanTabel;

    public function __invoke(Request $request): View
    {
        Gate::authorize('viewAny', Pasien::class);

        $pengguna = $request->user();
        abort_unless($pengguna->memilikiPeran('administrator', 'dokter'), 403);

        [$dari, $sampai, $status] = $this->filter($request);

        $dasar = $this->rentang(Kunjungan::query(), $dari, $sampai);
        $dasarStatus = (clone $dasar)->when($status !== '', fn ($q) => $q->where('status_kunjungan', $status));

        $kunjungan = (clone $dasarStatus)
            ->with(['pasien', 'dokter.pengguna', 'rekamMedis.diagnosa']);

        $kunjungan = $this->urutkan($request, $kunjungan, ['tanggal_kunjungan', 'nomor_antrean', 'dibuat_pada', 'status_kunjungan'], 'tanggal_kunjungan', 'desc')
            ->paginate($this->perPage())
            ->withQueryString();

        $ringkasan = [
            'total_kunjungan' => (clone $dasarStatus)->count(),
            'selesai' => (clone $dasarStatus)->where('status_kunjungan', 'selesai')->count(),
            'dibatalkan' => (clone $dasarStatus)->where('status_kunjungan', 'dibatalkan')->count(),
            'pasien_unik' => (clone $dasarStatus)->distinct()->count('id_pasien'),
            'rata_tunggu' => $this->rataRataDurasi(clone $dasarStatus, 'dibuat_pada', 'dipanggil_pada'),
            'rata_konsultasi' => $this->rataRataDurasi(clone $dasarStatus, 'mulai_konsultasi_pada', 'selesai_pada'),
        ];

        return view('laporan.index', [
            'kunjungan' => $kunjungan,
            'ringkasan' => $ringkasan,
            'grafikHarian' => $this->grafikHarian($dari, $sampai, $status),
            'komposisiStatus' => $this->komposisiStatus($dari, $sampai),
            'diagnosaTerbanyak' => $this->diagnosaTerbanyak($dari, $sampai, $status),
            'dari' => $dari,
            'sampai' => $sampai,
            'status' => $status,
        ]);
    }

    public function cetak(Request $request): View
    {
        $pengguna = $request->user();
        abort_unless($pengguna->memilikiPeran('administrator', 'dokter'), 403);

        [$dari, $sampai, $status] = $this->filter($request);

        $dasar = $this->rentang(Kunjungan::query(), $dari, $sampai)
            ->when($status !== '', fn ($q) => $q->where('status_kunjungan', $status));

        $rataTunggu = $this->rataRataDurasi(clone $dasar, 'dibuat_pada', 'dipanggil_pada');
        $rataKonsultasi = $this->rataRataDurasi(clone $dasar, 'mulai_konsultasi_pada', 'selesai_pada');

        $kunjungan = (clone $dasar)
            ->with(['pasien', 'dokter.pengguna', 'rekamMedis.diagnosa'])
            ->orderBy('tanggal_kunjungan')
            ->orderBy('nomor_antrean')
            ->get();

        $ringkasan = [
            'total_kunjungan' => $kunjungan->count(),
            'selesai' => $kunjungan->where('status_kunjungan', StatusKunjungan::Selesai)->count(),
            'dibatalkan' => $kunjungan->where('status_kunjungan', StatusKunjungan::Dibatalkan)->count(),
            'pasien_unik' => $kunjungan->pluck('id_pasien')->unique()->count(),
            'rata_tunggu' => $rataTunggu,
            'rata_konsultasi' => $rataKonsultasi,
        ];

        return view('laporan.cetak', [
            'kunjungan' => $kunjungan,
            'ringkasan' => $ringkasan,
            'diagnosaTerbanyak' => $this->diagnosaTerbanyak($dari, $sampai, $status),
            'dari' => $dari,
            'sampai' => $sampai,
            'status' => $status,
        ]);
    }

    public function ekspor(Request $request): StreamedResponse
    {
        $pengguna = $request->user();
        abort_unless($pengguna->memilikiPeran('administrator', 'dokter'), 403);

        [$dari, $sampai, $status] = $this->filter($request);

        $query = $this->rentang(Kunjungan::query(), $dari, $sampai)
            ->with(['pasien', 'dokter.pengguna', 'rekamMedis.diagnosa'])
            ->when($status !== '', fn ($q) => $q->where('status_kunjungan', $status))
            ->orderBy('tanggal_kunjungan')
            ->orderBy('nomor_antrean');

        $namaBerkas = 'laporan-kunjungan-'.$dari.'-'.$sampai.'.csv';

        return response()->streamDownload(function () use ($query): void {
            $keluaran = fopen('php://output', 'w');

            if ($keluaran === false) {
                return;
            }

            fwrite($keluaran, "\xEF\xBB\xBF");
            fputcsv($keluaran, ['Tanggal', 'Antrean', 'Pasien', 'Keluhan awal', 'Diagnosa utama', 'Waktu daftar', 'Dokter', 'Status'], ',', '"', '');

            $query->chunk(200, function ($daftar) use ($keluaran): void {
                foreach ($daftar as $item) {
                    $diagnosa = $item->diagnosaUtama();

                    fputcsv($keluaran, [
                        $item->tanggal_kunjungan?->format('Y-m-d'),
                        $item->kodeAntrean(),
                        $item->pasien?->nama_lengkap,
                        $item->keluhan_awal,
                        $diagnosa ? trim(($diagnosa->kode_diagnosa ? $diagnosa->kode_diagnosa.' ' : '').$diagnosa->nama_diagnosa) : '',
                        $item->dibuat_pada?->format('H:i'),
                        $item->dokter?->pengguna?->nama_lengkap,
                        $item->status_kunjungan?->label(),
                    ], ',', '"', '');
                }
            });

            fclose($keluaran);
        }, $namaBerkas, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function filter(Request $request): array
    {
        $dari = ($request->date('dari') ?? today()->startOfMonth())->format('Y-m-d');
        $sampai = ($request->date('sampai') ?? today())->format('Y-m-d');
        $status = $request->string('status')->toString();

        if ($dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        return [$dari, $sampai, $status];
    }

    private function rentang(Builder $query, string $dari, string $sampai, string $kolom = 'tanggal_kunjungan'): Builder
    {
        return $query->whereDate($kolom, '>=', $dari)->whereDate($kolom, '<=', $sampai);
    }

    private function rataRataDurasi(Builder $query, string $kolomMulai, string $kolomAkhir): ?int
    {
        $durasi = $query
            ->whereNotNull($kolomMulai)
            ->whereNotNull($kolomAkhir)
            ->get([$kolomMulai, $kolomAkhir])
            ->map(fn (Kunjungan $kunjungan) => $kunjungan->{$kolomMulai}?->diffInMinutes($kunjungan->{$kolomAkhir}))
            ->filter(fn ($menit) => $menit !== null && $menit >= 0);

        return $durasi->isNotEmpty() ? (int) round($durasi->avg()) : null;
    }

    /**
     * @return array{label: array<int, string>, selesai: array<int, int>, proses: array<int, int>, batal: array<int, int>}
     */
    private function grafikHarian(string $dari, string $sampai, string $status): array
    {
        $mulai = Carbon::parse($dari)->startOfDay();
        $akhir = Carbon::parse($sampai)->startOfDay();

        $tanggal = [];

        for ($hari = $mulai->copy(); $hari->lte($akhir); $hari->addDay()) {
            $tanggal[] = $hari->copy();
        }

        $baris = $this->rentang(Kunjungan::query(), $dari, $sampai)
            ->when($status !== '', fn ($q) => $q->where('status_kunjungan', $status))
            ->select('tanggal_kunjungan', 'status_kunjungan')
            ->selectRaw('COUNT(*) as jumlah')
            ->groupBy('tanggal_kunjungan', 'status_kunjungan')
            ->get();

        $peta = [];

        foreach ($baris as $item) {
            $kunci = $item->tanggal_kunjungan?->format('Y-m-d');
            $peta[$kunci][$item->status_kunjungan?->value] = (int) $item->jumlah;
        }

        $label = [];
        $selesai = [];
        $proses = [];
        $batal = [];

        foreach ($tanggal as $hari) {
            $kunci = $hari->format('Y-m-d');
            $label[] = $hari->translatedFormat('d M');
            $selesai[] = $peta[$kunci]['selesai'] ?? 0;
            $proses[] = ($peta[$kunci]['menunggu'] ?? 0) + ($peta[$kunci]['dipanggil'] ?? 0) + ($peta[$kunci]['sedang_konsultasi'] ?? 0);
            $batal[] = $peta[$kunci]['dibatalkan'] ?? 0;
        }

        return ['label' => $label, 'selesai' => $selesai, 'proses' => $proses, 'batal' => $batal];
    }

    /**
     * @return array{label: array<int, string>, nilai: array<int, int>, warna: array<int, string>}
     */
    private function komposisiStatus(string $dari, string $sampai): array
    {
        $baris = $this->rentang(Kunjungan::query(), $dari, $sampai)
            ->select('status_kunjungan')
            ->selectRaw('COUNT(*) as jumlah')
            ->groupBy('status_kunjungan')
            ->get();

        $peta = [];

        foreach ($baris as $item) {
            $peta[$item->status_kunjungan?->value] = (int) $item->jumlah;
        }

        $warna = [
            'menunggu' => '#f59e0b',
            'dipanggil' => '#0ea5e9',
            'sedang_konsultasi' => '#14b8a6',
            'selesai' => '#0f766e',
            'dibatalkan' => '#f43f5e',
        ];

        $label = [];
        $nilai = [];
        $daftarWarna = [];

        foreach (StatusKunjungan::cases() as $status) {
            $label[] = $status->label();
            $nilai[] = $peta[$status->value] ?? 0;
            $daftarWarna[] = $warna[$status->value];
        }

        return ['label' => $label, 'nilai' => $nilai, 'warna' => $daftarWarna];
    }

    /**
     * @return array{label: array<int, string>, nilai: array<int, int>}
     */
    private function diagnosaTerbanyak(string $dari, string $sampai, string $status): array
    {
        $baris = $this->rentang(
            Diagnosa::query()
                ->join('rekam_medis', 'rekam_medis.id_rekam_medis', '=', 'diagnosa.id_rekam_medis')
                ->join('kunjungan', 'kunjungan.id_kunjungan', '=', 'rekam_medis.id_kunjungan'),
            $dari,
            $sampai,
            'kunjungan.tanggal_kunjungan',
        )
            ->when($status !== '', fn ($q) => $q->where('kunjungan.status_kunjungan', $status))
            ->select('diagnosa.kode_diagnosa', 'diagnosa.nama_diagnosa')
            ->selectRaw('COUNT(*) as jumlah')
            ->groupBy('diagnosa.kode_diagnosa', 'diagnosa.nama_diagnosa')
            ->orderByDesc('jumlah')
            ->limit(6)
            ->get();

        $label = [];
        $nilai = [];

        foreach ($baris as $item) {
            $label[] = trim(($item->kode_diagnosa ? $item->kode_diagnosa.' ' : '').$item->nama_diagnosa);
            $nilai[] = (int) $item->jumlah;
        }

        return ['label' => $label, 'nilai' => $nilai];
    }
}
