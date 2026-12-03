<?php

namespace Tests\Feature;

use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\Pasien;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class PasienTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    public function test_detail_pasien_menampilkan_nama_dokter_pemeriksa(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $dokterPengguna = $this->buatPengguna(['dokter'], ['nama_lengkap' => 'dr. Sumarwanto']);
        $dokter = Dokter::query()->create([
            'id_pengguna' => $dokterPengguna->id_pengguna,
            'nomor_sip' => 'SIP-TEST-001',
            'nomor_telepon_profesional' => '081200000001',
            'status_aktif' => true,
        ]);
        $pasien = Pasien::factory()->create();

        Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'id_dokter' => $dokter->id_dokter,
            'tanggal_kunjungan' => today()->toDateString(),
            'nomor_antrean' => 1,
            'status_kunjungan' => 'menunggu',
            'id_pengguna_pendaftar' => $resepsionis->id_pengguna,
        ]);

        $this->actingAs($resepsionis)->get('/pasien/'.$pasien->id_pasien)
            ->assertOk()
            ->assertSee('dr. Sumarwanto');
    }

    public function test_tabel_pasien_dapat_diurutkan_naik_dan_turun(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);

        Pasien::factory()->create(['nama_lengkap' => 'Zaki Pratama']);
        Pasien::factory()->create(['nama_lengkap' => 'Andi Wijaya']);

        $this->actingAs($resepsionis)->get('/pasien?sort=nama_lengkap&direction=asc')
            ->assertOk()
            ->assertSeeInOrder(['Andi Wijaya', 'Zaki Pratama']);

        $this->actingAs($resepsionis)->get('/pasien?sort=nama_lengkap&direction=desc')
            ->assertOk()
            ->assertSeeInOrder(['Zaki Pratama', 'Andi Wijaya']);
    }

    public function test_resepsionis_dapat_menambahkan_pasien_baru(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);

        $this->actingAs($resepsionis)->post('/pasien', [
            'nama_lengkap' => 'Budi Santoso',
            'jenis_kelamin' => 'laki_laki',
            'tanggal_lahir' => '1990-05-10',
            'nomor_telepon' => '081234567890',
        ])->assertRedirect();

        $this->assertDatabaseHas('pasien', ['nama_lengkap' => 'Budi Santoso']);

        $pasien = Pasien::query()->where('nama_lengkap', 'Budi Santoso')->firstOrFail();
        $this->assertMatchesRegularExpression('/^RM-\d{4}\d{5}$/', $pasien->nomor_rekam_medis);
    }

    public function test_input_pasien_tidak_valid_ditolak(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);

        $this->actingAs($resepsionis)->post('/pasien', [
            'nama_lengkap' => '',
        ])->assertSessionHasErrors('nama_lengkap');

        $this->assertDatabaseCount('pasien', 0);
    }

    public function test_dokter_tidak_dapat_menambahkan_pasien(): void
    {
        $dokter = $this->buatPengguna(['dokter']);

        $this->actingAs($dokter)->post('/pasien', [
            'nama_lengkap' => 'Tidak Boleh',
        ])->assertForbidden();
    }

    public function test_pencarian_pasien_mengembalikan_hasil(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        Pasien::factory()->create(['nama_lengkap' => 'Ahmad Fauzi']);

        $this->actingAs($resepsionis)->getJson('/pasien/cari?q=Ahmad')
            ->assertOk()
            ->assertJsonPath('hasil.0.nama', 'Ahmad Fauzi');
    }

    public function test_pencarian_pasien_berdasarkan_rekam_medis_dan_telepon_serta_detail(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $pasien = Pasien::factory()->create([
            'nama_lengkap' => 'Ridwan Hutasoit',
            'nomor_rekam_medis' => 'RM-202634274',
            'nomor_telepon' => '081234567890',
            'jenis_kelamin' => 'laki_laki',
            'tanggal_lahir' => '1970-01-01',
            'alamat' => 'Jl. Merdeka No. 1',
            'nomor_identitas' => '3374000000000001',
        ]);

        $this->actingAs($resepsionis)->getJson('/pasien/cari?q=RM-202634274')
            ->assertOk()
            ->assertJsonPath('hasil.0.id', $pasien->id_pasien)
            ->assertJsonPath('hasil.0.nama', 'Ridwan Hutasoit')
            ->assertJsonPath('hasil.0.jenis_kelamin', 'Laki-laki')
            ->assertJsonPath('hasil.0.nomor_telepon', '081234567890')
            ->assertJsonPath('hasil.0.alamat', 'Jl. Merdeka No. 1')
            ->assertJsonPath('hasil.0.nomor_identitas', '3374000000000001');

        $this->actingAs($resepsionis)->getJson('/pasien/cari?q=081234567890')
            ->assertOk()
            ->assertJsonPath('hasil.0.nama', 'Ridwan Hutasoit');
    }

    public function test_pagination_menampilkan_ringkasan_per_page_dan_jump(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        Pasien::factory()->count(15)->create();

        $this->actingAs($resepsionis)->get('/pasien?per_page=10')
            ->assertOk()
            ->assertSee('Menampilkan')
            ->assertSee('1-10')
            ->assertSee('entri per halaman')
            ->assertSee('Ke halaman')
            ->assertSee('per_page=10', false);

        $this->actingAs($resepsionis)->get('/pasien?per_page=10&page=2')
            ->assertOk()
            ->assertSee('11-15');

        $this->actingAs($resepsionis)->get('/pasien?per_page=25')
            ->assertOk()
            ->assertSee('1-15');

        $this->actingAs($resepsionis)->get('/pasien?per_page=999')
            ->assertOk()
            ->assertSee('1-10');
    }

    public function test_halaman_tambah_dan_edit_pasien_menampilkan_pratinjau_dan_checklist_validasi(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $pasien = Pasien::factory()->create([
            'nama_lengkap' => 'Siti Aminah',
            'nomor_identitas' => '3374123456780001',
        ]);

        $this->actingAs($resepsionis)->get('/pasien/buat')
            ->assertOk()
            ->assertSee('Formulir Biodata Pasien')
            ->assertSee('Pratinjau Pasien')
            ->assertSee('Kelengkapan Validasi')
            ->assertSee('Panduan Pengisian')
            ->assertSee('name="nama_lengkap"', false)
            ->assertSee('name="nomor_identitas"', false);

        $this->actingAs($resepsionis)->get("/pasien/{$pasien->id_pasien}/edit")
            ->assertOk()
            ->assertSee('Formulir Biodata Pasien')
            ->assertSee('Siti Aminah')
            ->assertSee('Pratinjau Pasien')
            ->assertSee('Kelengkapan Validasi');
    }

    public function test_pasien_tanpa_login_diarahkan_ke_login(): void
    {
        $this->get('/pasien')->assertRedirect('/masuk');
    }

    public function test_normalisasi_format_nik_dan_telepon_saat_simpan_dan_perbarui(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);

        $this->actingAs($resepsionis)->post('/pasien', [
            'nama_lengkap' => 'Rina Kartika',
            'nomor_identitas' => '3174 0112-0598-0099',
            'nomor_telepon' => '+62 812-3456-7890',
        ])->assertRedirect();

        $pasien = Pasien::query()->where('nama_lengkap', 'Rina Kartika')->firstOrFail();
        $this->assertSame('3174011205980099', $pasien->nomor_identitas);
        $this->assertSame('081234567890', $pasien->nomor_telepon);

        // Edit memakai format spasi & 62 tetap dinormalisasi bersih.
        $this->actingAs($resepsionis)->put("/pasien/{$pasien->id_pasien}", [
            'nama_lengkap' => 'Rina Kartika Dewi',
            'nomor_identitas' => '3174-0112-0598-0099',
            'nomor_telepon' => '62 812 9999 0000',
        ])->assertRedirect();

        $pasien->refresh();
        $this->assertSame('3174011205980099', $pasien->nomor_identitas);
        $this->assertSame('081299990000', $pasien->nomor_telepon);
    }

    public function test_hard_block_nik_duplikat_saat_tambah_edit_dan_level_database(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $pemilik = Pasien::factory()->create([
            'nama_lengkap' => 'Abid Ghaiyas Prabaswara',
            'nomor_rekam_medis' => 'RM-202600004',
            'nomor_identitas' => '3174011205980004',
            'nomor_telepon' => '081290327082',
        ]);
        $pasienLain = Pasien::factory()->create([
            'nama_lengkap' => 'Adi Riansyah',
            'nomor_identitas' => '3174011205980099',
            'nomor_telepon' => '081200001111',
        ]);

        // 1. Tambah pasien baru dengan NIK duplikat (meski berformat spasi/strip) ditolak keras.
        $responsTambah = $this->actingAs($resepsionis)->post('/pasien', [
            'nama_lengkap' => 'Duplikat Baru',
            'nomor_identitas' => '3174-0112-0598-0004',
            'nomor_telepon' => '081377778888',
        ]);

        $responsTambah->assertSessionHasErrors('nomor_identitas')
            ->assertSessionHas('nik_duplikat_pasien.id_pasien', $pemilik->id_pasien)
            ->assertSessionHas('nik_duplikat_pasien.nomor_rekam_medis', 'RM-202600004');
        $this->assertDatabaseMissing('pasien', ['nama_lengkap' => 'Duplikat Baru']);

        // 2. Edit pasien lain memakai NIK milik pemilik ditolak keras.
        $this->actingAs($resepsionis)->put("/pasien/{$pasienLain->id_pasien}", [
            'nama_lengkap' => 'Adi Riansyah',
            'nomor_identitas' => '3174011205980004',
            'nomor_telepon' => '081200001111',
        ])->assertSessionHasErrors('nomor_identitas')
            ->assertSessionHas('nik_duplikat_pasien.id_pasien', $pemilik->id_pasien);

        $pasienLain->refresh();
        $this->assertSame('3174011205980099', $pasienLain->nomor_identitas);

        // 3. Constraint UNIQUE database juga menolak penyisipan langsung NIK ganda.
        $this->expectException(QueryException::class);
        Pasien::factory()->create([
            'nomor_identitas' => '3174011205980004',
        ]);
    }

    public function test_edit_pasien_dengan_nik_dan_telepon_sendiri_tetap_lolos(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $pasien = Pasien::factory()->create([
            'nama_lengkap' => 'Abid Ghaiyas Prabaswara',
            'nomor_identitas' => '3174011205980004',
            'nomor_telepon' => '081290327082',
            'alamat' => 'Alamat Lama',
        ]);

        $this->actingAs($resepsionis)->put("/pasien/{$pasien->id_pasien}", [
            'nama_lengkap' => 'Abid Ghaiyas Prabaswara',
            'nomor_identitas' => '3174011205980004',
            'nomor_telepon' => '+62 812-9032-7082',
            'alamat' => 'Alamat Baru',
        ])->assertRedirect(route('pasien.show', $pasien))
            ->assertSessionHasNoErrors();

        $this->assertSame('Alamat Baru', $pasien->fresh()->alamat);
    }

    public function test_soft_warning_telepon_keluarga_memerlukan_konfirmasi_dan_lolos_bila_dicentang(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $pasienPertama = Pasien::factory()->create([
            'nama_lengkap' => 'Abid Ghaiyas Prabaswara',
            'nomor_rekam_medis' => 'RM-202600004',
            'nomor_identitas' => '3174011205980004',
            'nomor_telepon' => '081290327082',
        ]);

        // 1. Tambah pasien dengan nomor telepon sama TANPA centang konfirmasi -> ditolak dengan flash peringatan.
        $this->actingAs($resepsionis)->post('/pasien', [
            'nama_lengkap' => 'Adi Riansyah',
            'nomor_identitas' => '3174011205980088',
            'nomor_telepon' => '+62 812-9032-7082',
        ])->assertSessionHasErrors('konfirmasi_telepon_duplikat')
            ->assertSessionHas('peringatan_telepon_duplikat.total', 1)
            ->assertSessionHas('peringatan_telepon_duplikat.daftar_pasien.0.id_pasien', $pasienPertama->id_pasien);

        $this->assertDatabaseMissing('pasien', ['nama_lengkap' => 'Adi Riansyah']);

        // 2. Tambah pasien dengan nomor telepon sama DENGAN centang konfirmasi -> berhasil disimpan!
        $this->actingAs($resepsionis)->post('/pasien', [
            'nama_lengkap' => 'Adi Riansyah',
            'nomor_identitas' => '3174011205980088',
            'nomor_telepon' => '+62 812-9032-7082',
            'konfirmasi_telepon_duplikat' => '1',
        ])->assertRedirect()
            ->assertSessionHasNoErrors();

        $pasienKedua = Pasien::query()->where('nama_lengkap', 'Adi Riansyah')->firstOrFail();
        $this->assertSame('081290327082', $pasienKedua->nomor_telepon);

        // 3. Edit pasien kedua (mengubah alamat saja, nomor telepon keluarga tetap) -> lolos TANPA perlu centang ulang!
        $this->actingAs($resepsionis)->put("/pasien/{$pasienKedua->id_pasien}", [
            'nama_lengkap' => 'Adi Riansyah',
            'nomor_identitas' => '3174011205980088',
            'nomor_telepon' => '081290327082',
            'alamat' => 'Bojonggede Baru',
        ])->assertRedirect(route('pasien.show', $pasienKedua))
            ->assertSessionHasNoErrors();

        $this->assertSame('Bojonggede Baru', $pasienKedua->fresh()->alamat);

        // 4. Edit pasien ketiga mengubah nomor telepon menjadi nomor bersama -> butuh konfirmasi, lalu lolos saat dicentang.
        $pasienKetiga = Pasien::factory()->create([
            'nama_lengkap' => 'Budi Keluarga',
            'nomor_identitas' => '3174011205980077',
            'nomor_telepon' => '081311112222',
        ]);

        $this->actingAs($resepsionis)->put("/pasien/{$pasienKetiga->id_pasien}", [
            'nama_lengkap' => 'Budi Keluarga',
            'nomor_identitas' => '3174011205980077',
            'nomor_telepon' => '081290327082',
        ])->assertSessionHasErrors('konfirmasi_telepon_duplikat')
            ->assertSessionHas('peringatan_telepon_duplikat.total', 2);

        $this->actingAs($resepsionis)->put("/pasien/{$pasienKetiga->id_pasien}", [
            'nama_lengkap' => 'Budi Keluarga',
            'nomor_identitas' => '3174011205980077',
            'nomor_telepon' => '081290327082',
            'konfirmasi_telepon_duplikat' => '1',
        ])->assertRedirect(route('pasien.show', $pasienKetiga))
            ->assertSessionHasNoErrors();

        $this->assertSame('081290327082', $pasienKetiga->fresh()->nomor_telepon);
    }

    public function test_banyak_pasien_tanpa_nik_tetap_dapat_disimpan_tanpa_bentrok_unique(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);

        $this->actingAs($resepsionis)->post('/pasien', [
            'nama_lengkap' => 'Anak Pertama',
            'nomor_identitas' => '',
            'nomor_telepon' => '081211110001',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAs($resepsionis)->post('/pasien', [
            'nama_lengkap' => 'Anak Kedua',
            'nomor_identitas' => '   ',
            'nomor_telepon' => '081211110002',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(2, Pasien::query()->whereNull('nomor_identitas')->count());
    }

    public function test_endpoint_cek_duplikat_pasien_akurat_dan_menghormati_ignore_id(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $abid = Pasien::factory()->create([
            'nama_lengkap' => 'Abid Ghaiyas Prabaswara',
            'nomor_rekam_medis' => 'RM-202600004',
            'nomor_identitas' => '3174011205980004',
            'nomor_telepon' => '081290327082',
        ]);

        // Deteksi duplikat NIK & telepon (termasuk normalisasi +62 dan spasi).
        $this->actingAs($resepsionis)
            ->getJson('/pasien/cek-duplikat?'.http_build_query([
                'nomor_identitas' => '3174 0112-0598-0004',
                'nomor_telepon' => '+62 812-9032-7082',
            ]))
            ->assertOk()
            ->assertJsonPath('nik.duplikat', true)
            ->assertJsonPath('nik.pasien.id_pasien', $abid->id_pasien)
            ->assertJsonPath('nik.pasien.nama_lengkap', 'Abid Ghaiyas Prabaswara')
            ->assertJsonPath('nik.pasien.nomor_rekam_medis', 'RM-202600004')
            ->assertJsonPath('telepon.duplikat', true)
            ->assertJsonPath('telepon.total', 1)
            ->assertJsonPath('telepon.daftar_pasien.0.id_pasien', $abid->id_pasien);

        // Dengan ignore_id milik Abid -> keduanya tidak dianggap duplikat.
        $this->actingAs($resepsionis)
            ->getJson('/pasien/cek-duplikat?'.http_build_query([
                'nomor_identitas' => '3174011205980004',
                'nomor_telepon' => '081290327082',
                'ignore_id' => $abid->id_pasien,
            ]))
            ->assertOk()
            ->assertJsonPath('nik.duplikat', false)
            ->assertJsonPath('nik.pasien', null)
            ->assertJsonPath('telepon.duplikat', false)
            ->assertJsonPath('telepon.total', 0);
    }
}
