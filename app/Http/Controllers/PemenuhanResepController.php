<?php

namespace App\Http\Controllers;

use App\Enums\JenisAktivitas;
use App\Enums\JenisNotifikasi;
use App\Enums\StatusPemenuhan;
use App\Http\Controllers\Concerns\MengurutkanTabel;
use App\Models\CatatanAktivitas;
use App\Models\PemenuhanResep;
use App\Services\LayananNotifikasi;
use App\Services\LayananPenyerahanObat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PemenuhanResepController extends Controller
{
    use MengurutkanTabel;

    public function __construct(
        private LayananNotifikasi $notifikasi,
        private LayananPenyerahanObat $layananPenyerahan,
    ) {}

    public function index(Request $request): View|Response
    {
        Gate::authorize('viewAny', PemenuhanResep::class);

        $status = $request->string('status')->toString();
        $cari = $request->string('cari')->trim()->toString();

        $dasarQuery = PemenuhanResep::query()
            ->with(['resep.kunjungan.pasien', 'resep.rincianResep', 'penanggungJawab'])
            ->whereHas('resep', fn ($q) => $q->where('status_resep', 'difinalisasi'))
            ->when($status !== '', fn ($q) => $q->where('status_pemenuhan', $status));

        $totalSemua = (clone $dasarQuery)->count();

        $pemenuhan = (clone $dasarQuery)->when($cari !== '', function ($q) use ($cari): void {
            $q->whereHas('resep', function ($r) use ($cari): void {
                $r->where('nomor_resep', 'like', "%{$cari}%")
                    ->orWhereHas('kunjungan.pasien', fn ($p) => $p
                        ->where('nama_lengkap', 'like', "%{$cari}%")
                        ->orWhere('nomor_rekam_medis', 'like', "%{$cari}%"));
            });
        });

        $pemenuhan = $this->urutkan($request, $pemenuhan, ['status_pemenuhan', 'diperbarui_pada'], 'diperbarui_pada', 'desc')
            ->paginate($this->perPage())
            ->withQueryString();

        return $this->responsFilter($request, view('pemenuhan.index', [
            'pemenuhan' => $pemenuhan,
            'status' => $status,
            'cari' => $cari,
            'totalSemua' => $totalSemua,
            'statusPemenuhan' => StatusPemenuhan::cases(),
        ]), ['filter-ringkasan', 'filter-hasil']);
    }

    public function show(PemenuhanResep $pemenuhanResep): View
    {
        Gate::authorize('view', $pemenuhanResep);

        $pemenuhanResep->load([
            'resep.kunjungan.pasien',
            'resep.rincianResep.obat',
            'resep.rincianResep.penyerahan.penyerah',
            'penanggungJawab',
        ]);

        return view('pemenuhan.show', ['pemenuhanResep' => $pemenuhanResep]);
    }

    public function perbaruiStatus(Request $request, PemenuhanResep $pemenuhanResep): RedirectResponse
    {
        Gate::authorize('proses', $pemenuhanResep);

        $target = StatusPemenuhan::tryFrom($request->validate([
            'status_pemenuhan' => ['required', 'string', 'in:menunggu,sedang_diproses,siap_diserahkan,dirujuk_ke_apotek_luar,terhambat'],
        ])['status_pemenuhan']);

        abort_unless($this->bolehTransisi($pemenuhanResep->status_pemenuhan, $target), 422, 'Transisi status tidak sah.');

        $dari = $pemenuhanResep->status_pemenuhan?->value;

        $pemenuhanResep->forceFill([
            'status_pemenuhan' => $target->value,
            'id_pengguna_penanggung_jawab' => $request->user()->id_pengguna,
            'mulai_diproses_pada' => $target === StatusPemenuhan::SedangDiproses ? now() : $pemenuhanResep->mulai_diproses_pada,
            'selesai_diproses_pada' => in_array($target, [StatusPemenuhan::SiapDiserahkan, StatusPemenuhan::SelesaiDiserahkan], true) ? now() : $pemenuhanResep->selesai_diproses_pada,
        ])->save();

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Status, 'pemenuhan_resep', $pemenuhanResep->id_pemenuhan_resep, [
            'dari' => $dari,
            'ke' => $target->value,
        ]);

        return back()->with('toast', ['jenis' => 'sukses', 'judul' => 'Status diperbarui', 'pesan' => 'Status tindak lanjut berubah menjadi '.$target->label().'.']);
    }

    public function serahkan(Request $request, PemenuhanResep $pemenuhanResep): RedirectResponse
    {
        Gate::authorize('serahkan', $pemenuhanResep);

        $data = $request->validate([
            'jumlah' => ['required', 'array'],
            'jumlah.*' => ['required', 'integer', 'min:0'],
            'catatan_penyerahan' => ['nullable', 'string', 'max:500'],
        ], [
            'jumlah.*.integer' => 'Jumlah diserahkan harus berupa bilangan bulat.',
            'jumlah.*.min' => 'Jumlah diserahkan tidak boleh negatif.',
        ]);

        $hasil = $this->layananPenyerahan->serahkan(
            $pemenuhanResep,
            $data['jumlah'],
            $data['catatan_penyerahan'] ?? null,
            $request->user(),
        );

        CatatanAktivitas::catat(
            $request->user(),
            JenisAktivitas::Status,
            'pemenuhan_resep',
            $hasil['pemenuhan']->id_pemenuhan_resep,
            [
                'dari' => $hasil['dari'] ?? null,
                'ke' => $hasil['pemenuhan']->status_pemenuhan?->value ?? 'penyerahan',
                'item_diserahkan' => $hasil['item_diserahkan'],
                'perubahan_stok' => $hasil['perubahan_stok'] ?? [],
            ],
        );

        $this->beriTahuDokter($hasil['pemenuhan']);
        $this->layananPenyerahan->beriTahuStokMenipis($hasil['pemenuhan'], $hasil['obat_menipis']);

        return redirect()->route('pemenuhan.show', $hasil['pemenuhan'])
            ->with('toast', [
                'jenis' => 'sukses',
                'judul' => 'Penyerahan dicatat',
                'pesan' => 'Catatan penyerahan obat berhasil disimpan dan stok katalog telah diperbarui.',
            ]);
    }

    private function bolehTransisi(?StatusPemenuhan $dari, StatusPemenuhan $ke): bool
    {
        return match ($ke) {
            StatusPemenuhan::Menunggu => in_array($dari, [StatusPemenuhan::Terhambat], true),
            StatusPemenuhan::SedangDiproses => in_array($dari, [StatusPemenuhan::Menunggu, StatusPemenuhan::Terhambat], true),
            StatusPemenuhan::SiapDiserahkan => $dari === StatusPemenuhan::SedangDiproses,
            StatusPemenuhan::DirujukKeApotekLuar, StatusPemenuhan::Terhambat => in_array($dari, [StatusPemenuhan::Menunggu, StatusPemenuhan::SedangDiproses, StatusPemenuhan::SiapDiserahkan], true),
            default => false,
        };
    }

    private function beriTahuDokter(PemenuhanResep $pemenuhanResep): void
    {
        $resep = $pemenuhanResep->resep()->with('dokter.pengguna')->first();
        $penerima = $resep->dokter?->pengguna;

        if ($penerima !== null) {
            $this->notifikasi->kirim(
                $penerima,
                JenisNotifikasi::PenyerahanObat,
                'Penyerahan obat tercatat',
                'Obat untuk resep '.$resep->nomor_resep.' telah dicatat penyerahannya.',
                ['id_resep' => $resep->id_resep],
            );
        }
    }
}
