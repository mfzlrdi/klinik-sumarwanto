<?php

namespace App\Http\Controllers;

use App\Enums\JenisAktivitas;
use App\Models\CatatanAktivitas;
use App\Models\Obat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ObatController extends Controller
{
    public function index(Request $request): View|Response
    {
        Gate::authorize('viewAny', Obat::class);

        $cari = $request->string('cari')->trim()->toString();
        $filterStok = $request->string('stok')->toString();
        $statusAktif = $request->string('status')->toString();
        $urut = $request->string('urut')->toString();

        if (! in_array($filterStok, ['perlu_restock', 'habis', 'menipis', 'tersedia'], true)) {
            $filterStok = '';
        }

        if (! in_array($statusAktif, ['aktif', 'nonaktif'], true)) {
            $statusAktif = '';
        }

        if (! in_array($urut, ['nama_asc', 'nama_desc', 'stok_asc', 'stok_desc', 'prioritas_restock'], true)) {
            $urut = 'nama_asc';
        }

        $dasarQuery = Obat::query()
            ->when($cari !== '', fn ($q) => $q->where(function ($sub) use ($cari): void {
                $sub->where('nama_obat', 'like', "%{$cari}%")
                    ->orWhere('kekuatan_obat', 'like', "%{$cari}%")
                    ->orWhere('bentuk_sediaan', 'like', "%{$cari}%");
            }))
            ->when($statusAktif === 'aktif', fn ($q) => $q->where('status_aktif', true))
            ->when($statusAktif === 'nonaktif', fn ($q) => $q->where('status_aktif', false));

        $hanyaAktifUntukStatus = $statusAktif !== 'nonaktif';
        $ringkasanStok = Obat::ringkasanStatusStok($dasarQuery, $hanyaAktifUntukStatus);
        $totalSemua = ($cari === '' && $statusAktif === '')
            ? $ringkasanStok['semua']
            : Obat::query()->count();

        $queryObat = (clone $dasarQuery)
            ->when($filterStok !== '' && $statusAktif === '', fn ($q) => $q->aktif())
            ->when($filterStok === 'perlu_restock', fn ($q) => $q->perluRestock())
            ->when($filterStok === 'habis', fn ($q) => $q->habis())
            ->when($filterStok === 'menipis', fn ($q) => $q->stokMenipis())
            ->when($filterStok === 'tersedia', fn ($q) => $q->tersedia());

        match ($urut) {
            'nama_desc' => $queryObat->orderByDesc('nama_obat'),
            'stok_asc' => $queryObat->orderBy('stok')->orderBy('nama_obat'),
            'stok_desc' => $queryObat->orderByDesc('stok')->orderBy('nama_obat'),
            'prioritas_restock' => $queryObat->urutPrioritasRestock(),
            default => $queryObat->orderBy('nama_obat'),
        };

        $obat = $queryObat
            ->paginate($this->perPage())
            ->withQueryString();

        return $this->responsFilter($request, view('obat.index', [
            'obat' => $obat,
            'cari' => $cari,
            'filterStok' => $filterStok,
            'statusAktif' => $statusAktif,
            'urut' => $urut,
            'ringkasanStok' => $ringkasanStok,
            'totalSemua' => $totalSemua,
        ]), ['filter-tabs', 'filter-reset-aksi', 'filter-hasil']);
    }

    public function create(): View
    {
        Gate::authorize('create', Obat::class);

        return view('obat.create');
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', Obat::class);

        $data = $request->validate([
            'nama_obat' => ['required', 'string', 'max:190', Rule::unique('obat', 'nama_obat')->where(fn ($q) => $q->where('kekuatan_obat', $request->input('kekuatan_obat'))->where('bentuk_sediaan', $request->input('bentuk_sediaan')))],
            'kekuatan_obat' => ['nullable', 'string', 'max:60'],
            'bentuk_sediaan' => ['nullable', 'string', 'max:60'],
            'satuan_obat' => ['required', 'string', 'max:30'],
            'stok' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'stok_minimum' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'status_aktif' => ['sometimes', 'boolean'],
        ], [
            'nama_obat.unique' => 'Obat dengan nama, kekuatan, dan bentuk sediaan yang sama sudah ada di katalog.',
            'stok.min' => 'Stok obat tidak boleh bernilai negatif (minimal 0).',
            'stok_minimum.min' => 'Stok minimum tidak boleh bernilai negatif (minimal 0).',
        ], ['nama_obat' => 'nama obat', 'kekuatan_obat' => 'kekuatan obat', 'bentuk_sediaan' => 'bentuk sediaan', 'satuan_obat' => 'satuan obat', 'stok' => 'stok', 'stok_minimum' => 'stok minimum']);

        $data['stok'] = (int) ($data['stok'] ?? 0);
        $data['stok_minimum'] = (int) ($data['stok_minimum'] ?? 10);
        $data['status_aktif'] = $request->boolean('status_aktif', true);

        $obat = Obat::query()->create($data);

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Buat, 'obat', $obat->id_obat, [
            'subjek' => $obat->namaLengkap(),
            'nama_obat' => $obat->nama_obat,
            'sesudah' => [
                'nama_obat' => $obat->namaLengkap(),
                'satuan_obat' => $obat->satuan_obat,
                'stok' => $obat->stok.' '.$obat->satuan_obat,
                'stok_minimum' => $obat->stok_minimum.' '.$obat->satuan_obat,
                'status_aktif' => $obat->status_aktif,
            ],
        ]);

        return $this->responsSimpan(
            $request,
            route('obat.index'),
            'Obat ditambahkan',
            'Obat baru berhasil ditambahkan ke katalog.',
            201,
            sertakanBadgeSidebar: true,
        );
    }

    public function edit(Obat $obat): View
    {
        Gate::authorize('update', $obat);

        return view('obat.edit', ['obat' => $obat]);
    }

    public function update(Request $request, Obat $obat): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $obat);

        $data = $request->validate([
            'nama_obat' => ['required', 'string', 'max:190', Rule::unique('obat', 'nama_obat')->where(fn ($q) => $q->where('kekuatan_obat', $request->input('kekuatan_obat'))->where('bentuk_sediaan', $request->input('bentuk_sediaan')))->ignore($obat->id_obat, 'id_obat')],
            'kekuatan_obat' => ['nullable', 'string', 'max:60'],
            'bentuk_sediaan' => ['nullable', 'string', 'max:60'],
            'satuan_obat' => ['required', 'string', 'max:30'],
            'stok' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'stok_minimum' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'status_aktif' => ['sometimes', 'boolean'],
        ], [
            'nama_obat.unique' => 'Obat dengan nama, kekuatan, dan bentuk sediaan yang sama sudah ada di katalog.',
            'stok.min' => 'Stok obat tidak boleh bernilai negatif (minimal 0).',
            'stok_minimum.min' => 'Stok minimum tidak boleh bernilai negatif (minimal 0).',
        ], ['nama_obat' => 'nama obat', 'kekuatan_obat' => 'kekuatan obat', 'bentuk_sediaan' => 'bentuk sediaan', 'satuan_obat' => 'satuan obat', 'stok' => 'stok', 'stok_minimum' => 'stok minimum']);

        if (array_key_exists('stok', $data)) {
            $data['stok'] = (int) $data['stok'];
        }
        if (array_key_exists('stok_minimum', $data)) {
            $data['stok_minimum'] = (int) $data['stok_minimum'];
        }
        $data['status_aktif'] = $request->boolean('status_aktif', true);

        $sebelum = [
            'nama_obat' => $obat->nama_obat,
            'kekuatan_obat' => $obat->kekuatan_obat ?? '',
            'bentuk_sediaan' => $obat->bentuk_sediaan ?? '',
            'satuan_obat' => $obat->satuan_obat,
            'stok' => $obat->stok,
            'stok_minimum' => $obat->stok_minimum,
            'status_aktif' => (bool) $obat->status_aktif,
        ];

        $obat->update($data);
        $obat->refresh();

        $diff = CatatanAktivitas::diff($sebelum, [
            'nama_obat' => $obat->nama_obat,
            'kekuatan_obat' => $obat->kekuatan_obat ?? '',
            'bentuk_sediaan' => $obat->bentuk_sediaan ?? '',
            'satuan_obat' => $obat->satuan_obat,
            'stok' => $obat->stok,
            'stok_minimum' => $obat->stok_minimum,
            'status_aktif' => (bool) $obat->status_aktif,
        ]);

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Perbarui, 'obat', $obat->id_obat, array_merge(
            ['subjek' => $obat->namaLengkap()],
            $diff,
        ));

        return $this->responsSimpan(
            $request,
            route('obat.index'),
            'Obat diperbarui',
            'Perubahan data obat berhasil disimpan.',
            sertakanBadgeSidebar: true,
        );
    }

    public function destroy(Request $request, Obat $obat): RedirectResponse
    {
        Gate::authorize('delete', $obat);

        $idObat = $obat->id_obat;
        $namaLengkap = $obat->namaLengkap();
        $stokTerakhir = $obat->stok.' '.$obat->satuan_obat;

        $obat->delete();

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Hapus, 'obat', $idObat, [
            'subjek' => $namaLengkap,
            'sebelum' => [
                'nama_obat' => $namaLengkap,
                'stok' => $stokTerakhir,
            ],
        ]);

        return redirect()->route('obat.index')
            ->with('toast', ['jenis' => 'sukses', 'judul' => 'Obat dihapus', 'pesan' => 'Obat telah dihapus dari katalog.']);
    }
}
