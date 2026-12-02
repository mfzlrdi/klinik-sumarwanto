<?php

namespace Tests\Feature;

use App\Models\Dokter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class ProfilTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    public function test_halaman_profil_menampilkan_tab_akun_keamanan_dan_profesi(): void
    {
        $pengguna = $this->buatPengguna(['dokter']);
        Dokter::query()->create(['id_pengguna' => $pengguna->id_pengguna, 'status_aktif' => true]);

        $this->actingAs($pengguna)->get('/profil')
            ->assertOk()
            ->assertSee('Profil Saya')
            ->assertSee('Data Akun')
            ->assertSee('Keamanan')
            ->assertSee('Data Profesi')
            ->assertSee('name="bagian" value="akun"', false);

        $this->actingAs($pengguna)->get('/profil?tab=keamanan')
            ->assertOk()
            ->assertSee('Kata sandi saat ini')
            ->assertSee('name="bagian" value="keamanan"', false);

        $this->actingAs($pengguna)->get('/profil?tab=profesi')
            ->assertOk()
            ->assertSee('Nomor SIP')
            ->assertSee('name="bagian" value="profesi"', false);
    }

    public function test_tab_profesi_tidak_tersedia_untuk_non_dokter(): void
    {
        $pengguna = $this->buatPengguna(['resepsionis']);

        $this->actingAs($pengguna)->get('/profil?tab=profesi')
            ->assertOk()
            ->assertSee('Data Akun')
            ->assertDontSee('Data Profesi');
    }

    public function test_dropdown_edit_profil_mengarah_ke_halaman_profil(): void
    {
        $pengguna = $this->buatPengguna(['administrator']);

        $this->actingAs($pengguna)->get('/dashboard')
            ->assertOk()
            ->assertSee('Edit Profil')
            ->assertSee(route('profil.index'), false)
            ->assertDontSee('data-profil-modal', false);
    }

    public function test_pengguna_dapat_memperbarui_nama_dan_email(): void
    {
        $pengguna = $this->buatPengguna(['resepsionis']);

        $this->actingAs($pengguna)->put('/profil', [
            'bagian' => 'akun',
            'nama_lengkap' => 'Siti Aminah Baru',
            'alamat_email' => 'siti.baru@praktik.test',
        ])->assertRedirect(route('profil.index', ['tab' => 'akun']));

        $pengguna->refresh();
        $this->assertSame('Siti Aminah Baru', $pengguna->nama_lengkap);
        $this->assertSame('siti.baru@praktik.test', $pengguna->alamat_email);
    }

    public function test_email_tidak_boleh_sama_dengan_akun_lain(): void
    {
        $lain = $this->buatPengguna(['resepsionis'], ['alamat_email' => 'dipakai@praktik.test']);
        $pengguna = $this->buatPengguna(['resepsionis']);

        $this->actingAs($pengguna)->put('/profil', [
            'bagian' => 'akun',
            'nama_lengkap' => $pengguna->nama_lengkap,
            'alamat_email' => $lain->alamat_email,
        ])->assertSessionHasErrorsIn('profil', ['alamat_email']);
    }

    public function test_mengubah_kata_sandi_memerlukan_kata_sandi_saat_ini_yang_benar(): void
    {
        $pengguna = $this->buatPengguna(['resepsionis']);

        $this->actingAs($pengguna)->put('/profil', [
            'bagian' => 'keamanan',
            'kata_sandi_sekarang' => 'salah-total',
            'kata_sandi' => 'SandiBaru123',
            'kata_sandi_confirmation' => 'SandiBaru123',
        ])
            ->assertRedirect(route('profil.index', ['tab' => 'keamanan']))
            ->assertSessionHasErrorsIn('profil', ['kata_sandi_sekarang']);

        $this->assertTrue(Hash::check('SandiDemo123!', $pengguna->fresh()->kata_sandi));
    }

    public function test_kata_sandi_berhasil_diubah_dengan_kata_sandi_saat_ini_yang_benar(): void
    {
        $pengguna = $this->buatPengguna(['resepsionis']);

        $this->actingAs($pengguna)->put('/profil', [
            'bagian' => 'keamanan',
            'kata_sandi_sekarang' => 'SandiDemo123!',
            'kata_sandi' => 'SandiBaru123',
            'kata_sandi_confirmation' => 'SandiBaru123',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('SandiBaru123', $pengguna->fresh()->kata_sandi));
    }

    public function test_resepsionis_tidak_boleh_mengubah_data_profesi_dokter(): void
    {
        $pengguna = $this->buatPengguna(['resepsionis']);

        $this->actingAs($pengguna)->put('/profil', [
            'bagian' => 'profesi',
            'nomor_sip' => 'SIP-PALSU',
        ])->assertSessionHasErrorsIn('profil', ['nomor_sip']);
    }

    public function test_dokter_dapat_memperbarui_data_profesi(): void
    {
        $pengguna = $this->buatPengguna(['dokter']);
        Dokter::query()->create(['id_pengguna' => $pengguna->id_pengguna, 'status_aktif' => true]);

        $this->actingAs($pengguna)->put('/profil', [
            'bagian' => 'profesi',
            'nomor_sip' => 'SIP-999/2026',
            'nomor_telepon_profesional' => '081299998888',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('dokter', [
            'id_pengguna' => $pengguna->id_pengguna,
            'nomor_sip' => 'SIP-999/2026',
            'nomor_telepon_profesional' => '081299998888',
        ]);
    }

    public function test_validasi_email_realtime_mendeteksi_email_terpakai(): void
    {
        $lain = $this->buatPengguna(['resepsionis'], ['alamat_email' => 'terpakai@praktik.test']);
        $pengguna = $this->buatPengguna(['resepsionis']);

        $this->actingAs($pengguna)
            ->postJson('/profil/validasi', ['alamat_email' => $lain->alamat_email])
            ->assertOk()
            ->assertJsonPath('tersedia', false);

        $this->actingAs($pengguna)
            ->postJson('/profil/validasi', ['alamat_email' => 'bebas@praktik.test'])
            ->assertOk()
            ->assertJsonPath('tersedia', true);
    }

    public function test_pengguna_tidak_login_tidak_dapat_memperbarui_profil(): void
    {
        $this->put('/profil', [
            'bagian' => 'akun',
            'nama_lengkap' => 'Penyusup',
            'alamat_email' => 'penyusup@praktik.test',
        ])->assertRedirect('/masuk');

        $this->assertDatabaseMissing('pengguna', ['alamat_email' => 'penyusup@praktik.test']);
    }

    public function test_halaman_profil_memerlukan_login(): void
    {
        $this->get('/profil')->assertRedirect('/masuk');
    }

    public function test_halaman_profil_menampilkan_opsi_foto_profil(): void
    {
        $pengguna = $this->buatPengguna(['resepsionis']);

        $this->actingAs($pengguna)->get('/profil')
            ->assertOk()
            ->assertSee('Foto profil')
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="foto_profil"', false)
            ->assertSee('name="hapus_foto"', false);
    }

    public function test_pengguna_dapat_mengunggah_foto_profil(): void
    {
        Storage::fake('public');
        $pengguna = $this->buatPengguna(['resepsionis']);

        $this->actingAs($pengguna)->put('/profil', [
            'bagian' => 'akun',
            'nama_lengkap' => $pengguna->nama_lengkap,
            'alamat_email' => $pengguna->alamat_email,
            'foto_profil' => UploadedFile::fake()->image('avatar.jpg', 400, 400)->size(600),
        ])->assertRedirect(route('profil.index', ['tab' => 'akun']))
            ->assertSessionHasNoErrors();

        $pengguna->refresh();
        $this->assertNotNull($pengguna->foto_profil);
        Storage::disk('public')->assertExists($pengguna->foto_profil);

        $url = Storage::disk('public')->url($pengguna->foto_profil);
        $this->actingAs($pengguna)->get('/dashboard')->assertSee($url, false);
    }

    public function test_pengguna_dapat_menghapus_foto_profil(): void
    {
        Storage::fake('public');
        $pengguna = $this->buatPengguna(['resepsionis']);
        Storage::disk('public')->put('foto-profil/lama.jpg', 'gambar');
        $pengguna->forceFill(['foto_profil' => 'foto-profil/lama.jpg'])->save();

        $this->actingAs($pengguna)->put('/profil', [
            'bagian' => 'akun',
            'nama_lengkap' => $pengguna->nama_lengkap,
            'alamat_email' => $pengguna->alamat_email,
            'hapus_foto' => '1',
        ])->assertRedirect(route('profil.index', ['tab' => 'akun']))
            ->assertSessionHasNoErrors();

        $pengguna->refresh();
        $this->assertNull($pengguna->foto_profil);
        Storage::disk('public')->assertMissing('foto-profil/lama.jpg');
    }

    public function test_foto_profil_harus_berupa_gambar(): void
    {
        Storage::fake('public');
        $pengguna = $this->buatPengguna(['resepsionis']);

        $this->actingAs($pengguna)->put('/profil', [
            'bagian' => 'akun',
            'nama_lengkap' => $pengguna->nama_lengkap,
            'alamat_email' => $pengguna->alamat_email,
            'foto_profil' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrorsIn('profil', ['foto_profil']);

        $this->assertNull($pengguna->fresh()->foto_profil);
    }

    public function test_avatar_default_menampilkan_inisial_nama(): void
    {
        $pengguna = $this->buatPengguna(['resepsionis'], ['nama_lengkap' => 'Siti Aminah']);

        $this->actingAs($pengguna)->get('/dashboard')
            ->assertOk()
            ->assertSee('SA');
    }

    public function test_halaman_profil_menampilkan_inisial_rapi_saat_foto_profil_kosong(): void
    {
        $pengguna = $this->buatPengguna(['resepsionis'], [
            'nama_lengkap' => 'Siti Aminah',
            'foto_profil' => null,
        ]);

        $respons = $this->actingAs($pengguna)->get('/profil')->assertOk();
        $html = $respons->getContent();

        $this->assertIsString($html);
        $this->assertMatchesRegularExpression(
            '/<img\b(?=[^>]*\bdata-foto-preview\b)(?=[^>]*\bclass="[^"]*\bhidden\b[^"]*")(?![^>]*\bsrc=)[^>]*>/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<span\b(?=[^>]*\bdata-foto-inisial\b)(?=[^>]*\baria-hidden="false")(?![^>]*\bclass="[^"]*\bhidden\b)[^>]*>SA<\/span>/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<button\b(?=[^>]*\bdata-foto-hapus\b)(?=[^>]*\bclass="[^"]*\bhidden\b)[^>]*>/s',
            $html
        );
    }

    public function test_halaman_profil_fallback_ke_inisial_saat_berkas_foto_hilang_di_disk(): void
    {
        Storage::fake('public');
        $pengguna = $this->buatPengguna(['dokter'], [
            'nama_lengkap' => 'dr. Sumarwanto',
            'foto_profil' => 'foto-profil/hilang.png',
        ]);

        $respons = $this->actingAs($pengguna)->get('/profil')->assertOk();
        $html = $respons->getContent();

        $this->assertIsString($html);
        $this->assertMatchesRegularExpression(
            '/<img\b(?=[^>]*\bdata-foto-preview\b)(?=[^>]*\bclass="[^"]*\bhidden\b[^"]*")(?![^>]*\bsrc=)[^>]*>/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<span\b(?=[^>]*\bdata-foto-inisial\b)(?=[^>]*\baria-hidden="false")(?![^>]*\bclass="[^"]*\bhidden\b)[^>]*>DS<\/span>/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<button\b(?=[^>]*\bdata-foto-hapus\b)(?=[^>]*\bclass="[^"]*\bhidden\b)[^>]*>/s',
            $html
        );
    }

    public function test_tombol_keluar_menggunakan_modal_konfirmasi(): void
    {
        $pengguna = $this->buatPengguna(['administrator']);

        $this->actingAs($pengguna)->get('/dashboard')
            ->assertOk()
            ->assertSee('data-confirm-title="Keluar dari aplikasi?"', false)
            ->assertSee('data-confirm-label="Ya, keluar"', false)
            ->assertSee('data-confirm-ikon="log-out"', false)
            ->assertSee(route('logout'), false);
    }
}
