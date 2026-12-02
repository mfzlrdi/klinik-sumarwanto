<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catatan_aktivitas', function (Blueprint $table): void {
            $table->string('deskripsi_aktivitas', 255)->nullable()->after('id_data_terkait');
            $table->string('perangkat', 255)->nullable()->after('alamat_ip');
        });
    }

    public function down(): void
    {
        Schema::table('catatan_aktivitas', function (Blueprint $table): void {
            $table->dropColumn(['deskripsi_aktivitas', 'perangkat']);
        });
    }
};
