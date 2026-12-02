<?php

namespace App\Http\Middleware;

use App\Services\LayananBreadcrumb;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class RekamRiwayatBreadcrumb
{
    public function __construct(public LayananBreadcrumb $layananBreadcrumb) {}

    /**
     * Merekam navigasi halaman HTML terautentikasi ke dalam riwayat breadcrumb di session
     * dan melakukan rollback otomatis bila respons gagal atau bukan dokumen HTML.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->layananBreadcrumb->bolehDirekam($request)) {
            View::share('dataBreadcrumb', $this->layananBreadcrumb->susunTampilan(
                $this->layananBreadcrumb->semua($request),
            ));

            return $next($request);
        }

        $riwayatSebelumnya = $this->layananBreadcrumb->semua($request);
        $riwayatTerbaru = $this->layananBreadcrumb->rekam($request);

        View::share('dataBreadcrumb', $this->layananBreadcrumb->susunTampilan($riwayatTerbaru));

        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            $this->layananBreadcrumb->simpan($request, $riwayatSebelumnya);

            throw $exception;
        }

        if (! $this->adalahResponsHalamanHtml($response)) {
            $this->layananBreadcrumb->simpan($request, $riwayatSebelumnya);
        }

        return $response;
    }

    private function adalahResponsHalamanHtml(Response $response): bool
    {
        if ($response->getStatusCode() !== 200) {
            return false;
        }

        $tipeKonten = (string) $response->headers->get('Content-Type', '');

        if ($tipeKonten === '') {
            return true;
        }

        return str_contains(strtolower($tipeKonten), 'text/html');
    }
}
