<?php

namespace App\Console\Commands;

use App\Services\KunjunganAutoCancelService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class BatalkanKunjunganLewatHariCommand extends Command
{
    protected $signature = 'kunjungan:auto-cancel {--tanggal= : Tanggal acuan batas pembatalan (YYYY-MM-DD), bawaan hari ini}';

    protected $description = 'Membatalkan otomatis antrean kunjungan berstatus menunggu/dipanggil yang melewati tanggal kunjungan.';

    public function handle(KunjunganAutoCancelService $service): int
    {
        $opsiTanggal = $this->option('tanggal');
        $tanggalAcuan = is_string($opsiTanggal) && $opsiTanggal !== ''
            ? Carbon::parse($opsiTanggal)
            : null;

        $jumlah = $service->jalankan($tanggalAcuan);

        $this->info("Auto-cancel selesai: {$jumlah} kunjungan lewat hari dibatalkan.");

        return self::SUCCESS;
    }
}
