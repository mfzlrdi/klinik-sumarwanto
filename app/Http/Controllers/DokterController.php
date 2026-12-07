<?php

namespace App\Http\Controllers;

use App\Enums\JenisAktivitas;
use App\Http\Controllers\Concerns\MengurutkanTabel;
use App\Models\CatatanAktivitas;
use App\Models\Dokter;
use App\Models\Pengguna;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DokterController extends Controller
{
    use MengurutkanTabel;

    public function index(Request $request): View|Response
    {
        Gate::authorize('viewAny', Dokter::class);

        $cari = $request->string('cari')->trim()->toString();

        $dokter = Dokter::query()
            ->with('pengguna')
            ->when($cari !== '', function ($q) use ($cari): void {
                $q->where(function ($sub) use ($cari): void {
                    $sub->where('nomor_sip', 'like', "%{$cari}%")
                        ->orWhere('nomor_telepon_profesional', 'like', "%{$cari}%")
                        ->orWhereHas('pengguna', fn ($p) => $p
                            ->where('nama_lengkap', 'like', "%{$cari}%")
                            ->orWhere('alamat_email', 'like', "%{$cari}%"));
                });
            });

        $dokter = $this->urutkan($request, $dokter, ['nomor_sip', 'nomor_telepon_profesional', 'status_aktif'], 'dibuat_pada', 'desc')
            ->paginate($this->perPage())
            ->withQueryString();

        $totalSemua = $cari === '' ? $dokter->total() : Dokter::query()->count();

        return $this->responsFilter($request, view('dokter.index', [
            'dokter' => $dokter,
            'cari' => $cari,
            'totalSemua' => $totalSemua,
        ]), ['filter-ringkasan', 'filter-hasil']);
    }

    public function create(): View
    {
        Gate::authorize('create', Dokter::class);

        $daftarPengguna = Pengguna::query()
            ->whereHas('peran', fn ($q) => $q->where('nama_peran', 'dokter'))
            ->whereDoesntHave('dokter')
            ->get();

        return view('dokter.create', ['daftarPengguna' => $daftarPengguna]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', Dokter::class);

        $data = $request->validate([
            'id_pengguna' => ['required', 'integer', 'unique:dokter,id_pengguna', 'exists:pengguna,id_pengguna'],
            'nomor_sip' => ['nullable', 'string', 'max:50'],
            'nomor_telepon_profesional' => ['nullable', 'string', 'max:30'],
            'status_aktif' => ['sometimes', 'boolean'],
        ], [], ['id_pengguna' => 'pengguna', 'nomor_sip' => 'nomor SIP']);

        $data['status_aktif'] = $request->boolean('status_aktif', true);

        $dokter = Dokter::query()->create($data);

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Buat, 'dokter', $dokter->id_dokter);

        return $this->responsSimpan(
            $request,
            route('dokter.index'),
            'Dokter ditambahkan',
            'Profil dokter baru berhasil ditambahkan.',
            201,
        );
    }

    public function edit(Dokter $dokter): View
    {
        Gate::authorize('update', $dokter);

        return view('dokter.edit', [
            'dokter' => $dokter->loadMissing('pengguna'),
            'daftarPengguna' => Pengguna::query()
                ->whereHas('peran', fn ($q) => $q->where('nama_peran', 'dokter'))
                ->where(fn ($q) => $q->whereDoesntHave('dokter')->orWhere('id_pengguna', $dokter->id_pengguna))
                ->get(),
        ]);
    }

    public function update(Request $request, Dokter $dokter): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $dokter);

        $data = $request->validate([
            'id_pengguna' => ['required', 'integer', 'unique:dokter,id_pengguna,'.$dokter->id_dokter.',id_dokter', 'exists:pengguna,id_pengguna'],
            'nomor_sip' => ['nullable', 'string', 'max:50'],
            'nomor_telepon_profesional' => ['nullable', 'string', 'max:30'],
            'status_aktif' => ['sometimes', 'boolean'],
        ], [], ['id_pengguna' => 'pengguna', 'nomor_sip' => 'nomor SIP']);

        $data['status_aktif'] = $request->boolean('status_aktif', true);

        $dokter->update($data);

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Perbarui, 'dokter', $dokter->id_dokter);

        return $this->responsSimpan(
            $request,
            route('dokter.index'),
            'Dokter diperbarui',
            'Perubahan profil dokter berhasil disimpan.',
        );
    }

    public function destroy(Request $request, Dokter $dokter): RedirectResponse
    {
        Gate::authorize('delete', $dokter);

        $dokter->delete();

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Hapus, 'dokter', $dokter->id_dokter);

        return redirect()->route('dokter.index')
            ->with('toast', ['jenis' => 'sukses', 'judul' => 'Dokter dihapus', 'pesan' => 'Profil dokter telah dihapus.']);
    }
}
