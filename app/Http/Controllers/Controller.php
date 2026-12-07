<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\Paginasi;
use App\View\Composers\SidebarBadgeComposer;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

abstract class Controller
{
    use AuthorizesRequests, Paginasi, ValidatesRequests;

    /**
     * Kembalikan respons JSON terstandar untuk Progressive AJAX tombol simpan,
     * atau redirect + flash toast untuk permintaan HTML tradisional (fallback non-AJAX).
     *
     * @param  array<string, mixed>  $tambahan
     */
    protected function responsSimpan(
        Request $request,
        string $redirectUrl,
        string $judulToast,
        string $pesanToast,
        int $statusJson = 200,
        bool $reloadPenuh = false,
        bool $sertakanBadgeSidebar = false,
        array $tambahan = [],
    ): RedirectResponse|JsonResponse {
        if ($request->expectsJson()) {
            $payload = array_merge([
                'berhasil' => true,
                'jenis' => 'sukses',
                'judul' => $judulToast,
                'pesan' => $pesanToast,
                'redirect_url' => $redirectUrl,
                'reload_penuh' => $reloadPenuh,
            ], $tambahan);

            if ($sertakanBadgeSidebar && $request->user() !== null) {
                $payload['sidebar_badges'] = app(SidebarBadgeComposer::class)
                    ->hitungUntukPengguna($request->user());
            }

            return response()->json($payload, $statusJson);
        }

        return redirect()->to($redirectUrl)->with('toast', [
            'jenis' => 'sukses',
            'judul' => $judulToast,
            'pesan' => $pesanToast,
        ]);
    }

    /**
     * Kembalikan potongan fragmen Blade saat permintaan berasal dari live filter search,
     * atau halaman penuh saat diakses normal via navigasi/URL.
     *
     * @param  list<string>  $fragmen
     */
    protected function responsFilter(Request $request, View $tampilan, array $fragmen = ['filter-hasil']): View|Response
    {
        if ($request->header('X-Filter-Search') === '1') {
            $html = count($fragmen) === 1
                ? $tampilan->fragment($fragmen[0])
                : $tampilan->fragments($fragmen);

            return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        }

        return $tampilan;
    }
}
