<?php

namespace App\Http\Controllers;

use App\Models\Kunjungan;
use App\Models\Obat;
use App\Models\RekamMedis;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ViewErrorBag;

class PemeriksaanController extends Controller
{
    /** @var list<string> */
    public const TAB_VALID = ['riwayat', 'rme', 'resep', 'surat'];

    /** @var array<string, string> */
    private const ALIAS_TAB = [
        'surat-sakit' => 'surat',
    ];

    public function show(Request $request, Kunjungan $kunjungan): View
    {
        Gate::authorize('view', $kunjungan);

        $kunjungan->load([
            'pasien',
            'dokter.pengguna',
            'rekamMedis.diagnosa',
            'rekamMedis.tindakanMedis',
            'resep.rincianResep',
            'resep.pemenuhanResep',
            'suratKeteranganSakit.dokter.pengguna',
        ]);

        $riwayat = RekamMedis::query()
            ->with(['kunjungan.dokter.pengguna', 'diagnosa'])
            ->whereHas('kunjungan', fn ($q) => $q->where('id_pasien', $kunjungan->id_pasien)->where('id_kunjungan', '!=', $kunjungan->id_kunjungan))
            ->latest('dibuat_pada')
            ->limit(10)
            ->get();

        $hasilTab = $this->tentukanTabAktif($request);

        return view('pemeriksaan.show', [
            'kunjungan' => $kunjungan,
            'riwayat' => $riwayat,
            'obat' => Obat::query()->where('status_aktif', true)->orderBy('nama_obat')->get(),
            'tabAktif' => $hasilTab['tab'],
            'tabEksplisit' => $hasilTab['eksplisit'],
        ]);
    }

    /**
     * Menentukan tab aktif awal dari error validasi, parameter URL, atau flash session.
     *
     * @return array{tab: string, eksplisit: bool}
     */
    private function tentukanTabAktif(Request $request): array
    {
        $errors = $request->session()->get('errors');

        if ($errors instanceof ViewErrorBag && $errors->any()) {
            if ($errors->hasAny(['tanggal_mulai', 'tanggal_selesai', 'diagnosa_ringkas', 'keterangan'])) {
                return ['tab' => 'surat', 'eksplisit' => true];
            }

            if ($errors->hasAny(['rincian', 'rincian.*', 'catatan_resep'])) {
                return ['tab' => 'resep', 'eksplisit' => true];
            }

            if ($errors->hasAny(['hasil_pemeriksaan', 'rencana_terapi', 'catatan_klinis', 'tanda_vital', 'tanda_vital.*', 'diagnosa', 'diagnosa.*', 'tindakan', 'tindakan.*'])) {
                return ['tab' => 'rme', 'eksplisit' => true];
            }
        }

        $tabQuery = $this->normalisasiTab($request->query('tab'));
        if ($tabQuery !== null) {
            return ['tab' => $tabQuery, 'eksplisit' => true];
        }

        $tabSesi = $this->normalisasiTab($request->session()->get('active_tab'));
        if ($tabSesi !== null) {
            return ['tab' => $tabSesi, 'eksplisit' => true];
        }

        return ['tab' => 'rme', 'eksplisit' => false];
    }

    private function normalisasiTab(mixed $nilai): ?string
    {
        if (! is_string($nilai)) {
            return null;
        }

        $bersih = strtolower(trim($nilai));
        $bersih = self::ALIAS_TAB[$bersih] ?? $bersih;

        return in_array($bersih, self::TAB_VALID, true) ? $bersih : null;
    }
}
