<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\Obat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class StokNotifikasiTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    public function test_resepsionis_dapat_mengirim_notifikasi_stok_ke_administrator(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $admin = $this->buatPengguna(['administrator']);
        Obat::factory()->create(['nama_obat' => 'Amoxicillin', 'stok' => 3, 'stok_minimum' => 10]);

        $this->actingAs($resepsionis)->post('/stok/notifikasi')->assertRedirect();

        $this->assertDatabaseHas('notifikasi', [
            'id_pengguna_penerima' => $admin->id_pengguna,
            'jenis_notifikasi' => 'stok_obat_menipis',
        ]);

        $notifikasi = Notifikasi::query()->where('jenis_notifikasi', 'stok_obat_menipis')->firstOrFail();
        $this->assertStringContainsString('1 jenis obat menipis', $notifikasi->pesan_notifikasi);
        $this->assertSame('/obat', parse_url((string) $notifikasi->tautan(), PHP_URL_PATH));
    }

    public function test_notifikasi_stok_tidak_digandakan_dalam_lima_belas_menit(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $this->buatPengguna(['administrator']);
        Obat::factory()->create(['stok' => 3, 'stok_minimum' => 10]);

        $this->actingAs($resepsionis)->post('/stok/notifikasi')->assertRedirect();
        $this->actingAs($resepsionis)->post('/stok/notifikasi')->assertRedirect();

        $this->assertDatabaseCount('notifikasi', 1);
    }

    public function test_dokter_tidak_dapat_mengirim_notifikasi_stok(): void
    {
        $dokter = $this->buatPengguna(['dokter']);
        Obat::factory()->create(['stok' => 3, 'stok_minimum' => 10]);

        $this->actingAs($dokter)->post('/stok/notifikasi')->assertForbidden();
    }

    public function test_kartu_stok_menampilkan_progress_dan_tombol_beri_tahu_untuk_resepsionis(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        Obat::factory()->create([
            'nama_obat' => 'Amoxicillin',
            'kekuatan_obat' => null,
            'bentuk_sediaan' => null,
            'satuan_obat' => 'kapsul',
            'stok' => 8,
            'stok_minimum' => 10,
        ]);

        $this->actingAs($resepsionis)->get('/dashboard')
            ->assertOk()
            ->assertSee('Beri tahu administrator')
            ->assertSee('Stok:')
            ->assertSee('8 kapsul')
            ->assertSee('(80%)')
            ->assertSee('stok-bar-tumbuh', false);

        $admin = $this->buatPengguna(['administrator']);

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Kelola stok obat')
            ->assertDontSee('Beri tahu administrator');
    }
}
