<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

trait MengurutkanTabel
{
    /**
     * Terapkan pengurutan tabel dari query string dengan whitelist kolom.
     *
     * @param  array<int, string>  $kolom
     */
    protected function urutkan(Request $request, Builder $query, array $kolom, string $standar = 'dibuat_pada', string $arahStandar = 'desc'): Builder
    {
        $sort = (string) $request->query('sort', $standar);
        $arah = strtolower((string) $request->query('direction', $arahStandar));

        if (! in_array($sort, $kolom, true)) {
            $sort = $standar;
        }

        if (! in_array($arah, ['asc', 'desc'], true)) {
            $arah = $arahStandar;
        }

        return $query->orderBy($sort, $arah);
    }
}
