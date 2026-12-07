<?php

namespace App\Http\Controllers;

use App\Enums\JenisAktivitas;
use App\Http\Controllers\Concerns\MengurutkanTabel;
use App\Http\Requests\SimpanPasienRequest;
use App\Models\CatatanAktivitas;
use App\Models\Pasien;
use App\Models\RekamMedis;
use App\Support\NormalisasiPasien;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PasienController extends Controller
{
    use MengurutkanTabel;

    public function index(Request $request): View|Response
    {
        Gate::authorize('viewAny', Pasien::class);

        $cari = $request->string('cari')->trim()->toString();

        $pasien = Pasien::query()
            ->when($cari !== '', function ($query) use ($cari): void {
                $query->where(function ($q) use ($cari): void {
                    $q->where('nama_lengkap', 'like', "%{$cari}%")
                        ->orWhere('nomor_rekam_medis', 'like', "%{$cari}%")
                        ->orWhere('nomor_identitas', 'like', "%{$cari}%")
                        ->orWhere('nomor_telepon', 'like', "%{$cari}%");
                });
            })
            ->withCount('kunjungan');

        $pasien = $this->urutkan($request, $pasien, ['nomor_rekam_medis', 'nama_lengkap', 'jenis_kelamin', 'tanggal_lahir', 'kunjungan_count'], 'diperbarui_pada', 'desc')
            ->paginate($this->perPage())
            ->withQueryString();

        $totalSemua = $cari === '' ? $pasien->total() : Pasien::query()->count();

        return $this->responsFilter($request, view('pasien.index', [
            'pasien' => $pasien,
            'cari' => $cari,
            'totalSemua' => $totalSemua,
        ]), ['filter-ringkasan', 'filter-hasil']);
    }

    public function cari(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Pasien::class);

        $cari = $request->string('q')->trim()->toString();

        $hasil = Pasien::query()
            ->when($cari !== '', function ($query) use ($cari): void {
                $query->where(function ($q) use ($cari): void {
                    $q->where('nama_lengkap', 'like', "%{$cari}%")
                        ->orWhere('nomor_rekam_medis', 'like', "%{$cari}%")
                        ->orWhere('nomor_identitas', 'like', "%{$cari}%")
                        ->orWhere('nomor_telepon', 'like', "%{$cari}%");
                });
            })
            ->orderBy('nama_lengkap')
            ->limit(8)
            ->get()
            ->map(fn (Pasien $p): array => [
                'id' => $p->id_pasien,
                'nama' => $p->nama_lengkap,
                'nomor_rekam_medis' => $p->nomor_rekam_medis,
                'jenis_kelamin' => $p->jenis_kelamin?->label(),
                'tanggal_lahir' => $p->tanggal_lahir?->format('d/m/Y'),
                'usia' => $p->usia(),
                'nomor_telepon' => $p->nomor_telepon,
                'nomor_identitas' => $p->nomor_identitas,
                'alamat' => $p->alamat,
            ]);

        return response()->json(['hasil' => $hasil]);
    }

    public function cekDuplikat(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Pasien::class);

        $tervalidasi = $request->validate([
            'nomor_identitas' => ['nullable', 'string', 'max:40'],
            'nomor_telepon' => ['nullable', 'string', 'max:30'],
            'ignore_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $ignoreId = isset($tervalidasi['ignore_id']) ? (int) $tervalidasi['ignore_id'] : null;
        $nik = NormalisasiPasien::nik($tervalidasi['nomor_identitas'] ?? null);
        $telepon = NormalisasiPasien::telepon($tervalidasi['nomor_telepon'] ?? null);

        $hasilNik = [
            'duplikat' => false,
            'pasien' => null,
        ];

        if ($nik !== null && preg_match('/^\d{16}$/', $nik) === 1) {
            $pasienNik = Pasien::query()
                ->select(['id_pasien', 'nama_lengkap', 'nomor_rekam_medis'])
                ->where('nomor_identitas', $nik)
                ->when($ignoreId !== null, fn ($q) => $q->where('id_pasien', '!=', $ignoreId))
                ->first();

            if ($pasienNik !== null) {
                $hasilNik = [
                    'duplikat' => true,
                    'pasien' => [
                        'id_pasien' => $pasienNik->id_pasien,
                        'nama_lengkap' => $pasienNik->nama_lengkap,
                        'nomor_rekam_medis' => $pasienNik->nomor_rekam_medis,
                        'url_kunjungan' => route('kunjungan.create', ['pasien_id' => $pasienNik->id_pasien]),
                        'url_detail' => route('pasien.show', $pasienNik),
                    ],
                ];
            }
        }

        $hasilTelepon = [
            'duplikat' => false,
            'total' => 0,
            'daftar_pasien' => [],
        ];

        if ($telepon !== null && preg_match('/^0\d{9,14}$/', $telepon) === 1) {
            $queryTelepon = Pasien::query()
                ->select(['id_pasien', 'nama_lengkap', 'nomor_rekam_medis'])
                ->where('nomor_telepon', $telepon)
                ->when($ignoreId !== null, fn ($q) => $q->where('id_pasien', '!=', $ignoreId));

            $totalTelepon = (clone $queryTelepon)->count();

            if ($totalTelepon > 0) {
                $daftarPasien = $queryTelepon
                    ->orderBy('id_pasien')
                    ->limit(3)
                    ->get()
                    ->map(fn (Pasien $p): array => [
                        'id_pasien' => $p->id_pasien,
                        'nama_lengkap' => $p->nama_lengkap,
                        'nomor_rekam_medis' => $p->nomor_rekam_medis,
                        'url_kunjungan' => route('kunjungan.create', ['pasien_id' => $p->id_pasien]),
                    ])
                    ->all();

                $hasilTelepon = [
                    'duplikat' => true,
                    'total' => $totalTelepon,
                    'daftar_pasien' => $daftarPasien,
                ];
            }
        }

        return response()->json([
            'nik' => $hasilNik,
            'telepon' => $hasilTelepon,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Pasien::class);

        return view('pasien.create');
    }

    public function store(SimpanPasienRequest $request): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', Pasien::class);

        $data = $request->dataPasien();
        $data['nomor_rekam_medis'] = $this->nomorRekamMedisBaru();

        try {
            $pasien = Pasien::query()->create($data);
        } catch (QueryException $kesalahan) {
            if ($this->adalahDuplikatNik($kesalahan)) {
                return $this->responsBentrokNik($request, $data['nomor_identitas'] ?? null);
            }

            throw $kesalahan;
        }

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Buat, 'pasien', $pasien->id_pasien, ['nama_lengkap' => $pasien->nama_lengkap]);

        return $this->responsSimpan(
            $request,
            route('pasien.show', $pasien),
            'Pasien ditambahkan',
            'Data pasien berhasil disimpan.',
            201,
        );
    }

    public function show(Pasien $pasien): View
    {
        Gate::authorize('view', $pasien);

        $pasien->loadCount('kunjungan');
        $riwayat = $pasien->kunjungan()->with(['dokter.pengguna', 'rekamMedis.dokter.pengguna'])->latest('tanggal_kunjungan')->latest('nomor_antrean')->limit(10)->get();

        return view('pasien.show', ['pasien' => $pasien, 'riwayat' => $riwayat]);
    }

    public function edit(Pasien $pasien): View
    {
        Gate::authorize('update', $pasien);

        return view('pasien.edit', ['pasien' => $pasien]);
    }

    public function riwayatMedis(Request $request, Pasien $pasien): View
    {
        abort_unless($request->user()->memilikiPeran('dokter', 'administrator'), 403);

        $riwayat = RekamMedis::query()
            ->with(['kunjungan.dokter.pengguna', 'diagnosa', 'tindakanMedis', 'resep'])
            ->whereHas('kunjungan', fn ($q) => $q->where('id_pasien', $pasien->id_pasien))
            ->latest('dibuat_pada')
            ->paginate($this->perPage())
            ->withQueryString();

        return view('pasien.riwayat-medis', ['pasien' => $pasien, 'riwayat' => $riwayat]);
    }

    public function update(SimpanPasienRequest $request, Pasien $pasien): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $pasien);

        $data = $request->dataPasien();

        $sebelum = [
            'nama_lengkap' => $pasien->nama_lengkap,
            'nomor_identitas' => $pasien->nomor_identitas ?? '',
            'tanggal_lahir' => $pasien->tanggal_lahir?->format('Y-m-d') ?? '',
            'jenis_kelamin' => $pasien->jenis_kelamin?->value ?? '',
            'nomor_telepon' => $pasien->nomor_telepon ?? '',
            'alamat_email' => $pasien->alamat_email ?? '',
            'alamat' => $pasien->alamat ?? '',
        ];

        try {
            $pasien->update($data);
        } catch (QueryException $kesalahan) {
            if ($this->adalahDuplikatNik($kesalahan)) {
                return $this->responsBentrokNik($request, $data['nomor_identitas'] ?? null, $pasien->id_pasien);
            }

            throw $kesalahan;
        }

        $pasien->refresh();

        $diff = CatatanAktivitas::diff($sebelum, [
            'nama_lengkap' => $pasien->nama_lengkap,
            'nomor_identitas' => $pasien->nomor_identitas ?? '',
            'tanggal_lahir' => $pasien->tanggal_lahir?->format('Y-m-d') ?? '',
            'jenis_kelamin' => $pasien->jenis_kelamin?->value ?? '',
            'nomor_telepon' => $pasien->nomor_telepon ?? '',
            'alamat_email' => $pasien->alamat_email ?? '',
            'alamat' => $pasien->alamat ?? '',
        ]);

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Perbarui, 'pasien', $pasien->id_pasien, array_merge(
            ['subjek' => "{$pasien->nama_lengkap} ({$pasien->nomor_rekam_medis})"],
            $diff,
        ));

        return $this->responsSimpan(
            $request,
            route('pasien.show', $pasien),
            'Data diperbarui',
            'Perubahan data pasien berhasil disimpan.',
        );
    }

    public function destroy(Request $request, Pasien $pasien): RedirectResponse
    {
        Gate::authorize('delete', $pasien);

        $idPasien = $pasien->id_pasien;
        $subjek = "{$pasien->nama_lengkap} ({$pasien->nomor_rekam_medis})";

        $pasien->delete();

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Hapus, 'pasien', $idPasien, ['subjek' => $subjek]);

        return redirect()->route('pasien.index')
            ->with('toast', ['jenis' => 'sukses', 'judul' => 'Pasien dihapus', 'pesan' => 'Data pasien telah dihapus dari sistem.']);
    }

    private function nomorRekamMedisBaru(): string
    {
        return Cache::lock('pasien:nomor', 10)->get(function (): string {
            $tahun = now()->format('Y');
            $terakhir = Pasien::query()->where('nomor_rekam_medis', 'like', 'RM-'.$tahun.'%')->count();

            return 'RM-'.$tahun.str_pad((string) ($terakhir + 1), 5, '0', STR_PAD_LEFT);
        });
    }

    private function adalahDuplikatNik(QueryException $kesalahan): bool
    {
        $sqlState = (string) ($kesalahan->errorInfo[0] ?? $kesalahan->getCode());
        $driverCode = (int) ($kesalahan->errorInfo[1] ?? 0);
        $pesan = $kesalahan->getMessage();

        if (! in_array($sqlState, ['23000', '23505'], true) && ! in_array($driverCode, [1062, 19], true)) {
            return false;
        }

        return str_contains($pesan, 'nomor_identitas') || str_contains($pesan, 'pasien_nomor_identitas_unique');
    }

    private function responsBentrokNik(Request $request, ?string $nik, ?int $ignoreId = null): RedirectResponse|JsonResponse
    {
        $bentrok = is_string($nik) && $nik !== ''
            ? Pasien::query()
                ->select(['id_pasien', 'nama_lengkap', 'nomor_rekam_medis'])
                ->where('nomor_identitas', $nik)
                ->when($ignoreId !== null, fn ($q) => $q->where('id_pasien', '!=', $ignoreId))
                ->first()
            : null;

        $pesan = $bentrok !== null
            ? "NIK sudah terdaftar atas nama {$bentrok->nama_lengkap} ({$bentrok->nomor_rekam_medis}). Satu NIK hanya dapat dimiliki satu pasien."
            : 'NIK ini sudah terdaftar pada pasien lain. Satu NIK hanya dapat dimiliki satu pasien.';

        $dataBentrok = $bentrok !== null ? [
            'id_pasien' => $bentrok->id_pasien,
            'nama_lengkap' => $bentrok->nama_lengkap,
            'nomor_rekam_medis' => $bentrok->nomor_rekam_medis,
            'url_kunjungan' => route('kunjungan.create', ['pasien_id' => $bentrok->id_pasien]),
            'url_detail' => route('pasien.show', $bentrok),
        ] : null;

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $pesan,
                'errors' => ['nomor_identitas' => [$pesan]],
                'nik_duplikat_pasien' => $dataBentrok,
            ], 422);
        }

        $redirect = back()->withInput()->withErrors(['nomor_identitas' => $pesan]);

        if ($dataBentrok !== null) {
            $redirect->with('nik_duplikat_pasien', $dataBentrok);
        }

        return $redirect;
    }
}
