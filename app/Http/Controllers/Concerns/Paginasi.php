<?php

namespace App\Http\Controllers\Concerns;

trait Paginasi
{
    /**
     * Jumlah entri per halaman dari query string, dibatasi pada pilihan yang tersedia.
     */
    protected function perPage(int $bawaan = 10): int
    {
        $nilai = (int) request()->query('per_page', $bawaan);

        return in_array($nilai, [10, 25, 50, 100], true) ? $nilai : $bawaan;
    }
}
