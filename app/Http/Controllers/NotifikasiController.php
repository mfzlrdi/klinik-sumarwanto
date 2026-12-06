<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\View\Composers\SidebarBadgeComposer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    /**
     * Halaman riwayat notifikasi (navigasi browser) atau data JSON untuk dropdown.
     */
    public function index(Request $request): JsonResponse|View
    {
        $pengguna = $request->user();

        if ($request->expectsJson()) {
            $notifikasi = $pengguna->notifikasiTerbaru()
                ->limit(20)
                ->get()
                ->map(fn (Notifikasi $n): array => [
                    'id' => $n->id_notifikasi,
                    'jenis' => $n->jenis_notifikasi?->value,
                    'judul' => $n->judul_notifikasi,
                    'pesan' => $n->pesan_notifikasi,
                    'data' => $n->data_tambahan,
                    'dibaca' => $n->dibaca_pada !== null,
                    'waktu' => $n->dibuat_pada?->diffForHumans(),
                    'tautan' => $n->tautan(),
                ]);

            return response()->json([
                'notifikasi' => $notifikasi,
                'belum_dibaca' => $pengguna->jumlahNotifikasiBelumDibaca(),
            ]);
        }

        $filter = $request->string('filter')->toString();

        $daftar = $pengguna->notifikasiTerbaru()
            ->when($filter === 'belum', fn ($q) => $q->whereNull('dibaca_pada'))
            ->when($filter === 'dibaca', fn ($q) => $q->whereNotNull('dibaca_pada'))
            ->paginate($this->perPage())
            ->withQueryString();

        return view('notifikasi.index', [
            'notifikasi' => $daftar,
            'filter' => $filter,
            'belumDibaca' => $pengguna->jumlahNotifikasiBelumDibaca(),
        ]);
    }

    /**
     * Endpoint poling ringan khusus jumlah belum dibaca, daftar terbaru untuk notifikasi desktop,
     * serta hitungan badge angka sidebar sesuai peran pengguna aktif.
     */
    public function terbaru(Request $request, SidebarBadgeComposer $sidebarBadge): JsonResponse
    {
        $pengguna = $request->user();

        $terbaru = $pengguna->notifikasiTerbaru()
            ->whereNull('dibaca_pada')
            ->limit(10)
            ->get()
            ->map(fn (Notifikasi $n): array => [
                'id' => $n->id_notifikasi,
                'jenis' => $n->jenis_notifikasi?->value,
                'title' => $n->judul_notifikasi,
                'message' => $n->pesan_notifikasi,
                'url' => $n->tautan() ?? route('notifikasi.index'),
                'created_at' => $n->dibuat_pada?->toIso8601String(),
            ])
            ->values();

        $sidebarBadges = $sidebarBadge->hitungUntukPengguna($pengguna);

        return response()->json([
            'unread_count' => $sidebarBadges['riwayat_notifikasi'] ?? $pengguna->jumlahNotifikasiBelumDibaca(),
            'latest' => $terbaru,
            'sidebar_badges' => $sidebarBadges,
        ]);
    }

    public function tandaiDibaca(Request $request, Notifikasi $notifikasi, SidebarBadgeComposer $sidebarBadge): JsonResponse|RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($notifikasi->id_pengguna_penerima === $pengguna->id_pengguna, 403);

        $jumlahDitandai = $notifikasi->dibaca_pada === null ? 1 : 0;
        $notifikasi->tandaiDibaca();

        if ($request->expectsJson() || $request->ajax()) {
            $sidebarBadges = $sidebarBadge->hitungUntukPengguna($pengguna);
            $belumDibaca = $sidebarBadges['riwayat_notifikasi'] ?? $pengguna->jumlahNotifikasiBelumDibaca();

            return response()->json([
                'berhasil' => true,
                'pesan' => 'Notifikasi ditandai sudah dibaca.',
                'id_notifikasi' => $notifikasi->id_notifikasi,
                'jumlah_ditandai' => $jumlahDitandai,
                'belum_dibaca' => $belumDibaca,
                'sidebar_badges' => $sidebarBadges,
            ]);
        }

        return back()->with('toast', ['jenis' => 'sukses', 'judul' => 'Notifikasi dibaca', 'pesan' => 'Notifikasi ditandai sudah dibaca.']);
    }

    public function tandaiSemuaDibaca(Request $request, SidebarBadgeComposer $sidebarBadge): JsonResponse|RedirectResponse
    {
        $pengguna = $request->user();

        $jumlahDitandai = $pengguna->notifikasiTerbaru()
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);

        if ($request->expectsJson() || $request->ajax()) {
            $sidebarBadges = $sidebarBadge->hitungUntukPengguna($pengguna);

            return response()->json([
                'berhasil' => true,
                'pesan' => 'Semua notifikasi ditandai sudah dibaca.',
                'id_notifikasi' => null,
                'jumlah_ditandai' => $jumlahDitandai,
                'belum_dibaca' => $sidebarBadges['riwayat_notifikasi'] ?? 0,
                'sidebar_badges' => $sidebarBadges,
            ]);
        }

        return back()->with('toast', ['jenis' => 'sukses', 'judul' => 'Semua dibaca', 'pesan' => 'Semua notifikasi ditandai sudah dibaca.']);
    }
}
