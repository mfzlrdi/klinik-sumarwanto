<?php

namespace Tests\Feature;

use App\Models\Obat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_hanya_mengisi_akun_peran_dan_katalog_obat(): void
    {
        $this->seed();

        $this->assertDatabaseCount('peran', 3);
        $this->assertDatabaseCount('pengguna', 3);
        $this->assertDatabaseCount('dokter', 1);
        $this->assertGreaterThanOrEqual(50, Obat::query()->count());
        $this->assertDatabaseCount('pengaturan_sistem', 0);
        $this->assertDatabaseCount('pasien', 0);
        $this->assertDatabaseCount('kunjungan', 0);
        $this->assertDatabaseCount('rekam_medis', 0);
        $this->assertDatabaseCount('resep', 0);
        $this->assertDatabaseCount('pemenuhan_resep', 0);
        $this->assertDatabaseCount('catatan_aktivitas', 0);
        $this->assertDatabaseCount('notifikasi', 0);

        $this->assertDatabaseHas('pengguna', ['alamat_email' => 'dokter@praktik.test']);
        $this->assertDatabaseHas('pengguna', ['alamat_email' => 'resepsionis@praktik.test']);
        $this->assertDatabaseHas('pengguna', ['alamat_email' => 'admin@praktik.test']);
        $this->assertDatabaseHas('obat', ['nama_obat' => 'Ambroxol', 'kekuatan_obat' => '15 mg/5 ml']);
        $this->assertDatabaseHas('obat', ['nama_obat' => 'Antasida DOEN']);
    }
}
