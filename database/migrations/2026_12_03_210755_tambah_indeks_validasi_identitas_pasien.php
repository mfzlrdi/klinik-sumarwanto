<?php

use App\Support\NormalisasiPasien;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $nikTerlihat = [];

        DB::table('pasien')
            ->select(['id_pasien', 'nomor_identitas', 'nomor_telepon'])
            ->orderBy('id_pasien')
            ->get()
            ->each(function (object $baris) use (&$nikTerlihat): void {
                $nikBersih = NormalisasiPasien::nik($baris->nomor_identitas);
                $teleponBersih = NormalisasiPasien::telepon($baris->nomor_telepon);

                // Pertahankan NIK pada baris paling awal (MIN id_pasien); kosongkan duplikat yang lebih baru.
                if ($nikBersih !== null) {
                    if (isset($nikTerlihat[$nikBersih])) {
                        $nikBersih = null;
                    } else {
                        $nikTerlihat[$nikBersih] = true;
                    }
                }

                if ($nikBersih !== $baris->nomor_identitas || $teleponBersih !== $baris->nomor_telepon) {
                    DB::table('pasien')
                        ->where('id_pasien', $baris->id_pasien)
                        ->update([
                            'nomor_identitas' => $nikBersih,
                            'nomor_telepon' => $teleponBersih,
                        ]);
                }
            });

        Schema::table('pasien', function (Blueprint $table): void {
            $table->unique('nomor_identitas', 'pasien_nomor_identitas_unique');
            $table->index('nomor_telepon', 'pasien_nomor_telepon_index');
        });
    }

    public function down(): void
    {
        Schema::table('pasien', function (Blueprint $table): void {
            $table->dropUnique('pasien_nomor_identitas_unique');
            $table->dropIndex('pasien_nomor_telepon_index');
        });
    }
};
