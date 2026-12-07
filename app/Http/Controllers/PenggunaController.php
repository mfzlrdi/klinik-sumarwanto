<?php

namespace App\Http\Controllers;

use App\Enums\JenisAktivitas;
use App\Http\Controllers\Concerns\MengurutkanTabel;
use App\Models\CatatanAktivitas;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    use MengurutkanTabel;

    public function index(Request $request): View|Response
    {
        Gate::authorize('viewAny', Pengguna::class);

        $cari = $request->string('cari')->trim()->toString();

        $daftarPengguna = Pengguna::query()
            ->with('peran')
            ->when($cari !== '', function ($q) use ($cari): void {
                $q->where(function ($sub) use ($cari): void {
                    $sub->where('nama_lengkap', 'like', "%{$cari}%")
                        ->orWhere('alamat_email', 'like', "%{$cari}%")
                        ->orWhereHas('peran', fn ($r) => $r->where('nama_peran', 'like', "%{$cari}%"));
                });
            });

        $daftarPengguna = $this->urutkan($request, $daftarPengguna, ['nama_lengkap', 'alamat_email', 'status_aktif'], 'dibuat_pada', 'desc')
            ->paginate($this->perPage())
            ->withQueryString();

        $totalSemua = $cari === '' ? $daftarPengguna->total() : Pengguna::query()->count();

        return $this->responsFilter($request, view('pengguna.index', [
            'daftarPengguna' => $daftarPengguna,
            'cari' => $cari,
            'totalSemua' => $totalSemua,
        ]), ['filter-ringkasan', 'filter-hasil']);
    }

    public function create(): View
    {
        Gate::authorize('create', Pengguna::class);

        return view('pengguna.create', ['peran' => Peran::query()->orderBy('id_peran')->get()]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', Pengguna::class);

        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'alamat_email' => ['required', 'email', 'max:190', 'unique:pengguna,alamat_email'],
            'kata_sandi' => ['required', 'string', Password::min(8)->letters()->numbers(), 'confirmed'],
            'kata_sandi_confirmation' => ['required', 'string'],
            'status_aktif' => ['sometimes', 'boolean'],
            'peran' => ['required', 'array', 'min:1'],
            'peran.*' => ['required', 'integer', 'exists:peran,id_peran'],
        ], [
            'kata_sandi.required' => 'Kata sandi wajib diisi.',
            'kata_sandi.min' => 'Kata sandi minimal 8 karakter.',
            'kata_sandi.letters' => 'Kata sandi harus mengandung huruf.',
            'kata_sandi.numbers' => 'Kata sandi harus mengandung angka.',
            'kata_sandi.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ], [
            'nama_lengkap' => 'nama lengkap',
            'alamat_email' => 'alamat email',
            'kata_sandi' => 'kata sandi',
            'kata_sandi_confirmation' => 'konfirmasi kata sandi',
            'peran' => 'peran',
        ]);

        $pengguna = Pengguna::query()->create([
            'nama_lengkap' => $data['nama_lengkap'],
            'alamat_email' => $data['alamat_email'],
            'kata_sandi' => Hash::make($data['kata_sandi']),
            'status_aktif' => $request->boolean('status_aktif', true),
        ]);
        $pengguna->peran()->sync($data['peran']);

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Buat, 'pengguna', $pengguna->id_pengguna, ['alamat_email' => $pengguna->alamat_email]);

        return $this->responsSimpan(
            $request,
            route('pengguna.index'),
            'Akun dibuat',
            'Akun pengguna baru berhasil ditambahkan.',
            201,
        );
    }

    public function edit(Pengguna $pengguna): View
    {
        Gate::authorize('update', $pengguna);

        return view('pengguna.edit', [
            'akun' => $pengguna->loadMissing('peran'),
            'peran' => Peran::query()->orderBy('id_peran')->get(),
        ]);
    }

    public function update(Request $request, Pengguna $pengguna): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $pengguna);

        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'alamat_email' => ['required', 'email', 'max:190', 'unique:pengguna,alamat_email,'.$pengguna->id_pengguna.',id_pengguna'],
            'kata_sandi' => ['nullable', 'string', Password::min(8)->letters()->numbers(), 'confirmed'],
            'kata_sandi_confirmation' => ['nullable', 'string'],
            'status_aktif' => ['sometimes', 'boolean'],
            'peran' => ['required', 'array', 'min:1'],
            'peran.*' => ['required', 'integer', 'exists:peran,id_peran'],
        ], [
            'kata_sandi.min' => 'Kata sandi minimal 8 karakter.',
            'kata_sandi.letters' => 'Kata sandi harus mengandung huruf.',
            'kata_sandi.numbers' => 'Kata sandi harus mengandung angka.',
            'kata_sandi.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ], [
            'nama_lengkap' => 'nama lengkap',
            'alamat_email' => 'alamat email',
            'kata_sandi' => 'kata sandi',
            'kata_sandi_confirmation' => 'konfirmasi kata sandi',
            'peran' => 'peran',
        ]);

        $sebelum = [
            'nama_lengkap' => $pengguna->nama_lengkap,
            'alamat_email' => $pengguna->alamat_email,
            'status_aktif' => (bool) $pengguna->status_aktif,
        ];

        $pengguna->update([
            'nama_lengkap' => $data['nama_lengkap'],
            'alamat_email' => $data['alamat_email'],
            'status_aktif' => $request->boolean('status_aktif', true),
        ]);

        $sandiDiubah = $request->filled('kata_sandi');
        if ($sandiDiubah) {
            $pengguna->update(['kata_sandi' => Hash::make($data['kata_sandi'])]);
        }

        $pengguna->peran()->sync($data['peran']);
        $pengguna->refresh();

        $diff = CatatanAktivitas::diff($sebelum, [
            'nama_lengkap' => $pengguna->nama_lengkap,
            'alamat_email' => $pengguna->alamat_email,
            'status_aktif' => (bool) $pengguna->status_aktif,
        ]);

        if ($sandiDiubah) {
            $diff['sebelum']['kata_sandi'] = '••••••••';
            $diff['sesudah']['kata_sandi'] = 'Diperbarui';
        }

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Perbarui, 'pengguna', $pengguna->id_pengguna, array_merge(
            ['subjek' => "{$pengguna->nama_lengkap} ({$pengguna->alamat_email})"],
            $diff,
        ));

        return $this->responsSimpan(
            $request,
            route('pengguna.index'),
            'Akun diperbarui',
            'Perubahan data akun berhasil disimpan.',
        );
    }

    public function destroy(Request $request, Pengguna $pengguna): RedirectResponse
    {
        Gate::authorize('delete', $pengguna);

        $idAkun = $pengguna->id_pengguna;
        $subjek = "{$pengguna->nama_lengkap} ({$pengguna->alamat_email})";

        $pengguna->delete();

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Hapus, 'pengguna', $idAkun, ['subjek' => $subjek]);

        return redirect()->route('pengguna.index')
            ->with('toast', ['jenis' => 'sukses', 'judul' => 'Akun dihapus', 'pesan' => 'Akun pengguna telah dihapus.']);
    }
}
