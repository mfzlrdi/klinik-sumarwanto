<?php

namespace App\Http\Controllers;

use App\Enums\JenisAktivitas;
use App\Http\Controllers\Concerns\MengurutkanTabel;
use App\Models\CatatanAktivitas;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\Pengguna;
use App\Services\PenyelesaiCatatanAktivitas;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class CatatanAktivitasController extends Controller
{
    use MengurutkanTabel;

    public function __construct(private readonly PenyelesaiCatatanAktivitas $penyelesai) {}

    public function __invoke(Request $request): View|Response
    {
        abort_unless($request->user()->memilikiPeran('administrator'), 403);

        $cari = $request->string('q')->trim()->toString();
        $penggunaId = $request->string('pengguna_id')->trim()->toString();
        $jenis = $request->string('jenis')->trim()->toString();
        $entitas = $request->string('entitas')->trim()->toString();
        $tanggalMulai = $request->date('tanggal_mulai')?->format('Y-m-d') ?? '';
        $tanggalSelesai = $request->date('tanggal_selesai')?->format('Y-m-d') ?? '';

        if ($tanggalMulai !== '' && $tanggalSelesai !== '' && $tanggalSelesai < $tanggalMulai) {
            $tanggalSelesai = $tanggalMulai;
        }

        $jenisValid = array_map(fn (JenisAktivitas $j): string => $j->value, JenisAktivitas::cases());
        if ($jenis !== '' && $jenis !== 'autentikasi' && ! in_array($jenis, $jenisValid, true)) {
            $jenis = '';
        }

        $daftarEntitas = PenyelesaiCatatanAktivitas::daftarEntitas();
        if ($entitas !== '' && ! array_key_exists($entitas, $daftarEntitas)) {
            $entitas = '';
        }

        $query = CatatanAktivitas::query()
            ->with(['pengguna.peran'])
            ->when($penggunaId !== '', function ($q) use ($penggunaId): void {
                if ($penggunaId === 'sistem') {
                    $q->whereNull('id_pengguna');
                } elseif (ctype_digit($penggunaId)) {
                    $q->where('id_pengguna', (int) $penggunaId);
                }
            })
            ->when($jenis !== '', function ($q) use ($jenis): void {
                if ($jenis === 'autentikasi') {
                    $q->whereIn('jenis_aktivitas', [JenisAktivitas::Masuk->value, JenisAktivitas::Keluar->value]);
                } else {
                    $q->where('jenis_aktivitas', $jenis);
                }
            })
            ->when($entitas !== '', fn ($q) => $q->where('nama_entitas', $entitas))
            ->when($tanggalMulai !== '', fn ($q) => $q->whereDate('dibuat_pada', '>=', $tanggalMulai))
            ->when($tanggalSelesai !== '', fn ($q) => $q->whereDate('dibuat_pada', '<=', $tanggalSelesai))
            ->when($cari !== '', function ($q) use ($cari): void {
                $angkaBersih = ltrim($cari, '#');
                $q->where(function ($sub) use ($cari, $angkaBersih): void {
                    $sub->where('deskripsi_aktivitas', 'like', "%{$cari}%")
                        ->orWhere('nama_entitas', 'like', "%{$cari}%")
                        ->orWhere('alamat_ip', 'like', "%{$cari}%")
                        ->orWhere('ringkasan_perubahan', 'like', "%{$cari}%")
                        ->orWhereHas('pengguna', fn ($p) => $p->where('nama_lengkap', 'like', "%{$cari}%")->orWhere('alamat_email', 'like', "%{$cari}%"))
                        ->orWhere(function ($qObat) use ($cari): void {
                            $qObat->whereIn('nama_entitas', ['obat', 'stok_obat'])
                                ->whereIn('id_data_terkait', Obat::query()->where('nama_obat', 'like', "%{$cari}%")->select('id_obat'));
                        })
                        ->orWhere(function ($qPasien) use ($cari): void {
                            $qPasien->where('nama_entitas', 'pasien')
                                ->whereIn('id_data_terkait', Pasien::query()->where('nama_lengkap', 'like', "%{$cari}%")->orWhere('nomor_rekam_medis', 'like', "%{$cari}%")->select('id_pasien'));
                        });

                    if ($angkaBersih !== '' && ctype_digit($angkaBersih)) {
                        $sub->orWhere('id_data_terkait', (int) $angkaBersih)
                            ->orWhere('id_log_aktivitas', (int) $angkaBersih);
                    }
                });
            });

        $aktivitas = $this->urutkan($request, $query, ['dibuat_pada', 'jenis_aktivitas', 'nama_entitas'], 'dibuat_pada', 'desc')
            ->paginate($this->perPage())
            ->withQueryString();

        $terurai = $this->penyelesai->selesaikanKoleksi($aktivitas->getCollection());

        $hariIni = today();
        $statistik = [
            'total' => CatatanAktivitas::query()->count(),
            'hari_ini' => CatatanAktivitas::query()->whereDate('dibuat_pada', $hariIni)->count(),
            'petugas_aktif' => CatatanAktivitas::query()
                ->whereDate('dibuat_pada', $hariIni)
                ->whereNotNull('id_pengguna')
                ->distinct()
                ->count('id_pengguna'),
            'aksi_kritis' => CatatanAktivitas::query()
                ->whereIn('jenis_aktivitas', [JenisAktivitas::Hapus->value, JenisAktivitas::Pembatalan->value])
                ->count(),
        ];

        $daftarPengguna = Pengguna::query()
            ->orderBy('nama_lengkap')
            ->get(['id_pengguna', 'nama_lengkap', 'alamat_email']);

        return $this->responsFilter($request, view('catatan-aktivitas.index', [
            'aktivitas' => $aktivitas,
            'terurai' => $terurai,
            'statistik' => $statistik,
            'daftarPengguna' => $daftarPengguna,
            'daftarJenis' => JenisAktivitas::cases(),
            'daftarEntitas' => $daftarEntitas,
            'filter' => [
                'q' => $cari,
                'pengguna_id' => $penggunaId,
                'jenis' => $jenis,
                'entitas' => $entitas,
                'tanggal_mulai' => $tanggalMulai,
                'tanggal_selesai' => $tanggalSelesai,
            ],
        ]), ['filter-reset-aksi', 'filter-ringkasan', 'filter-hasil']);
    }
}
