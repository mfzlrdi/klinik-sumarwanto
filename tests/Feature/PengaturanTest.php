<?php

namespace Tests\Feature;

use App\Models\PengaturanSistem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class PengaturanTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    public function test_administrator_dapat_mengubah_identitas_dan_logo_praktik(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        $this->actingAs($admin)->put('/pengaturan', [
            'nama_praktik' => 'Klinik Sehat Bersama',
            'alamat_praktik' => 'Jl. Mawar No. 5',
            'nomor_telepon' => '081200000000',
            'jam_operasional' => 'Senin-Jumat, 09.00-17.00',
            'logo_ikon' => 'stethoscope',
            'logo_nama' => 'Klinik Sehat',
            'logo_subjudul' => 'dr. Sumarwanto',
        ])->assertRedirect();

        $this->assertDatabaseHas('pengaturan_sistem', [
            'nama_pengaturan' => 'nama_praktik',
            'nilai_pengaturan' => 'Klinik Sehat Bersama',
        ]);
        $this->assertDatabaseHas('pengaturan_sistem', [
            'nama_pengaturan' => 'logo_ikon',
            'nilai_pengaturan' => 'stethoscope',
        ]);
        $this->assertDatabaseHas('pengaturan_sistem', [
            'nama_pengaturan' => 'logo_nama',
            'nilai_pengaturan' => 'Klinik Sehat',
        ]);
        $this->assertDatabaseHas('pengaturan_sistem', [
            'nama_pengaturan' => 'jam_operasional',
            'nilai_pengaturan' => 'Senin-Jumat, 09.00-17.00',
        ]);

        $this->actingAs($admin)->get('/pengaturan')->assertOk()
            ->assertSee('Identitas & Kop Dokumen', false)
            ->assertSee('Tampilan & Logo Aplikasi', false)
            ->assertSee('Live Preview')
            ->assertSee('Kop Dokumen Cetak')
            ->assertSee('Header Monitor Antrean')
            ->assertSee('Panduan pengaturan')
            ->assertDontSee('landing page', false)
            ->assertDontSee('Landing page', false)
            ->assertDontSee('name="tagline"', false)
            ->assertDontSee('name="deskripsi_singkat"', false)
            ->assertDontSee('name="email"', false);

        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Klinik Sehat');

        $this->actingAs($admin)->get('/laporan/cetak')
            ->assertOk()
            ->assertSee('Klinik Sehat Bersama')
            ->assertSee('Jl. Mawar No. 5')
            ->assertSee('081200000000')
            ->assertSee('Senin-Jumat, 09.00-17.00');
    }

    public function test_logo_pengaturan_tampil_di_login_dan_monitor_antrean(): void
    {
        foreach ([
            'logo_ikon' => 'heart-pulse',
            'logo_nama' => 'Klinik Sehat',
            'logo_subjudul' => 'dr. Uji',
        ] as $nama => $nilai) {
            PengaturanSistem::updateOrCreate(
                ['nama_pengaturan' => $nama],
                ['nilai_pengaturan' => $nilai],
            );
        }

        $this->get('/masuk')
            ->assertOk()
            ->assertSee('Klinik Sehat')
            ->assertSee('dr. Uji')
            ->assertSee('logo-anim-beat', false);

        $this->get('/monitor-antrean')
            ->assertOk()
            ->assertSee('Klinik Sehat')
            ->assertSee('dr. Uji')
            ->assertSee('logo-anim-beat', false);

        $this->get('/')
            ->assertOk()
            ->assertSee('Klinik Sehat')
            ->assertSee('logo-anim-beat', false);
    }

    public function test_ikon_logo_tidak_valid_ditolak(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        $this->actingAs($admin)->put('/pengaturan', [
            'nama_praktik' => 'Praktik',
            'logo_ikon' => 'bukan-ikon',
            'logo_nama' => 'Praktik',
        ])->assertSessionHasErrors('logo_ikon');
    }

    public function test_non_administrator_tidak_dapat_mengakses_pengaturan(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);

        $this->actingAs($resepsionis)->get('/pengaturan')->assertForbidden();
    }
}
