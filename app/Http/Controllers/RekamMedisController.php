<?php

namespace App\Http\Controllers;

use App\Enums\JenisAktivitas;
use App\Enums\StatusRekamMedis;
use App\Models\CatatanAktivitas;
use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\RekamMedis;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RekamMedisController extends Controller
{
    public function show(RekamMedis $rekamMedis): View
    {
        Gate::authorize('view', $rekamMedis);

        $rekamMedis->load([
            'kunjungan.pasien',
            'kunjungan.resep.rincianResep',
            'kunjungan.resep.pemenuhanResep',
            'dokter.pengguna',
            'diagnosa',
            'tindakanMedis',
            'resep.rincianResep',
            'resep.pemenuhanResep',
        ]);

        $riwayat = RekamMedis::query()
            ->with(['kunjungan', 'dokter.pengguna', 'diagnosa'])
            ->whereHas('kunjungan', fn ($query) => $query->where('id_pasien', $rekamMedis->kunjungan->id_pasien))
            ->whereKeyNot($rekamMedis->id_rekam_medis)
            ->latest('dibuat_pada')
            ->limit(5)
            ->get();

        return view('rekam-medis.show', [
            'rekamMedis' => $rekamMedis,
            'riwayat' => $riwayat,
        ]);
    }

    public function create(Kunjungan $kunjungan): View
    {
        Gate::authorize('create', RekamMedis::class);

        abort_if($kunjungan->rekamMedis()->exists(), 409, 'Catatan medis untuk kunjungan ini sudah dibuat.');

        $kunjungan->load('pasien');

        return view('rekam-medis.create', ['kunjungan' => $kunjungan]);
    }

    public function store(Request $request, Kunjungan $kunjungan): RedirectResponse
    {
        Gate::authorize('create', RekamMedis::class);

        abort_if($kunjungan->rekamMedis()->exists(), 409);

        $data = $this->validasi($request);

        $rekamMedis = DB::transaction(function () use ($kunjungan, $data, $request): RekamMedis {
            $rekamMedis = RekamMedis::query()->create([
                'id_kunjungan' => $kunjungan->id_kunjungan,
                'id_dokter' => $this->dokterAktif($request),
                'hasil_pemeriksaan' => $data['hasil_pemeriksaan'] ?? null,
                'tanda_vital' => $this->bersihkanTandaVital($data['tanda_vital'] ?? null),
                'catatan_klinis' => $data['catatan_klinis'] ?? null,
                'rencana_terapi' => $data['rencana_terapi'] ?? null,
                'status_rekam_medis' => StatusRekamMedis::Draf->value,
            ]);

            $this->simpanDiagnosa($rekamMedis, $data['diagnosa'] ?? []);
            $this->simpanTindakan($rekamMedis, $data['tindakan'] ?? []);

            return $rekamMedis;
        });

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Buat, 'rekam_medis', $rekamMedis->id_rekam_medis);

        $konteksPemeriksaan = $request->string('konteks')->toString() === 'pemeriksaan';
        $tujuan = $konteksPemeriksaan
            ? route('pemeriksaan.show', $kunjungan)
            : route('rekam-medis.show', $rekamMedis);

        $respons = redirect($tujuan)
            ->with('toast', ['jenis' => 'sukses', 'judul' => 'Catatan tersimpan', 'pesan' => 'Catatan pemeriksaan berhasil disimpan sebagai draf.']);

        return $konteksPemeriksaan ? $respons->with('active_tab', 'rme') : $respons;
    }

    public function edit(RekamMedis $rekamMedis): View
    {
        Gate::authorize('update', $rekamMedis);

        abort_if($rekamMedis->status_rekam_medis?->value === 'difinalisasi', 403, 'Catatan yang sudah difinalisasi tidak dapat diubah.');

        $rekamMedis->load(['kunjungan.pasien', 'diagnosa', 'tindakanMedis']);

        return view('rekam-medis.edit', ['rekamMedis' => $rekamMedis]);
    }

    public function update(Request $request, RekamMedis $rekamMedis): RedirectResponse
    {
        Gate::authorize('update', $rekamMedis);

        abort_if($rekamMedis->status_rekam_medis?->value === 'difinalisasi', 403);

        $data = $this->validasi($request);

        DB::transaction(function () use ($rekamMedis, $data): void {
            $rekamMedis->update([
                'hasil_pemeriksaan' => $data['hasil_pemeriksaan'] ?? null,
                'tanda_vital' => $this->bersihkanTandaVital($data['tanda_vital'] ?? null),
                'catatan_klinis' => $data['catatan_klinis'] ?? null,
                'rencana_terapi' => $data['rencana_terapi'] ?? null,
            ]);

            $rekamMedis->diagnosa()->delete();
            $rekamMedis->tindakanMedis()->delete();

            $this->simpanDiagnosa($rekamMedis, $data['diagnosa'] ?? []);
            $this->simpanTindakan($rekamMedis, $data['tindakan'] ?? []);
        });

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Perbarui, 'rekam_medis', $rekamMedis->id_rekam_medis);

        $konteksPemeriksaan = $request->string('konteks')->toString() === 'pemeriksaan';
        $tujuan = $konteksPemeriksaan
            ? route('pemeriksaan.show', $rekamMedis->id_kunjungan)
            : route('rekam-medis.show', $rekamMedis);

        $respons = redirect($tujuan)
            ->with('toast', ['jenis' => 'sukses', 'judul' => 'Catatan diperbarui', 'pesan' => 'Perubahan catatan pemeriksaan berhasil disimpan.']);

        return $konteksPemeriksaan ? $respons->with('active_tab', 'rme') : $respons;
    }

    public function finalisasi(Request $request, RekamMedis $rekamMedis): RedirectResponse
    {
        Gate::authorize('finalisasi', $rekamMedis);

        $rekamMedis->forceFill([
            'status_rekam_medis' => StatusRekamMedis::Difinalisasi->value,
            'difinalisasi_pada' => now(),
        ])->save();

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Finalisasi, 'rekam_medis', $rekamMedis->id_rekam_medis);

        return back()
            ->with('active_tab', 'rme')
            ->with('toast', ['jenis' => 'sukses', 'judul' => 'Catatan difinalisasi', 'pesan' => 'Catatan medis telah difinalisasi dan tidak dapat diubah.']);
    }

    /**
     * Memvalidasi input rekam medis, menyaring baris kosong repeater, dan membatasi tanda vital pada 4 indikator utama.
     *
     * @return array<string, mixed>
     */
    private function validasi(Request $request): array
    {
        $diagnosa = collect($request->input('diagnosa', []))
            ->filter(fn (mixed $item): bool => is_array($item) && (
                filled($item['nama_diagnosa'] ?? null)
                || filled($item['kode_diagnosa'] ?? null)
                || filled($item['catatan_diagnosa'] ?? null)
            ))
            ->values()
            ->all();

        $tindakan = collect($request->input('tindakan', []))
            ->filter(fn (mixed $item): bool => is_array($item) && (
                filled($item['nama_tindakan'] ?? null)
                || filled($item['catatan_tindakan'] ?? null)
            ))
            ->values()
            ->all();

        $request->merge([
            'diagnosa' => $diagnosa,
            'tindakan' => $tindakan,
        ]);

        return $request->validate([
            'hasil_pemeriksaan' => ['nullable', 'string', 'max:5000'],
            'catatan_klinis' => ['nullable', 'string', 'max:5000'],
            'rencana_terapi' => ['nullable', 'string', 'max:5000'],
            'tanda_vital' => ['nullable', 'array'],
            'tanda_vital.tekanan_darah' => ['nullable', 'string', 'max:20', 'regex:/^\d{2,3}\s*\/\s*\d{2,3}$/'],
            'tanda_vital.suhu' => ['nullable', 'numeric', 'between:30,45'],
            'tanda_vital.berat_badan' => ['nullable', 'numeric', 'between:1,300'],
            'tanda_vital.tinggi_badan' => ['nullable', 'numeric', 'between:30,250'],
            'diagnosa' => ['nullable', 'array'],
            'diagnosa.*.nama_diagnosa' => ['required_with:diagnosa', 'string', 'max:255'],
            'diagnosa.*.jenis_diagnosa' => ['nullable', 'in:utama,tambahan'],
            'diagnosa.*.kode_diagnosa' => ['nullable', 'string', 'max:20'],
            'diagnosa.*.catatan_diagnosa' => ['nullable', 'string', 'max:1000'],
            'tindakan' => ['nullable', 'array'],
            'tindakan.*.nama_tindakan' => ['required_with:tindakan', 'string', 'max:255'],
            'tindakan.*.catatan_tindakan' => ['nullable', 'string', 'max:1000'],
        ], [
            'tanda_vital.tekanan_darah.regex' => 'Format tekanan darah harus sistolik/diastolik, contoh: 120/80.',
            'tanda_vital.suhu.numeric' => 'Suhu tubuh harus berupa angka, contoh: 36.5.',
            'tanda_vital.suhu.between' => 'Suhu tubuh harus berada di antara 30 hingga 45 °C.',
            'tanda_vital.berat_badan.numeric' => 'Berat badan harus berupa angka, contoh: 60.',
            'tanda_vital.berat_badan.between' => 'Berat badan harus berada di antara 1 hingga 300 kg.',
            'tanda_vital.tinggi_badan.numeric' => 'Tinggi badan harus berupa angka, contoh: 165.',
            'tanda_vital.tinggi_badan.between' => 'Tinggi badan harus berada di antara 30 hingga 250 cm.',
            'diagnosa.*.nama_diagnosa.required_with' => 'Nama diagnosa wajib diisi bila menambahkan baris diagnosa.',
            'tindakan.*.nama_tindakan.required_with' => 'Nama tindakan wajib diisi bila menambahkan baris tindakan.',
        ], [
            'hasil_pemeriksaan' => 'hasil pemeriksaan',
            'catatan_klinis' => 'catatan klinis',
            'rencana_terapi' => 'rencana terapi',
            'tanda_vital.tekanan_darah' => 'tekanan darah',
            'tanda_vital.suhu' => 'suhu tubuh',
            'tanda_vital.berat_badan' => 'berat badan',
            'tanda_vital.tinggi_badan' => 'tinggi badan',
            'diagnosa.*.nama_diagnosa' => 'nama diagnosa',
            'tindakan.*.nama_tindakan' => 'nama tindakan',
        ]);
    }

    /**
     * Menyaring payload tanda vital agar hanya menyimpan 4 indikator aktif yang terisi.
     *
     * @param  array<string, mixed>|null  $tandaVital
     * @return array<string, string>|null
     */
    private function bersihkanTandaVital(?array $tandaVital): ?array
    {
        if (! is_array($tandaVital)) {
            return null;
        }

        $hasil = [];

        foreach (['tekanan_darah', 'suhu', 'berat_badan', 'tinggi_badan'] as $kunci) {
            $nilai = $tandaVital[$kunci] ?? null;

            if ($nilai === null) {
                continue;
            }

            $bersih = trim((string) $nilai);

            if ($bersih === '') {
                continue;
            }

            if ($kunci === 'tekanan_darah') {
                $bersih = (string) preg_replace('/\s*\/\s*/', '/', $bersih);
            }

            $hasil[$kunci] = $bersih;
        }

        return $hasil !== [] ? $hasil : null;
    }

    private function simpanDiagnosa(RekamMedis $rekamMedis, array $daftar): void
    {
        foreach ($daftar as $item) {
            $rekamMedis->diagnosa()->create([
                'nama_diagnosa' => $item['nama_diagnosa'],
                'jenis_diagnosa' => $item['jenis_diagnosa'] ?? 'utama',
                'kode_diagnosa' => $item['kode_diagnosa'] ?? null,
                'catatan_diagnosa' => $item['catatan_diagnosa'] ?? null,
            ]);
        }
    }

    private function simpanTindakan(RekamMedis $rekamMedis, array $daftar): void
    {
        foreach ($daftar as $item) {
            $rekamMedis->tindakanMedis()->create([
                'nama_tindakan' => $item['nama_tindakan'],
                'catatan_tindakan' => $item['catatan_tindakan'] ?? null,
            ]);
        }
    }

    private function dokterAktif(Request $request): ?int
    {
        return Dokter::query()->where('id_pengguna', $request->user()->id_pengguna)->value('id_dokter');
    }
}
