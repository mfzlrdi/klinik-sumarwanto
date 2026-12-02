<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Hapus foto profil demo bawaan pada akun contoh agar avatar memakai inisial
        // yang konsisten. Foto profil yang diunggah sendiri oleh pengguna tetap dipertahankan.
        DB::table('pengguna')
            ->whereIn('alamat_email', ['resepsionis@praktik.test', 'admin@praktik.test'])
            ->update(['foto_profil' => null]);
    }

    public function down(): void
    {
        // Perubahan data tidak dikembalikan.
    }
};
