<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('obat')
            ->where(function ($query): void {
                $query->whereRaw("LOWER(COALESCE(bentuk_sediaan, '')) LIKE ?", ['%sirup%'])
                    ->orWhereRaw("LOWER(COALESCE(bentuk_sediaan, '')) LIKE ?", ['%suspensi%'])
                    ->orWhereRaw("LOWER(COALESCE(satuan_obat, '')) = ?", ['ml']);
            })
            ->whereRaw("LOWER(COALESCE(satuan_obat, '')) != ?", ['botol'])
            ->update([
                'satuan_obat' => 'botol',
                'diperbarui_pada' => now(),
            ]);
    }

    public function down(): void
    {
        // Sengaja dibiarkan kosong agar satuan obat sirup yang sudah disesuaikan tidak kembali ke 'ml'.
    }
};
