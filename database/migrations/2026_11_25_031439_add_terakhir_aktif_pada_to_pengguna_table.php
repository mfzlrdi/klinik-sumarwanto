<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jejak aktivitas terakhir pengguna untuk deteksi presence (online/offline).
     * Cache tetap menjadi sumber utama; kolom ini adalah cadangan tahan-restart
     * sekaligus sumber urutan "terakhir aktif" pada widget tim praktik.
     */
    public function up(): void
    {
        Schema::table('pengguna', function (Blueprint $table): void {
            $table->timestamp('terakhir_aktif_pada')->nullable()->after('terakhir_masuk_pada');
        });
    }

    public function down(): void
    {
        Schema::table('pengguna', function (Blueprint $table): void {
            $table->dropColumn('terakhir_aktif_pada');
        });
    }
};
