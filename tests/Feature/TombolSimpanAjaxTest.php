<?php

namespace Tests\Feature;

use App\Models\Dokter;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class TombolSimpanAjaxTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    public function test_seluruh_form_create_dan_edit_merender_komponen_tombol_simpan_terpadu(): void
    {
        $admin = $this->buatPengguna(['administrator', 'dokter', 'resepsionis']);
        $pasien = Pasien::factory()->create();
        $obat = Obat::factory()->create();
        $dokterPengguna = $this->buatPengguna(['dokter']);
        $dokter = Dokter::query()->create(['id_pengguna' => $dokterPengguna->id_pengguna, 'status_aktif' => true]);

        $rute = [
            route('pasien.create') => ['Simpan Pasien', 'Data Tersimpan'],
            route('pasien.edit', $pasien) => ['Simpan Perubahan', 'Perubahan Disimpan'],
            route('kunjungan.create') => ['Daftarkan &amp; Cetak Antrean', 'Data Tersimpan'],
            route('obat.create') => ['Simpan Obat', 'Data Tersimpan'],
            route('obat.edit', $obat) => ['Simpan Obat', 'Perubahan Disimpan'],
            route('pengguna.create') => ['Buat Akun', 'Data Tersimpan'],
            route('pengguna.edit', $dokterPengguna) => ['Simpan Perubahan', 'Perubahan Disimpan'],
            route('dokter.create') => ['Simpan Dokter', 'Data Tersimpan'],
            route('dokter.edit', $dokter) => ['Simpan Dokter', 'Perubahan Disimpan'],
            route('pengaturan.index') => ['Simpan Pengaturan', 'Perubahan Disimpan'],
        ];

        foreach ($rute as $url => [$label, $teksSukses]) {
            $respons = $this->actingAs($admin)->get($url)->assertOk();
            $respons->assertSee('data-tombol-simpan', false)
                ->assertSee('data-ajax-submit="true"', false)
                ->assertSee('data-loading-text="Menyimpan..."', false)
                ->assertSee('data-success-text="'.$teksSukses.'"', false)
                ->assertSee($label, false);
        }
    }

    public function test_pasien_store_dan_update_mendukung_json_ajax_dan_fallback_html(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);

        // 1. JSON AJAX Store -> 201 + kontrak berhasil/pesan/redirect_url
        $responsBuat = $this->actingAs($resepsionis)->postJson(route('pasien.store'), [
            'nama_lengkap' => 'Siti Rahmawati',
            'nomor_identitas' => '3374011205980101',
            'jenis_kelamin' => 'perempuan',
            'nomor_telepon' => '081234500101',
        ]);

        $pasienBaru = Pasien::query()->where('nomor_identitas', '3374011205980101')->firstOrFail();

        $responsBuat->assertCreated()
            ->assertJson([
                'berhasil' => true,
                'jenis' => 'sukses',
                'judul' => 'Pasien ditambahkan',
                'pesan' => 'Data pasien berhasil disimpan.',
                'redirect_url' => route('pasien.show', $pasienBaru),
            ]);

        // 2. JSON AJAX Update -> 200 + kontrak berhasil/pesan/redirect_url
        $responsUbah = $this->actingAs($resepsionis)->putJson(route('pasien.update', $pasienBaru), [
            'nama_lengkap' => 'Siti Rahmawati Putri',
            'nomor_identitas' => '3374011205980101',
            'jenis_kelamin' => 'perempuan',
            'nomor_telepon' => '081234500101',
        ]);

        $responsUbah->assertOk()
            ->assertJson([
                'berhasil' => true,
                'jenis' => 'sukses',
                'judul' => 'Data diperbarui',
                'pesan' => 'Perubahan data pasien berhasil disimpan.',
                'redirect_url' => route('pasien.show', $pasienBaru),
            ]);

        $this->assertSame('Siti Rahmawati Putri', $pasienBaru->fresh()->nama_lengkap);

        // 3. Fallback Non-AJAX HTML tetap mengembalikan 302 redirect + flash toast
        $this->actingAs($resepsionis)->post(route('pasien.store'), [
            'nama_lengkap' => 'Budi Santoso',
            'nomor_identitas' => '3374011205980102',
        ])
            ->assertRedirect()
            ->assertSessionHas('toast.jenis', 'sukses');
    }

    public function test_pasien_validasi_gagal_dan_nik_duplikat_mengembalikan_422_json(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        Pasien::factory()->create(['nomor_identitas' => '3374011205980222']);

        // Field wajib kosong
        $this->actingAs($resepsionis)->postJson(route('pasien.store'), [
            'nama_lengkap' => '',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nama_lengkap']);

        // NIK duplikat
        $this->actingAs($resepsionis)->postJson(route('pasien.store'), [
            'nama_lengkap' => 'Pasien Baru',
            'nomor_identitas' => '3374011205980222',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nomor_identitas']);
    }

    public function test_kunjungan_obat_pengguna_dokter_dan_pengaturan_mendukung_json_ajax(): void
    {
        $admin = $this->buatPengguna(['administrator', 'resepsionis']);
        $pasien = Pasien::factory()->create();

        // Kunjungan store
        $this->actingAs($admin)->postJson(route('kunjungan.store'), [
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today()->format('Y-m-d'),
            'keluhan_awal' => 'Demam ringan',
        ])
            ->assertCreated()
            ->assertJsonPath('berhasil', true)
            ->assertJsonStructure(['berhasil', 'pesan', 'redirect_url', 'sidebar_badges']);

        // Obat store & update
        $this->actingAs($admin)->postJson(route('obat.store'), [
            'nama_obat' => 'Paracetamol Uji',
            'kekuatan_obat' => '500 mg',
            'bentuk_sediaan' => 'Tablet',
            'satuan_obat' => 'tablet',
            'stok' => 5,
            'stok_minimum' => 10,
            'status_aktif' => 1,
        ])
            ->assertCreated()
            ->assertJsonPath('berhasil', true)
            ->assertJsonPath('redirect_url', route('obat.index'))
            ->assertJsonStructure(['sidebar_badges']);

        $obat = Obat::query()->where('nama_obat', 'Paracetamol Uji')->firstOrFail();

        $this->actingAs($admin)->putJson(route('obat.update', $obat), [
            'nama_obat' => 'Paracetamol Uji',
            'kekuatan_obat' => '500 mg',
            'bentuk_sediaan' => 'Tablet',
            'satuan_obat' => 'tablet',
            'stok' => 25,
            'stok_minimum' => 10,
            'status_aktif' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('berhasil', true)
            ->assertJsonPath('redirect_url', route('obat.index'));

        // Pengguna store & update
        $peranDokter = Peran::query()->firstOrCreate(['nama_peran' => 'dokter'], ['keterangan_peran' => 'Dokter']);

        $this->actingAs($admin)->postJson(route('pengguna.store'), [
            'nama_lengkap' => 'dr. Uji Coba',
            'alamat_email' => 'dokter.uji@praktik.test',
            'kata_sandi' => 'Klinik2026',
            'kata_sandi_confirmation' => 'Klinik2026',
            'status_aktif' => 1,
            'peran' => [$peranDokter->id_peran],
        ])
            ->assertCreated()
            ->assertJsonPath('berhasil', true)
            ->assertJsonPath('redirect_url', route('pengguna.index'));

        $akunBaru = Pengguna::query()->where('alamat_email', 'dokter.uji@praktik.test')->firstOrFail();

        $this->actingAs($admin)->putJson(route('pengguna.update', $akunBaru), [
            'nama_lengkap' => 'dr. Uji Coba Sp.PD',
            'alamat_email' => 'dokter.uji@praktik.test',
            'status_aktif' => 1,
            'peran' => [$peranDokter->id_peran],
        ])
            ->assertOk()
            ->assertJsonPath('berhasil', true)
            ->assertJsonPath('redirect_url', route('pengguna.index'));

        // Dokter store & update
        $this->actingAs($admin)->postJson(route('dokter.store'), [
            'id_pengguna' => $akunBaru->id_pengguna,
            'nomor_sip' => '503/099/SIP-D/2026',
            'status_aktif' => 1,
        ])
            ->assertCreated()
            ->assertJsonPath('berhasil', true)
            ->assertJsonPath('redirect_url', route('dokter.index'));

        $dokter = Dokter::query()->where('id_pengguna', $akunBaru->id_pengguna)->firstOrFail();

        $this->actingAs($admin)->putJson(route('dokter.update', $dokter), [
            'id_pengguna' => $akunBaru->id_pengguna,
            'nomor_sip' => '503/100/SIP-D/2026',
            'status_aktif' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('berhasil', true)
            ->assertJsonPath('redirect_url', route('dokter.index'));

        // Pengaturan update
        $this->actingAs($admin)->putJson(route('pengaturan.update'), [
            'nama_praktik' => 'Praktik Dokter dr. Sumarwanto',
            'alamat_praktik' => 'Jl. Kesehatan No. 10',
            'nomor_telepon' => '08123456789',
            'jam_operasional' => '08.00 - 20.00',
            'logo_ikon' => 'activity',
            'logo_nama' => 'Praktik Dokter',
            'logo_subjudul' => 'dr. Sumarwanto',
        ])
            ->assertOk()
            ->assertJsonPath('berhasil', true)
            ->assertJsonPath('reload_penuh', true)
            ->assertJsonPath('redirect_url', route('pengaturan.index'));
    }
}
