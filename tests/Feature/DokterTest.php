<?php

namespace Tests\Feature;

use App\Models\Dokter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class DokterTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    public function test_administrator_dapat_menambah_dokter_nonaktif(): void
    {
        $admin = $this->buatPengguna(['administrator']);
        $akun = $this->buatPengguna(['dokter'], ['nama_lengkap' => 'dr. Uji Coba']);

        $this->actingAs($admin)->get(route('dokter.create'))
            ->assertOk()
            ->assertSee('Pengguna (akun dokter)')
            ->assertSee('Tersedia untuk menerima pasien')
            ->assertSee('Dokter nonaktif tetap tersimpan')
            ->assertSee('Simpan Dokter');

        $this->actingAs($admin)->post('/dokter', [
            'id_pengguna' => $akun->id_pengguna,
            'nomor_sip' => 'SIP-001',
            'nomor_telepon_profesional' => '081200000000',
            'status_aktif' => '0',
        ])->assertRedirect(route('dokter.index'));

        $dokter = Dokter::query()->where('id_pengguna', $akun->id_pengguna)->firstOrFail();

        $this->assertSame('SIP-001', $dokter->nomor_sip);
        $this->assertFalse($dokter->status_aktif);
    }

    public function test_form_edit_dokter_menampilkan_toggle_aktif(): void
    {
        $admin = $this->buatPengguna(['administrator']);
        $akun = $this->buatPengguna(['dokter'], ['nama_lengkap' => 'dr. Uji Coba']);
        $dokter = Dokter::query()->create([
            'id_pengguna' => $akun->id_pengguna,
            'nomor_sip' => 'SIP-001',
            'status_aktif' => true,
        ]);

        $this->actingAs($admin)->get("/dokter/{$dokter->id_dokter}/edit")
            ->assertOk()
            ->assertSee('dr. Uji Coba')
            ->assertSee('Tersedia untuk menerima pasien')
            ->assertSee('Simpan Dokter')
            ->assertSee('value="1"', false);
    }

    public function test_akun_dokter_yang_sudah_terhubung_tidak_muncul_di_pilihan(): void
    {
        $admin = $this->buatPengguna(['administrator']);
        $akun = $this->buatPengguna(['dokter'], ['alamat_email' => 'dokter-terhubung@contoh.test']);
        Dokter::query()->create([
            'id_pengguna' => $akun->id_pengguna,
            'status_aktif' => true,
        ]);

        $this->actingAs($admin)->get(route('dokter.create'))
            ->assertOk()
            ->assertDontSee('dokter-terhubung@contoh.test');
    }
}
