<?php

namespace App\Http\Controllers;

use App\Enums\JenisAktivitas;
use App\Enums\StatusResep;
use App\Http\Controllers\Concerns\MengurutkanTabel;
use App\Models\CatatanAktivitas;
use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\Obat;
use App\Models\Resep;
use App\Services\LayananResep;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ResepController extends Controller
{
    use MengurutkanTabel;

    public function __construct(private LayananResep $layananResep) {}

    public function index(Request $request): View|Response
    {
        Gate::authorize('viewAny', Resep::class);

        $status = $request->string('status')->toString();
        $cari = $request->string('cari')->trim()->toString();

        $dasarQuery = Resep::query()
            ->with(['kunjungan.pasien', 'dokter.pengguna', 'rincianResep'])
            ->when($status !== '', fn ($q) => $q->where('status_resep', $status));

        $totalSemua = (clone $dasarQuery)->count();

        $resep = (clone $dasarQuery)->when($cari !== '', function ($q) use ($cari): void {
            $q->where(function ($sub) use ($cari): void {
                $sub->where('nomor_resep', 'like', "%{$cari}%")
                    ->orWhereHas('kunjungan.pasien', fn ($p) => $p
                        ->where('nama_lengkap', 'like', "%{$cari}%")
                        ->orWhere('nomor_rekam_medis', 'like', "%{$cari}%"))
                    ->orWhereHas('dokter.pengguna', fn ($d) => $d->where('nama_lengkap', 'like', "%{$cari}%"));
            });
        });

        $resep = $this->urutkan($request, $resep, ['nomor_resep', 'dibuat_pada', 'status_resep'], 'dibuat_pada', 'desc')
            ->paginate($this->perPage())
            ->withQueryString();

        return $this->responsFilter($request, view('resep.index', [
            'resep' => $resep,
            'status' => $status,
            'cari' => $cari,
            'totalSemua' => $totalSemua,
        ]), ['filter-ringkasan', 'filter-hasil']);
    }

    public function create(Kunjungan $kunjungan): View
    {
        Gate::authorize('create', Resep::class);

        $kunjungan->load('pasien');

        return view('resep.create', [
            'kunjungan' => $kunjungan,
            'obat' => Obat::query()->where('status_aktif', true)->orderBy('nama_obat')->get(),
        ]);
    }

    public function store(Request $request, Kunjungan $kunjungan): RedirectResponse
    {
        Gate::authorize('create', Resep::class);

        $data = $this->validasi($request);

        $resep = DB::transaction(function () use ($kunjungan, $data, $request): Resep {
            $resep = Resep::query()->create([
                'id_kunjungan' => $kunjungan->id_kunjungan,
                'id_rekam_medis' => $kunjungan->rekamMedis?->id_rekam_medis,
                'id_dokter' => $this->dokterAktif($request),
                'nomor_resep' => $this->layananResep->nomorBaru(),
                'status_resep' => StatusResep::Draf->value,
                'catatan_resep' => $data['catatan_resep'] ?? null,
            ]);

            $this->simpanRincian($resep, $data['rincian']);

            return $resep;
        });

        $peringatanStok = $this->peringatanStokResep($data['rincian']);

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Buat, 'resep', $resep->id_resep, ['nomor_resep' => $resep->nomor_resep]);

        $konteksPemeriksaan = $request->string('konteks')->toString() === 'pemeriksaan';
        $tujuan = $konteksPemeriksaan
            ? route('pemeriksaan.show', ['kunjungan' => $kunjungan, 'tab' => 'resep'])
            : route('resep.show', $resep);

        $toast = $peringatanStok !== null
            ? ['jenis' => 'peringatan', 'judul' => 'Resep dibuat dengan catatan stok', 'pesan' => $peringatanStok]
            : ['jenis' => 'sukses', 'judul' => 'Resep dibuat', 'pesan' => 'Resep disimpan sebagai draf dan dapat difinalisasi.'];

        $respons = redirect($tujuan)->with('toast', $toast);

        if ($peringatanStok !== null) {
            $respons->with('peringatan_stok_resep', $peringatanStok);
        }

        return $konteksPemeriksaan ? $respons->with('active_tab', 'resep') : $respons;
    }

    public function show(Resep $resep): View
    {
        Gate::authorize('view', $resep);

        $resep->load(['kunjungan.pasien', 'dokter.pengguna', 'rekamMedis', 'rincianResep.obat', 'pemenuhanResep.penanggungJawab']);

        return view('resep.show', ['resep' => $resep]);
    }

    public function edit(Resep $resep): View
    {
        Gate::authorize('update', $resep);

        abort_if($resep->status_resep?->value !== 'draf', 403, 'Hanya resep berstatus draf yang dapat diubah.');

        $resep->load(['kunjungan.pasien', 'rincianResep']);

        return view('resep.edit', [
            'resep' => $resep,
            'obat' => Obat::query()->where('status_aktif', true)->orderBy('nama_obat')->get(),
        ]);
    }

    public function update(Request $request, Resep $resep): RedirectResponse
    {
        Gate::authorize('update', $resep);

        abort_if($resep->status_resep?->value !== 'draf', 403);

        $data = $this->validasi($request);

        DB::transaction(function () use ($resep, $data): void {
            $resep->update(['catatan_resep' => $data['catatan_resep'] ?? null]);
            $resep->rincianResep()->delete();
            $this->simpanRincian($resep, $data['rincian']);
        });

        $peringatanStok = $this->peringatanStokResep($data['rincian']);

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Perbarui, 'resep', $resep->id_resep);

        $konteksPemeriksaan = $request->string('konteks')->toString() === 'pemeriksaan';
        $tujuan = $konteksPemeriksaan
            ? route('pemeriksaan.show', ['kunjungan' => $resep->id_kunjungan, 'tab' => 'resep'])
            : route('resep.show', $resep);

        $toast = $peringatanStok !== null
            ? ['jenis' => 'peringatan', 'judul' => 'Resep diperbarui dengan catatan stok', 'pesan' => $peringatanStok]
            : ['jenis' => 'sukses', 'judul' => 'Resep diperbarui', 'pesan' => 'Perubahan resep berhasil disimpan.'];

        $respons = redirect($tujuan)->with('toast', $toast);

        if ($peringatanStok !== null) {
            $respons->with('peringatan_stok_resep', $peringatanStok);
        }

        return $konteksPemeriksaan ? $respons->with('active_tab', 'resep') : $respons;
    }

    public function finalisasi(Request $request, Resep $resep): RedirectResponse
    {
        Gate::authorize('finalisasi', $resep);

        abort_if($resep->status_resep?->value === 'difinalisasi', 422, 'Resep sudah difinalisasi.');

        $this->layananResep->finalisasi($resep);

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Finalisasi, 'resep', $resep->id_resep, ['nomor_resep' => $resep->nomor_resep]);

        return back()
            ->with('active_tab', 'resep')
            ->with('toast', ['jenis' => 'sukses', 'judul' => 'Resep difinalisasi', 'pesan' => 'Resep telah disahkan dan tugas tindak lanjut obat dibuat.']);
    }

    public function batalkan(Request $request, Resep $resep): RedirectResponse
    {
        Gate::authorize('batalkan', $resep);

        $alasan = $request->validate([
            'alasan_pembatalan' => ['required', 'string', 'max:500'],
        ])['alasan_pembatalan'];

        $this->layananResep->batalkan($resep, $alasan);

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Pembatalan, 'resep', $resep->id_resep, ['alasan' => $alasan]);

        return back()->with('toast', ['jenis' => 'peringatan', 'judul' => 'Resep dibatalkan', 'pesan' => 'Resep telah dibatalkan dan tercatat dalam riwayat.']);
    }

    public function cetak(Resep $resep): View
    {
        Gate::authorize('view', $resep);

        $resep->load(['kunjungan.pasien', 'dokter.pengguna', 'rincianResep']);

        return view('resep.cetak', ['resep' => $resep]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validasi(Request $request): array
    {
        return $request->validate([
            'catatan_resep' => ['nullable', 'string', 'max:2000'],
            'rincian' => ['required', 'array', 'min:1'],
            'rincian.*.id_obat' => ['required', 'integer', 'exists:obat,id_obat'],
            'rincian.*.dosis' => ['nullable', 'string', 'max:80'],
            'rincian.*.frekuensi_pemberian' => ['nullable', 'string', 'max:120'],
            'rincian.*.cara_pemberian' => ['nullable', 'string', 'max:120'],
            'rincian.*.lama_penggunaan_hari' => ['nullable', 'integer', 'min:1'],
            'rincian.*.jumlah_diresepkan' => ['required', 'integer', 'min:1'],
            'rincian.*.satuan_jumlah' => ['nullable', 'string', 'max:30'],
            'rincian.*.petunjuk_penggunaan' => ['nullable', 'string', 'max:500'],
        ], [
            'rincian.required' => 'Tambahkan minimal 1 obat sebelum menyimpan resep.',
            'rincian.min' => 'Tambahkan minimal 1 obat sebelum menyimpan resep.',
            'rincian.*.id_obat.required' => 'Obat wajib dipilih pada setiap baris resep.',
            'rincian.*.id_obat.exists' => 'Obat yang dipilih tidak ditemukan di katalog.',
            'rincian.*.jumlah_diresepkan.required' => 'Jumlah obat wajib diisi pada setiap baris resep.',
            'rincian.*.jumlah_diresepkan.integer' => 'Jumlah obat harus berupa bilangan bulat.',
            'rincian.*.jumlah_diresepkan.min' => 'Jumlah obat minimal 1.',
            'rincian.*.lama_penggunaan_hari.integer' => 'Lama penggunaan harus berupa bilangan bulat.',
            'rincian.*.lama_penggunaan_hari.min' => 'Lama penggunaan minimal 1 hari.',
        ], [
            'rincian' => 'rincian obat',
            'rincian.*.id_obat' => 'obat',
            'rincian.*.jumlah_diresepkan' => 'jumlah obat',
            'rincian.*.lama_penggunaan_hari' => 'lama penggunaan',
            'catatan_resep' => 'catatan resep',
        ]);
    }

    private function simpanRincian(Resep $resep, array $daftar): void
    {
        foreach ($daftar as $item) {
            $obat = Obat::query()->find($item['id_obat']);

            $resep->rincianResep()->create([
                'id_obat' => $obat?->id_obat,
                'nama_obat_saat_diresepkan' => $obat?->nama_obat ?? '',
                'kekuatan_saat_diresepkan' => $obat?->kekuatan_obat,
                'bentuk_sediaan_saat_diresepkan' => $obat?->bentuk_sediaan,
                'dosis' => $item['dosis'] ?? null,
                'frekuensi_pemberian' => $item['frekuensi_pemberian'] ?? null,
                'cara_pemberian' => $item['cara_pemberian'] ?? null,
                'lama_penggunaan_hari' => $item['lama_penggunaan_hari'] ?? null,
                'jumlah_diresepkan' => $item['jumlah_diresepkan'],
                'satuan_jumlah' => $item['satuan_jumlah'] ?? $obat?->satuan_obat,
                'petunjuk_penggunaan' => $item['petunjuk_penggunaan'] ?? null,
            ]);
        }
    }

    private function dokterAktif(Request $request): ?int
    {
        return Dokter::query()->where('id_pengguna', $request->user()->id_pengguna)->value('id_dokter');
    }

    /**
     * Susun pesan peringatan bila jumlah obat yang diresepkan melebihi stok katalog saat ini.
     *
     * @param  array<int, array<string, mixed>>  $daftar
     */
    private function peringatanStokResep(array $daftar): ?string
    {
        /** @var array<int, int> $totalPerObat */
        $totalPerObat = [];

        foreach ($daftar as $item) {
            $idObat = (int) ($item['id_obat'] ?? 0);
            $jumlah = (int) ($item['jumlah_diresepkan'] ?? 0);

            if ($idObat <= 0 || $jumlah <= 0) {
                continue;
            }

            $totalPerObat[$idObat] = ($totalPerObat[$idObat] ?? 0) + $jumlah;
        }

        if ($totalPerObat === []) {
            return null;
        }

        $daftarObat = Obat::query()
            ->whereIn('id_obat', array_keys($totalPerObat))
            ->get()
            ->keyBy('id_obat');

        /** @var list<string> $melebihi */
        $melebihi = [];

        foreach ($totalPerObat as $idObat => $totalDiminta) {
            $obat = $daftarObat->get($idObat);

            if ($obat === null || $obat->stok >= $totalDiminta) {
                continue;
            }

            $satuan = $obat->satuan_obat ?: 'unit';
            $melebihi[] = "{$obat->namaLengkap()} (diminta: {$totalDiminta} {$satuan}, tersedia: {$obat->stok} {$satuan})";
        }

        if ($melebihi === []) {
            return null;
        }

        return 'Stok klinik saat ini belum mencukupi untuk: '.implode('; ', $melebihi).'. Pertimbangkan untuk merujuk resep ke apotek luar saat tindak lanjut.';
    }
}
