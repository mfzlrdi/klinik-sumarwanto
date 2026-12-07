<?php

namespace App\Http\Controllers;

use App\Enums\JenisAktivitas;
use App\Enums\JenisNotifikasi;
use App\Enums\StatusKunjungan;
use App\Http\Controllers\Concerns\MengurutkanTabel;
use App\Models\CatatanAktivitas;
use App\Models\Kunjungan;
use App\Models\Pasien;
use App\Models\Pengguna;
use App\Services\LayananAntrean;
use App\Services\LayananNotifikasi;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class KunjunganController extends Controller
{
    use MengurutkanTabel;

    private const BATAS_MUAT_PASIEN = 200;

    private const STATUS_ANTREAN_AKTIF = [
        StatusKunjungan::Menunggu->value,
        StatusKunjungan::Dipanggil->value,
        StatusKunjungan::SedangKonsultasi->value,
    ];

    public function __construct(
        private LayananAntrean $antrean,
        private LayananNotifikasi $notifikasi,
    ) {}

    public function index(Request $request): View|Response
    {
        Gate::authorize('viewAny', Kunjungan::class);

        $tanggal = ($request->date('tanggal') ?? today())->format('Y-m-d');
        $status = $request->string('status')->toString();
        $cari = $request->string('cari')->trim()->toString();

        $dasarQuery = Kunjungan::query()
            ->with(['pasien', 'dokter.pengguna'])
            ->whereDate('tanggal_kunjungan', $tanggal)
            ->when($status !== '', fn ($q) => $q->where('status_kunjungan', $status));

        $totalSemua = (clone $dasarQuery)->count();

        $kunjungan = (clone $dasarQuery)->when($cari !== '', function ($q) use ($cari): void {
            $nomorAntrean = preg_match('/^(?:A-?)?0*(\d+)$/i', $cari, $cocok) === 1
                ? (int) $cocok[1]
                : null;

            $q->where(function ($sub) use ($cari, $nomorAntrean): void {
                $sub->where('keluhan_awal', 'like', "%{$cari}%")
                    ->orWhereHas('pasien', fn ($p) => $p
                        ->where('nama_lengkap', 'like', "%{$cari}%")
                        ->orWhere('nomor_rekam_medis', 'like', "%{$cari}%"));

                if ($nomorAntrean !== null && $nomorAntrean > 0) {
                    $sub->orWhere('nomor_antrean', $nomorAntrean);
                }
            });
        });

        $kunjungan = $this->urutkan($request, $kunjungan, ['nomor_antrean', 'status_kunjungan', 'dibuat_pada'], 'nomor_antrean', 'asc')
            ->paginate($this->perPage())
            ->withQueryString();

        return $this->responsFilter($request, view('kunjungan.index', [
            'kunjungan' => $kunjungan,
            'tanggal' => $tanggal,
            'status' => $status,
            'cari' => $cari,
            'totalSemua' => $totalSemua,
            'statusKunjungan' => StatusKunjungan::cases(),
        ]), ['filter-ringkasan', 'filter-hasil']);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Kunjungan::class);

        $idPasienAwal = (int) ($request->old('id_pasien') ?: $request->integer('id_pasien') ?: $request->integer('pasien_id'));
        $tanggalDefault = today()->format('Y-m-d');
        $tanggalAktif = (string) old('tanggal_kunjungan', $tanggalDefault);
        $ringkasanTanggal = $this->hitungRingkasanTanggal($tanggalAktif);

        $totalPasien = Pasien::query()->count();
        $daftarModel = Pasien::query()
            ->withMax('kunjungan', 'tanggal_kunjungan')
            ->orderBy('nama_lengkap')
            ->limit(self::BATAS_MUAT_PASIEN)
            ->get();

        $pasienModel = null;
        if ($idPasienAwal > 0) {
            $pasienModel = Pasien::query()
                ->withMax('kunjungan', 'tanggal_kunjungan')
                ->find($idPasienAwal);

            if ($pasienModel !== null && ! $daftarModel->contains('id_pasien', $pasienModel->id_pasien)) {
                $daftarModel->prepend($pasienModel);
            }
        }

        $antreanMap = $ringkasanTanggal['antrean_aktif'];
        $daftarPasien = $daftarModel
            ->map(fn (Pasien $item): array => $this->formatPasienPendaftaran($item, $antreanMap))
            ->values()
            ->all();

        $pasienTerpilih = $pasienModel !== null
            ? $this->formatPasienPendaftaran($pasienModel, $antreanMap)
            : null;

        return view('kunjungan.create', [
            'pasien' => $pasienModel,
            'pasienTerpilih' => $pasienTerpilih,
            'daftarPasien' => $daftarPasien,
            'totalPasien' => $totalPasien,
            'semuaTermuat' => $totalPasien <= self::BATAS_MUAT_PASIEN,
            'tanggal' => $tanggalDefault,
            'ringkasanTanggal' => $ringkasanTanggal,
        ]);
    }

    public function daftarPasienPendaftaran(Request $request): JsonResponse
    {
        Gate::authorize('create', Kunjungan::class);

        $cari = $request->string('q')->trim()->toString();
        $tanggal = $request->string('tanggal')->trim()->toString() ?: today()->format('Y-m-d');
        $ringkasan = $this->hitungRingkasanTanggal($tanggal);

        $query = Pasien::query()->when($cari !== '', function ($q) use ($cari): void {
            $q->where(function ($sub) use ($cari): void {
                $sub->where('nama_lengkap', 'like', "%{$cari}%")
                    ->orWhere('nomor_rekam_medis', 'like', "%{$cari}%")
                    ->orWhere('nomor_identitas', 'like', "%{$cari}%")
                    ->orWhere('nomor_telepon', 'like', "%{$cari}%");
            });
        });

        $totalSemua = Pasien::query()->count();
        $totalCocok = (clone $query)->count();

        $hasil = (clone $query)
            ->withMax('kunjungan', 'tanggal_kunjungan')
            ->orderBy('nama_lengkap')
            ->limit(self::BATAS_MUAT_PASIEN)
            ->get()
            ->map(fn (Pasien $item): array => $this->formatPasienPendaftaran($item, $ringkasan['antrean_aktif']))
            ->values()
            ->all();

        return response()->json([
            'hasil' => $hasil,
            'total_cocok' => $totalCocok,
            'total_semua' => $totalSemua,
        ]);
    }

    public function ringkasanTanggalPendaftaran(Request $request): JsonResponse
    {
        Gate::authorize('create', Kunjungan::class);

        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
        ]);

        return response()->json($this->hitungRingkasanTanggal($data['tanggal']));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', Kunjungan::class);

        $data = $request->validate([
            'id_pasien' => ['required', 'integer', 'exists:pasien,id_pasien'],
            'tanggal_kunjungan' => ['required', 'date', 'after_or_equal:today'],
            'keluhan_awal' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'id_pasien' => 'pasien',
            'tanggal_kunjungan' => 'tanggal kunjungan',
            'keluhan_awal' => 'keluhan awal',
        ]);

        $pasien = Pasien::query()->findOrFail($data['id_pasien']);
        $kunjungan = $this->antrean->daftarkan($pasien, $data['tanggal_kunjungan'], $data['keluhan_awal'] ?? null, $request->user());

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Buat, 'kunjungan', $kunjungan->id_kunjungan, ['nomor_antrean' => $kunjungan->nomor_antrean]);

        $this->beriTahuDokter($kunjungan);

        return $this->responsSimpan(
            $request,
            route('kunjungan.cetak', $kunjungan),
            'Pendaftaran berhasil',
            'Pasien terdaftar dengan antrean '.$kunjungan->kodeAntrean().'.',
            201,
            sertakanBadgeSidebar: true,
        );
    }

    public function show(Kunjungan $kunjungan): View
    {
        Gate::authorize('view', $kunjungan);

        $kunjungan->load(['pasien', 'dokter.pengguna', 'pendaftar', 'rekamMedis']);

        return view('kunjungan.show', ['kunjungan' => $kunjungan]);
    }

    public function cetak(Kunjungan $kunjungan): View
    {
        Gate::authorize('view', $kunjungan);

        $kunjungan->load(['pasien', 'pendaftar']);

        $antreanDiDepan = Kunjungan::query()
            ->whereDate('tanggal_kunjungan', $kunjungan->tanggal_kunjungan)
            ->where('status_kunjungan', 'menunggu')
            ->where('nomor_antrean', '<', $kunjungan->nomor_antrean)
            ->count();

        return view('kunjungan.cetak', [
            'kunjungan' => $kunjungan,
            'antreanDiDepan' => $antreanDiDepan,
        ]);
    }

    private function beriTahuDokter(Kunjungan $kunjungan): void
    {
        $penerima = Pengguna::query()
            ->where('status_aktif', true)
            ->whereHas('peran', fn ($q) => $q->where('nama_peran', 'dokter'))
            ->get();

        foreach ($penerima as $dokter) {
            $this->notifikasi->kirim(
                $dokter,
                JenisNotifikasi::KunjunganBaru,
                'Kunjungan baru terdaftar',
                'Pasien '.$kunjungan->pasien?->nama_lengkap.' masuk antrean dengan nomor '.$kunjungan->kodeAntrean().'.',
                ['id_kunjungan' => $kunjungan->id_kunjungan],
            );
        }
    }

    /**
     * Hitung estimasi kode antrean berikutnya dan daftar kunjungan aktif pada tanggal tertentu.
     *
     * @return array{
     *     tanggal: string,
     *     tanggal_label: string,
     *     tanggal_pendek: string,
     *     estimasi_kode: string,
     *     antrean_aktif: array<int, array{kode_antrean: string, status: string, status_label: string, jumlah: int}>
     * }
     */
    private function hitungRingkasanTanggal(string $tanggalIso): array
    {
        $karbon = today();

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($tanggalIso)) === 1) {
            try {
                $parsed = Carbon::createFromFormat('Y-m-d', trim($tanggalIso));
                if ($parsed !== false) {
                    $karbon = $parsed->startOfDay();
                }
            } catch (\Throwable) {
                $karbon = today();
            }
        }

        $tanggal = $karbon->format('Y-m-d');
        $maks = (int) Kunjungan::query()
            ->whereDate('tanggal_kunjungan', $tanggal)
            ->max('nomor_antrean');
        $estimasiNomor = $maks + 1;
        $estimasiKode = 'A-'.str_pad((string) $estimasiNomor, 3, '0', STR_PAD_LEFT);

        $antreanAktif = [];
        $kunjunganAktif = Kunjungan::query()
            ->whereDate('tanggal_kunjungan', $tanggal)
            ->whereIn('status_kunjungan', self::STATUS_ANTREAN_AKTIF)
            ->orderBy('nomor_antrean')
            ->get(['id_pasien', 'nomor_antrean', 'status_kunjungan'])
            ->groupBy('id_pasien');

        foreach ($kunjunganAktif as $idPasien => $grup) {
            /** @var Kunjungan $pertama */
            $pertama = $grup->first();
            $antreanAktif[(int) $idPasien] = [
                'kode_antrean' => $pertama->kodeAntrean(),
                'status' => $pertama->status_kunjungan->value,
                'status_label' => $pertama->status_kunjungan->label(),
                'jumlah' => $grup->count(),
            ];
        }

        return [
            'tanggal' => $tanggal,
            'tanggal_label' => $karbon->locale('id')->translatedFormat('l, j M Y'),
            'tanggal_pendek' => $karbon->locale('id')->translatedFormat('j M Y'),
            'estimasi_kode' => $estimasiKode,
            'antrean_aktif' => $antreanAktif,
        ];
    }

    /**
     * Format ringkasan biodata pasien untuk daftar master-detail dan preview detail pendaftaran.
     *
     * @param  array<int, array{kode_antrean: string, status: string, status_label: string, jumlah: int}>  $antreanAktifMap
     * @return array{
     *     id: int,
     *     nama: string,
     *     inisial: string,
     *     nomor_rekam_medis: string,
     *     jenis_kelamin: ?string,
     *     tanggal_lahir: ?string,
     *     usia: ?int,
     *     nomor_telepon: ?string,
     *     nomor_identitas: ?string,
     *     alamat: ?string,
     *     kunjungan_terakhir: ?string,
     *     antrean_aktif: ?array{kode_antrean: string, status: string, status_label: string, jumlah: int}
     * }
     */
    private function formatPasienPendaftaran(Pasien $pasien, array $antreanAktifMap): array
    {
        $kata = preg_split('/\s+/', trim((string) $pasien->nama_lengkap)) ?: [];
        $inisial = collect($kata)
            ->filter()
            ->take(2)
            ->map(fn (string $bagian): string => mb_strtoupper(mb_substr($bagian, 0, 1)))
            ->implode('') ?: 'PS';

        $kunjunganTerakhirRaw = $pasien->getAttribute('kunjungan_max_tanggal_kunjungan');
        $kunjunganTerakhir = null;
        if ($kunjunganTerakhirRaw instanceof CarbonInterface) {
            $kunjunganTerakhir = $kunjunganTerakhirRaw->locale('id')->translatedFormat('j M Y');
        } elseif (is_string($kunjunganTerakhirRaw) && $kunjunganTerakhirRaw !== '') {
            try {
                $kunjunganTerakhir = Carbon::parse($kunjunganTerakhirRaw)->locale('id')->translatedFormat('j M Y');
            } catch (\Throwable) {
                $kunjunganTerakhir = null;
            }
        }

        return [
            'id' => $pasien->id_pasien,
            'nama' => $pasien->nama_lengkap,
            'inisial' => $inisial,
            'nomor_rekam_medis' => $pasien->nomor_rekam_medis,
            'jenis_kelamin' => $pasien->jenis_kelamin?->label(),
            'tanggal_lahir' => $pasien->tanggal_lahir?->locale('id')->translatedFormat('j F Y'),
            'usia' => $pasien->usia(),
            'nomor_telepon' => $pasien->nomor_telepon,
            'nomor_identitas' => $pasien->nomor_identitas,
            'alamat' => $pasien->alamat,
            'kunjungan_terakhir' => $kunjunganTerakhir,
            'antrean_aktif' => $antreanAktifMap[$pasien->id_pasien] ?? null,
        ];
    }
}
