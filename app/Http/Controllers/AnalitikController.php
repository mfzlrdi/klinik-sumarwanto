<?php

namespace App\Http\Controllers;

use App\Services\LayananAnalitik;
use App\Support\PenulisXlsx;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalitikController extends Controller
{
    public function __construct(private LayananAnalitik $analitik) {}

    public function index(Request $request): View
    {
        $this->pastikanAdministrator($request);

        [$tahun, $bulan] = $this->filter($request);

        return view('analitik.index', $this->analitik->ringkas($tahun, $bulan));
    }

    public function csv(Request $request): StreamedResponse
    {
        $this->pastikanAdministrator($request);

        [$tahun, $bulan] = $this->filter($request);
        $data = $this->analitik->ringkas($tahun, $bulan);
        $baris = $this->barisEkspor($data);

        return response()->streamDownload(function () use ($baris): void {
            $keluaran = fopen('php://output', 'w');

            if ($keluaran === false) {
                return;
            }

            fwrite($keluaran, "\xEF\xBB\xBF");

            foreach ($baris as $row) {
                fputcsv($keluaran, $row, ',', '"', '');
            }

            fclose($keluaran);
        }, $this->namaBerkas($tahun, $bulan, 'csv'), ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function excel(Request $request): StreamedResponse
    {
        $this->pastikanAdministrator($request);

        [$tahun, $bulan] = $this->filter($request);
        $data = $this->analitik->ringkas($tahun, $bulan);
        $baris = $this->barisEkspor($data);

        return response()->streamDownload(function () use ($baris): void {
            echo PenulisXlsx::buat($baris, 'Analitik Praktik');
        }, $this->namaBerkas($tahun, $bulan, 'xlsx'), ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function pastikanAdministrator(Request $request): void
    {
        abort_unless($request->user()?->memilikiPeran('administrator'), 403);
    }

    /**
     * @return array{0: int, 1: int|null}
     */
    private function filter(Request $request): array
    {
        $tahun = (int) $request->query('tahun', now()->year);
        $tahun = max(2000, min((int) now()->year + 1, $tahun));

        $bulan = $request->query('bulan');
        $bulan = $bulan !== null && $bulan !== '' ? (int) $bulan : null;

        if ($bulan !== null && ($bulan < 1 || $bulan > 12)) {
            $bulan = null;
        }

        return [$tahun, $bulan];
    }

    private function namaBerkas(int $tahun, ?int $bulan, string $ekstensi): string
    {
        return 'analitik-praktik-'.$tahun.($bulan ? '-'.str_pad((string) $bulan, 2, '0', STR_PAD_LEFT) : '').'.'.$ekstensi;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, array<int, string|int|float|null>>
     */
    private function barisEkspor(array $data): array
    {
        $bulan = $data['bulan']
            ? Carbon::create((int) $data['tahun'], (int) $data['bulan'], 1)->translatedFormat('F')
            : 'Sepanjang tahun';

        $baris = [
            ['Analitik Praktik', 'Tahun '.$data['tahun'], 'Bulan '.$bulan],
            [],
            ['Ringkasan'],
            ['Kunjungan dilayani', $data['ringkasan']['dilayani']],
            ['Total kunjungan', $data['ringkasan']['total']],
            ['Pasien unik', $data['ringkasan']['pasien_unik']],
            ['Pasien baru', $data['ringkasan']['pasien_baru']],
            ['Hari praktik', $data['ringkasan']['hari_praktik']],
            ['Rata-rata pasien per hari', $data['ringkasan']['rata_pasien_per_hari']],
            ['Rata-rata tunggu (menit)', $data['ringkasan']['rata_tunggu'] ?? ''],
            ['Rata-rata konsultasi (menit)', $data['ringkasan']['rata_konsultasi'] ?? ''],
            ['Resep final', $data['ringkasan']['resep_total']],
            ['Resep tuntas', $data['ringkasan']['resep_tuntas']],
            ['Persentase tuntas (%)', $data['ringkasan']['persen_tuntas']],
            [],
            ['Tren kunjungan bulanan'],
            ['Bulan', 'Dilayani', 'Dibatalkan', 'Pasien baru'],
        ];

        foreach ($data['tren'] as $item) {
            $baris[] = [$item['label'], $item['dilayani'], $item['dibatalkan'], $item['pasien_baru']];
        }

        $baris[] = [];
        $baris[] = ['Demografi pasien - jenis kelamin'];
        $baris[] = ['Jenis kelamin', 'Jumlah'];

        foreach ($data['demografi']['jenis']['label'] as $i => $label) {
            $baris[] = [$label, $data['demografi']['jenis']['nilai'][$i]];
        }

        $baris[] = [];
        $baris[] = ['Demografi pasien - kelompok usia'];
        $baris[] = ['Kelompok usia', 'Jumlah'];

        foreach ($data['demografi']['usia']['label'] as $i => $label) {
            $baris[] = [$label, $data['demografi']['usia']['nilai'][$i]];
        }

        $baris[] = [];
        $baris[] = ['Pola hari praktik'];
        $baris[] = ['Hari', 'Rata-rata pasien'];

        foreach ($data['pola_hari'] as $item) {
            $baris[] = [$item['label'], $item['nilai']];
        }

        $baris[] = [];
        $baris[] = ['Jam kedatangan'];
        $baris[] = ['Jam', 'Jumlah'];

        foreach ($data['jam']['label'] as $i => $label) {
            $baris[] = [$label, $data['jam']['nilai'][$i]];
        }

        $baris[] = [];
        $baris[] = ['Waktu tunggu & konsultasi per bulan'];
        $baris[] = ['Bulan', 'Tunggu (menit)', 'Konsultasi (menit)'];

        foreach ($data['waktu'] as $item) {
            $baris[] = [$item['label'], $item['tunggu'], $item['konsultasi']];
        }

        $baris[] = [];
        $baris[] = ['Obat paling sering diresepkan'];
        $baris[] = ['Obat', 'Jumlah'];

        foreach ($data['obat']['label'] as $i => $label) {
            $baris[] = [$label, $data['obat']['nilai'][$i]];
        }

        $baris[] = [];
        $baris[] = ['Diagnosa utama terbanyak'];
        $baris[] = ['Diagnosa', 'Jumlah'];

        foreach ($data['diagnosa']['label'] as $i => $label) {
            $baris[] = [$label, $data['diagnosa']['nilai'][$i]];
        }

        $baris[] = [];
        $baris[] = ['Status tindak lanjut obat'];
        $baris[] = ['Status', 'Jumlah'];

        foreach ($data['status_obat']['label'] as $i => $label) {
            $baris[] = [$label, $data['status_obat']['nilai'][$i]];
        }

        return $baris;
    }
}
