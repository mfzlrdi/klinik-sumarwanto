<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\Paginasi;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

abstract class Controller
{
    use AuthorizesRequests, Paginasi, ValidatesRequests;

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
