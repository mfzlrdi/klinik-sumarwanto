<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('obat', function (Blueprint $table): void {
            $table->unsignedInteger('stok')->default(0)->after('satuan_obat');
            $table->unsignedInteger('stok_minimum')->default(10)->after('stok');
        });

        // Isi awal stok katalog agar pemantauan stok punya data bermakna.
        DB::table('obat')->update([
            'stok' => DB::raw('8 + ((id_obat % 6) * 4)'),
            'stok_minimum' => 10,
        ]);
    }

    public function down(): void
    {
        Schema::table('obat', function (Blueprint $table): void {
            $table->dropColumn(['stok', 'stok_minimum']);
        });
    }
};
