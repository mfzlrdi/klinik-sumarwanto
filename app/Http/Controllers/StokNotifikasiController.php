<?php

namespace App\Http\Controllers;

use App\Enums\JenisAktivitas;
use App\Enums\JenisNotifikasi;
use App\Models\CatatanAktivitas;
use App\Models\Notifikasi;
use App\Models\Obat;
use App\Models\Pengguna;
use App\Services\LayananNotifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StokNotifikasiController extends Controller
{
    public function __construct(private readonly LayananNotifikasi $notifikasi) {}

    public function __invoke(Request $request): RedirectResponse
    {
        $ringkasan = Obat::ringkasanStatusStok(Obat::query()->aktif());
        $jumlah = $ringkasan['perlu_restock'];

        if ($jumlah === 0) {
            return back()->with('toast', [
                'jenis' => 'info',
                'judul' => 'Stok aman',
                'pesan' => 'Tidak ada obat yang menipis saat ini.',
            ]);
        }

        $sudahDikirim = Notifikasi::query()
            ->where('jenis_notifikasi', JenisNotifikasi::StokObatMenipis->value)
            ->where('dibuat_pada', '>=', now()->subMinutes(15))
            ->exists();

        if ($sudahDikirim) {
            return back()->with('toast', [
                'jenis' => 'info',
                'judul' => 'Sudah diberitahukan',
                'pesan' => 'Notifikasi stok baru saja dikirim. Tunggu beberapa saat sebelum mengirim lagi.',
            ]);
        }

        $penerima = Pengguna::query()
            ->where('status_aktif', true)
            ->whereHas('peran', fn ($q) => $q->where('nama_peran', 'administrator'))
            ->get();

        if ($penerima->isEmpty()) {
            return back()->with('toast', [
                'jenis' => 'info',
                'judul' => 'Administrator belum ada',
                'pesan' => 'Belum ada akun administrator yang dapat menerima notifikasi.',
            ]);
        }

        $habis = $ringkasan['habis'];
        $menipis = $ringkasan['stok_menipis'];
        $daftar = Obat::query()
            ->aktif()
            ->perluRestock()
            ->urutPrioritasRestock()
            ->limit(5)
            ->get();

        if ($menipis > 0 && $habis > 0) {
            $pesan = "Resepsionis melaporkan {$jumlah} jenis obat perlu restock ({$menipis} menipis dan {$habis} habis). Periksa katalog obat.";
        } elseif ($habis > 0) {
            $pesan = "Resepsionis melaporkan {$habis} jenis obat habis. Periksa katalog obat.";
        } else {
            $pesan = "Resepsionis melaporkan {$menipis} jenis obat menipis. Periksa katalog obat.";
        }

        foreach ($penerima as $admin) {
            $this->notifikasi->kirim(
                $admin,
                JenisNotifikasi::StokObatMenipis,
                'Stok obat perlu dipantau',
                $pesan,
                [
                    'jumlah' => $jumlah,
                    'habis' => $habis,
                    'daftar' => $daftar->map(fn (Obat $obat): string => $obat->namaLengkap())->all(),
                ],
            );
        }

        CatatanAktivitas::catat(
            $request->user(),
            JenisAktivitas::Status,
            'stok_obat',
            $daftar->first()?->id_obat ?? 0,
            ['jumlah' => $jumlah, 'habis' => $habis],
        );

        return back()->with('toast', [
            'jenis' => 'sukses',
            'judul' => 'Notifikasi terkirim',
            'pesan' => $jumlah.' jenis obat dilaporkan ke administrator.',
        ]);
    }
}
