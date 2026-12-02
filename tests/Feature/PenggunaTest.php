<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class PenggunaTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    private function peranId(string $nama): int
    {
        return (int) Peran::query()->firstOrCreate(
            ['nama_peran' => $nama],
            ['keterangan_peran' => 'Peran untuk pengujian'],
        )->getKey();
    }

    public function test_administrator_dapat_membuat_pengguna_dengan_konfirmasi_sandi(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        $this->actingAs($admin)->post('/pengguna', [
            'nama_lengkap' => 'Petugas Baru',
            'alamat_email' => 'petugas.baru@praktik.test',
            'kata_sandi' => 'SandiBaru123',
            'kata_sandi_confirmation' => 'SandiBaru123',
            'status_aktif' => '1',
            'peran' => [$this->peranId('resepsionis')],
        ])->assertRedirect(route('pengguna.index'));

        $this->assertDatabaseHas('pengguna', [
            'alamat_email' => 'petugas.baru@praktik.test',
            'status_aktif' => 1,
        ]);

        $baru = Pengguna::query()->where('alamat_email', 'petugas.baru@praktik.test')->firstOrFail();
        $this->assertTrue($baru->memilikiPeran('resepsionis'));
    }

    public function test_konfirmasi_sandi_tidak_cocok_ditolak(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        $this->actingAs($admin)->post('/pengguna', [
            'nama_lengkap' => 'Petugas Gagal',
            'alamat_email' => 'petugas.gagal@praktik.test',
            'kata_sandi' => 'SandiBaru123',
            'kata_sandi_confirmation' => 'Berbeda12345',
            'status_aktif' => '1',
            'peran' => [$this->peranId('resepsionis')],
        ])->assertSessionHasErrors('kata_sandi');

        $this->assertDatabaseMissing('pengguna', ['alamat_email' => 'petugas.gagal@praktik.test']);
    }

    public function test_kata_sandi_lemah_ditolak(): void
    {
        $admin = $this->buatPengguna(['administrator']);
        $peran = [$this->peranId('resepsionis')];

        $this->actingAs($admin)->post('/pengguna', [
            'nama_lengkap' => 'Petugas Huruf',
            'alamat_email' => 'lemah.huruf@praktik.test',
            'kata_sandi' => 'hanyahuruf',
            'kata_sandi_confirmation' => 'hanyahuruf',
            'status_aktif' => '1',
            'peran' => $peran,
        ])->assertSessionHasErrors('kata_sandi');

        $this->actingAs($admin)->post('/pengguna', [
            'nama_lengkap' => 'Petugas Angka',
            'alamat_email' => 'lemah.angka@praktik.test',
            'kata_sandi' => '12345678',
            'kata_sandi_confirmation' => '12345678',
            'status_aktif' => '1',
            'peran' => $peran,
        ])->assertSessionHasErrors('kata_sandi');

        $this->assertDatabaseMissing('pengguna', ['alamat_email' => 'lemah.huruf@praktik.test']);
        $this->assertDatabaseMissing('pengguna', ['alamat_email' => 'lemah.angka@praktik.test']);
    }

    public function test_edit_tanpa_kata_sandi_tidak_mengubah_sandi(): void
    {
        $admin = $this->buatPengguna(['administrator']);
        $target = $this->buatPengguna(['resepsionis']);
        $sandiAwal = $target->kata_sandi;

        $this->actingAs($admin)->put('/pengguna/'.$target->id_pengguna, [
            'nama_lengkap' => 'Nama Baru',
            'alamat_email' => $target->alamat_email,
            'kata_sandi' => '',
            'kata_sandi_confirmation' => '',
            'status_aktif' => '1',
            'peran' => [$this->peranId('resepsionis')],
        ])->assertRedirect(route('pengguna.index'));

        $target->refresh();

        $this->assertSame('Nama Baru', $target->nama_lengkap);
        $this->assertSame($sandiAwal, $target->kata_sandi);
    }

    public function test_form_pengguna_menampilkan_indikator_kekuatan_kata_sandi(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        $this->actingAs($admin)->get('/pengguna/create')
            ->assertOk()
            ->assertSee('data-sandi-form', false)
            ->assertSee('data-sandi-bar', false);

        $target = $this->buatPengguna(['resepsionis']);

        $this->actingAs($admin)->get('/pengguna/'.$target->id_pengguna.'/edit')
            ->assertOk()
            ->assertSee('data-sandi-bar', false);
    }

    public function test_daftar_pengguna_menampilkan_inisial_saat_tanpa_foto(): void
    {
        $admin = $this->buatPengguna(['administrator']);
        $this->buatPengguna(['resepsionis'], ['nama_lengkap' => 'Tanpa Foto', 'foto_profil' => null]);

        $this->actingAs($admin)->get('/pengguna')
            ->assertOk()
            ->assertSee('Tanpa Foto')
            ->assertSee('TF');

        $this->blade('<x-avatar nama="Tanpa Foto" />')->assertSee('TF');
    }

    public function test_toggle_akun_nonaktif_tersimpan_benar(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        $this->actingAs($admin)->post('/pengguna', [
            'nama_lengkap' => 'Petugas Nonaktif',
            'alamat_email' => 'petugas.nonaktif@praktik.test',
            'kata_sandi' => 'SandiBaru123',
            'kata_sandi_confirmation' => 'SandiBaru123',
            'status_aktif' => '0',
            'peran' => [$this->peranId('resepsionis')],
        ])->assertRedirect(route('pengguna.index'));

        $this->assertDatabaseHas('pengguna', [
            'alamat_email' => 'petugas.nonaktif@praktik.test',
            'status_aktif' => 0,
        ]);
    }

    public function test_resepsionis_tidak_dapat_mengakses_halaman_tambah_pengguna(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);

        $this->actingAs($resepsionis)->get('/pengguna/create')->assertForbidden();
    }
}
