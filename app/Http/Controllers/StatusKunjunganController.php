<?php

namespace App\Http\Controllers;

use App\Enums\JenisAktivitas;
use App\Enums\JenisNotifikasi;
use App\Enums\StatusKunjungan;
use App\Models\CatatanAktivitas;
use App\Models\Kunjungan;
use App\Models\Pengguna;
use App\Services\LayananNotifikasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StatusKunjunganController extends Controller
{
    public function __construct(private LayananNotifikasi $notifikasi) {}

    public function panggil(Request $request, Kunjungan $kunjungan): RedirectResponse|JsonResponse
    {
        $this->authorize('panggil', $kunjungan);

        $kunjungan->loadMissing('pasien');
        $namaPasien = $kunjungan->pasien?->nama_lengkap;
        $pesan = $namaPasien
            ? 'Antrean '.$kunjungan->kodeAntrean().' ('.$namaPasien.') dipanggil.'
            : 'Antrean '.$kunjungan->kodeAntrean().' dipanggil.';

        return $this->ubahStatus($request, $kunjungan, StatusKunjungan::Dipanggil, 'Pasien dipanggil', $pesan);
    }

    public function panggilUlang(Request $request, Kunjungan $kunjungan): RedirectResponse|JsonResponse
    {
        $this->authorize('panggilUlang', $kunjungan);

        abort_unless($kunjungan->status_kunjungan?->value === 'dipanggil', 422, 'Hanya antrean yang sedang dipanggil yang dapat dipanggil ulang.');

        $kunjungan->forceFill(['dipanggil_pada' => now()])->save();
        $kunjungan->loadMissing('pasien');

        $namaPasien = $kunjungan->pasien?->nama_lengkap;
        $pesan = $namaPasien
            ? 'Antrean '.$kunjungan->kodeAntrean().' ('.$namaPasien.') dipanggil ulang.'
            : 'Antrean '.$kunjungan->kodeAntrean().' dipanggil ulang.';

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Status, 'kunjungan', $kunjungan->id_kunjungan, ['aksi' => 'panggil_ulang']);

        if ($request->expectsJson()) {
            $kunjungan->loadMissing('dokter.pengguna');

            return response()->json([
                'ok' => true,
                'kode_antrean' => $kunjungan->kodeAntrean(),
                'status' => $kunjungan->status_kunjungan?->value,
                'status_label' => $kunjungan->status_kunjungan?->label(),
                'nama_dokter' => $this->namaDokter($kunjungan),
                'dipanggil_pada' => $kunjungan->dipanggil_pada?->format('H:i'),
                'pesan' => $pesan,
            ]);
        }

        return back()->with('toast', ['jenis' => 'sukses', 'judul' => 'Panggilan ulang', 'pesan' => $pesan]);
    }

    public function kembalikan(Request $request, Kunjungan $kunjungan): RedirectResponse|JsonResponse
    {
        $this->authorize('kembalikan', $kunjungan);

        abort_unless($kunjungan->status_kunjungan?->value === 'dipanggil', 422, 'Hanya antrean yang dipanggil yang dapat dikembalikan ke menunggu.');

        $kunjungan->loadMissing('pasien');
        $namaPasien = $kunjungan->pasien?->nama_lengkap;
        $pesan = 'Antrean '.$kunjungan->kodeAntrean().($namaPasien ? ' ('.$namaPasien.')' : '').' dikembalikan ke daftar menunggu.';

        return $this->ubahStatus($request, $kunjungan, StatusKunjungan::Menunggu, 'Antrean dikembalikan', $pesan);
    }

    public function mulaiKonsultasi(Request $request, Kunjungan $kunjungan): RedirectResponse|JsonResponse
    {
        $this->authorize('mulaiKonsultasi', $kunjungan);

        $respons = $this->ubahStatus($request, $kunjungan, StatusKunjungan::SedangKonsultasi, 'Konsultasi dimulai', 'Konsultasi untuk antrean '.$kunjungan->kodeAntrean().' dimulai.');

        if ($request->boolean('lanjut') && ! $request->expectsJson()) {
            return redirect()->route('pemeriksaan.show', $kunjungan)
                ->with('toast', ['jenis' => 'sukses', 'judul' => 'Konsultasi dimulai', 'pesan' => 'Silakan lakukan pemeriksaan pasien.']);
        }

        return $respons;
    }

    public function selesai(Request $request, Kunjungan $kunjungan): RedirectResponse|JsonResponse
    {
        $this->authorize('selesai', $kunjungan);

        return $this->ubahStatus($request, $kunjungan, StatusKunjungan::Selesai, 'Kunjungan selesai', 'Kunjungan antrean '.$kunjungan->kodeAntrean().' telah diselesaikan.');
    }

    public function batalkan(Request $request, Kunjungan $kunjungan): RedirectResponse|JsonResponse
    {
        $this->authorize('batalkan', $kunjungan);

        $alasan = $request->validate([
            'alasan_pembatalan' => ['required', 'string', 'max:500'],
        ])['alasan_pembatalan'];

        $dari = '';

        $kunjungan = DB::transaction(function () use ($kunjungan, $alasan, &$dari): Kunjungan {
            $terkunci = Kunjungan::query()->whereKey($kunjungan->getKey())->lockForUpdate()->firstOrFail();
            $dari = $terkunci->status_kunjungan?->value ?? 'menunggu';

            abort_unless(
                StatusKunjungan::bolehTransisi($dari, StatusKunjungan::Dibatalkan->value),
                422,
                'Kunjungan yang sudah selesai atau dibatalkan tidak dapat dibatalkan.'
            );

            $terkunci->forceFill([
                'status_kunjungan' => StatusKunjungan::Dibatalkan->value,
                'catatan_administratif' => $alasan,
            ])->save();

            return $terkunci;
        });

        $kunjungan->loadMissing('pasien');
        $namaPasien = $kunjungan->pasien?->nama_lengkap;
        $pesan = 'Antrean '.$kunjungan->kodeAntrean().($namaPasien ? ' ('.$namaPasien.')' : '').' dibatalkan.';

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Pembatalan, 'kunjungan', $kunjungan->id_kunjungan, [
            'dari' => $dari,
            'ke' => StatusKunjungan::Dibatalkan->value,
            'alasan' => $alasan,
        ]);

        $this->beriTahuResepsionis('Pendaftaran dibatalkan', $pesan);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'status' => 'dibatalkan', 'pesan' => $pesan]);
        }

        return back()->with('toast', ['jenis' => 'peringatan', 'judul' => 'Kunjungan dibatalkan', 'pesan' => $pesan]);
    }

    private function ubahStatus(Request $request, Kunjungan $kunjungan, StatusKunjungan $target, string $judul, string $pesan): RedirectResponse|JsonResponse
    {
        $dari = '';

        $kunjungan = DB::transaction(function () use ($kunjungan, $target, &$dari): Kunjungan {
            $terkunci = Kunjungan::query()->whereKey($kunjungan->getKey())->lockForUpdate()->firstOrFail();
            $dari = $terkunci->status_kunjungan?->value ?? 'menunggu';

            abort_unless(StatusKunjungan::bolehTransisi($dari, $target->value), 422, 'Transisi status tidak sah.');

            if ($target === StatusKunjungan::Dipanggil) {
                $aktifLain = Kunjungan::query()
                    ->whereDate('tanggal_kunjungan', $terkunci->tanggal_kunjungan ?? today())
                    ->whereKeyNot($terkunci->getKey())
                    ->whereIn('status_kunjungan', [StatusKunjungan::Dipanggil->value, StatusKunjungan::SedangKonsultasi->value])
                    ->lockForUpdate()
                    ->first();

                abort_if(
                    $aktifLain !== null,
                    422,
                    'Antrean '.$aktifLain?->kodeAntrean().' masih aktif dipanggil atau sedang konsultasi. Selesaikan atau kembalikan terlebih dahulu.'
                );
            }

            $atribut = ['status_kunjungan' => $target->value];

            if ($target === StatusKunjungan::Dipanggil) {
                $atribut['dipanggil_pada'] = now();
            }

            if ($target === StatusKunjungan::SedangKonsultasi) {
                $atribut['mulai_konsultasi_pada'] = now();
            }

            if ($target === StatusKunjungan::Selesai) {
                $atribut['selesai_pada'] = now();
            }

            if ($target === StatusKunjungan::Menunggu) {
                $atribut['dipanggil_pada'] = null;
            }

            $terkunci->forceFill($atribut)->save();

            return $terkunci;
        });

        CatatanAktivitas::catat($request->user(), JenisAktivitas::Status, 'kunjungan', $kunjungan->id_kunjungan, ['dari' => $dari, 'ke' => $target->value]);

        $this->beriTahuResepsionis($judul, $pesan);

        if ($request->expectsJson()) {
            $kunjungan->loadMissing('dokter.pengguna');

            return response()->json([
                'ok' => true,
                'id_kunjungan' => $kunjungan->id_kunjungan,
                'kode_antrean' => $kunjungan->kodeAntrean(),
                'status' => $target->value,
                'status_label' => $target->label(),
                'nama_dokter' => $this->namaDokter($kunjungan),
                'dipanggil_pada' => $kunjungan->dipanggil_pada?->format('H:i'),
                'pesan' => $pesan,
            ]);
        }

        return back()->with('toast', ['jenis' => 'sukses', 'judul' => $judul, 'pesan' => $pesan]);
    }

    private function namaDokter(Kunjungan $kunjungan): string
    {
        $nama = $kunjungan->dokter?->pengguna?->nama_lengkap;

        if ($nama === null) {
            return 'dr. Sumarwanto';
        }

        return str_starts_with($nama, 'dr.') ? $nama : 'dr. '.$nama;
    }

    private function beriTahuResepsionis(string $judul, string $pesan): void
    {
        Pengguna::query()
            ->where('status_aktif', true)
            ->whereHas('peran', fn ($q) => $q->where('nama_peran', 'resepsionis'))
            ->get()
            ->each(fn (Pengguna $p) => $this->notifikasi->kirim($p, JenisNotifikasi::StatusAntrean, $judul, $pesan));
    }
}
