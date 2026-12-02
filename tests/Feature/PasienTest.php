<?php

namespace Tests\Feature;

use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\Pasien;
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
}
