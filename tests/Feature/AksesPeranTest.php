<?php

namespace Tests\Feature;

use App\Models\Obat;
use App\Models\PemenuhanResep;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class AksesPeranTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    public function test_administrator_dapat_mengakses_dan_mengelola_katalog_obat(): void
    {
        $admin = $this->buatPengguna(['administrator']);
        Obat::factory()->create(['nama_obat' => 'Paracetamol']);

        $this->actingAs($admin)->get('/obat')->assertOk()->assertSee('Paracetamol');
        $this->actingAs($admin)->get('/obat/buat')->assertOk();

        $this->actingAs($admin)->post('/obat', [
            'nama_obat' => 'Amoxicillin',
            'satuan_obat' => 'tablet',
        ])->assertRedirect();

        $this->assertDatabaseHas('obat', ['nama_obat' => 'Amoxicillin']);
    }

    public function test_resepsionis_tidak_dapat_mengakses_katalog_obat(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        Obat::factory()->create(['nama_obat' => 'Paracetamol']);

        $this->actingAs($resepsionis)->get('/obat')->assertForbidden();
        $this->actingAs($resepsionis)->get('/obat/buat')->assertForbidden();
        $this->actingAs($resepsionis)->get('/dashboard')->assertOk()
            ->assertDontSee('Katalog Obat')
            ->assertDontSee('Kelola stok obat');
    }

    public function test_dokter_tidak_dapat_mengakses_katalog_obat(): void
    {
        $dokter = $this->buatPengguna(['dokter']);
        Obat::factory()->create(['nama_obat' => 'Paracetamol']);

        $this->actingAs($dokter)->get('/obat')->assertForbidden();
        $this->actingAs($dokter)->get('/obat/buat')->assertForbidden();
        $this->actingAs($dokter)->get('/dashboard')->assertOk()->assertDontSee('Katalog Obat');
    }

    public function test_resepsionis_tidak_dapat_mengelola_obat(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);

        $this->actingAs($resepsionis)->post('/obat', [
            'nama_obat' => 'Tidak Boleh',
        ])->assertForbidden();
    }

    public function test_dokter_tidak_dapat_mengakses_manajemen_pengguna(): void
    {
        $dokter = $this->buatPengguna(['dokter']);

        $this->actingAs($dokter)->get('/pengguna')->assertForbidden();
    }

    public function test_dokter_dapat_melihat_tindak_lanjut_obat_tanpa_hak_ubah(): void
    {
        $dokter = $this->buatPengguna(['dokter']);
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $pemenuhan = new PemenuhanResep;

        $this->actingAs($dokter)->get('/pemenuhan')->assertOk();
        $this->assertFalse($dokter->can('proses', $pemenuhan));
        $this->assertFalse($dokter->can('serahkan', $pemenuhan));
        $this->assertTrue($resepsionis->can('proses', $pemenuhan));
        $this->assertTrue($resepsionis->can('serahkan', $pemenuhan));
    }

    public function test_resepsionis_dan_dokter_tidak_dapat_mengakses_laporan(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $dokter = $this->buatPengguna(['dokter']);

        $this->actingAs($resepsionis)->get('/laporan')->assertForbidden();
        $this->actingAs($dokter)->get('/laporan')->assertForbidden();
    }
}
