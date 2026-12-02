<?php

namespace Tests\Feature;

use App\Enums\JenisAktivitas;
use App\Models\CatatanAktivitas;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class CatatanAktivitasTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    private Pengguna $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->buatPengguna(['administrator'], ['nama_lengkap' => 'dr. Sumarwanto']);
    }

    public function test_hanya_administrator_yang_dapat_mengakses_catatan_aktivitas(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);

        $this->actingAs($resepsionis)
            ->get(route('catatan-aktivitas.index'))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get(route('catatan-aktivitas.index'))
            ->assertOk()
            ->assertSee('Catatan Aktivitas');
    }

    public function test_log_lama_tanpa_payload_tetap_meresolusi_nama_obat_dan_menangani_data_terhapus_dengan_aman(): void
    {
        $obatAktif = Obat::factory()->create([
            'nama_obat' => 'Antasida DOEN',
            'kekuatan_obat' => '200 mg',
            'bentuk_sediaan' => 'Tablet kunyah',
            'satuan_obat' => 'tablet',
        ]);

        // Simulasikan baris log lawas tanpa deskripsi_aktivitas & tanpa ringkasan_perubahan.
        CatatanAktivitas::query()->create([
            'id_pengguna' => $this->admin->id_pengguna,
            'jenis_aktivitas' => JenisAktivitas::Perbarui,
            'nama_entitas' => 'obat',
            'id_data_terkait' => $obatAktif->id_obat,
            'ringkasan_perubahan' => null,
            'alamat_ip' => '127.0.0.1',
            'dibuat_pada' => now()->subMinutes(5),
        ]);

        // Simulasikan baris log yang entitas aslinya sudah tidak ada di database.
        CatatanAktivitas::query()->create([
            'id_pengguna' => $this->admin->id_pengguna,
            'jenis_aktivitas' => JenisAktivitas::Hapus,
            'nama_entitas' => 'obat',
            'id_data_terkait' => 99999,
            'ringkasan_perubahan' => null,
            'alamat_ip' => '127.0.0.1',
            'dibuat_pada' => now()->subMinute(),
        ]);

        $respons = $this->actingAs($this->admin)->get(route('catatan-aktivitas.index'));

        $respons->assertOk()
            ->assertSee('Antasida DOEN 200 mg Tablet kunyah')
            ->assertSee(route('obat.edit', $obatAktif), false)
            ->assertSee('Obat #99999 (telah dihapus)');
    }

    public function test_pembaruan_obat_dan_pasien_merekam_diff_sebelum_dan_sesudah_secara_transparan(): void
    {
        $obat = Obat::factory()->create([
            'nama_obat' => 'Amoxicillin',
            'kekuatan_obat' => '500 mg',
            'bentuk_sediaan' => 'Kapsul',
            'satuan_obat' => 'kapsul',
            'stok' => 12,
            'stok_minimum' => 10,
            'status_aktif' => true,
        ]);

        $this->actingAs($this->admin)
            ->put(route('obat.update', $obat), [
                'nama_obat' => 'Amoxicillin',
                'kekuatan_obat' => '500 mg',
                'bentuk_sediaan' => 'Kapsul',
                'satuan_obat' => 'kapsul',
                'stok' => 28,
                'stok_minimum' => 10,
                'status_aktif' => '1',
            ])
            ->assertRedirect(route('obat.index'));

        $pasien = Pasien::factory()->create([
            'nama_lengkap' => 'Daffa Anugerah Purnama',
            'nomor_telepon' => '08111111111',
        ]);

        $this->actingAs($this->admin)
            ->put(route('pasien.update', $pasien), [
                'nomor_rekam_medis' => $pasien->nomor_rekam_medis,
                'nama_lengkap' => 'Daffa Anugerah Purnama',
                'tanggal_lahir' => $pasien->tanggal_lahir->format('Y-m-d'),
                'jenis_kelamin' => $pasien->jenis_kelamin->value,
                'nomor_identitas' => $pasien->nomor_identitas,
                'nomor_telepon' => '082299998888',
                'alamat' => $pasien->alamat,
                'riwayat_alergi' => $pasien->riwayat_alergi,
                'catatan_tambahan' => $pasien->catatan_tambahan,
            ])
            ->assertRedirect(route('pasien.show', $pasien));

        $logObat = CatatanAktivitas::query()
            ->where('nama_entitas', 'obat')
            ->where('id_data_terkait', $obat->id_obat)
            ->latest('id_log_aktivitas')
            ->firstOrFail();

        $this->assertSame(12, $logObat->ringkasan_perubahan['sebelum']['stok']);
        $this->assertSame(28, $logObat->ringkasan_perubahan['sesudah']['stok']);
        $this->assertNotNull($logObat->perangkat);

        $this->actingAs($this->admin)
            ->get(route('catatan-aktivitas.index'))
            ->assertOk()
            ->assertSee('Amoxicillin 500 mg Kapsul')
            ->assertSee('Stok Tersedia: 12 kapsul → 28 kapsul')
            ->assertSee('Daffa Anugerah Purnama')
            ->assertSee('08111111111 → 082299998888');
    }

    public function test_login_dan_logout_tercatat_di_catatan_aktivitas(): void
    {
        $petugas = $this->buatPengguna(['resepsionis'], [
            'alamat_email' => 'siti@klinik.test',
            'kata_sandi' => 'rahasia123',
            'status_aktif' => true,
        ]);

        $this->post(route('login.store'), [
            'alamat_email' => 'siti@klinik.test',
            'kata_sandi' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->assertDatabaseHas('catatan_aktivitas', [
            'id_pengguna' => $petugas->id_pengguna,
            'jenis_aktivitas' => JenisAktivitas::Masuk->value,
            'nama_entitas' => 'autentikasi',
        ]);

        $this->assertDatabaseHas('catatan_aktivitas', [
            'id_pengguna' => $petugas->id_pengguna,
            'jenis_aktivitas' => JenisAktivitas::Keluar->value,
            'nama_entitas' => 'autentikasi',
        ]);

        $this->actingAs($this->admin)
            ->get(route('catatan-aktivitas.index', ['jenis' => 'autentikasi']))
            ->assertOk()
            ->assertSee('Login')
            ->assertSee('Logout');
    }

    public function test_filter_pencarian_pengguna_jenis_entitas_dan_rentang_tanggal_bekerja_akurat(): void
    {
        $petugasLain = $this->buatPengguna(['resepsionis'], ['nama_lengkap' => 'Siti Aminah']);

        $paracetamol = Obat::factory()->create(['nama_obat' => 'Paracetamol Khusus']);
        $cetirizine = Obat::factory()->create(['nama_obat' => 'Cetirizine Khusus']);

        CatatanAktivitas::query()->forceCreate([
            'id_pengguna' => $this->admin->id_pengguna,
            'jenis_aktivitas' => JenisAktivitas::Buat,
            'nama_entitas' => 'obat',
            'id_data_terkait' => $paracetamol->id_obat,
            'ringkasan_perubahan' => ['subjek' => $paracetamol->namaLengkap()],
            'alamat_ip' => '10.10.10.1',
            'dibuat_pada' => '2026-11-20 09:00:00',
        ]);

        CatatanAktivitas::query()->forceCreate([
            'id_pengguna' => $petugasLain->id_pengguna,
            'jenis_aktivitas' => JenisAktivitas::Hapus,
            'nama_entitas' => 'obat',
            'id_data_terkait' => $cetirizine->id_obat,
            'ringkasan_perubahan' => ['subjek' => $cetirizine->namaLengkap()],
            'alamat_ip' => '10.10.10.2',
            'dibuat_pada' => '2026-11-25 14:30:00',
        ]);

        CatatanAktivitas::query()->forceCreate([
            'id_pengguna' => null,
            'jenis_aktivitas' => JenisAktivitas::Pembatalan,
            'nama_entitas' => 'kunjungan',
            'id_data_terkait' => 777,
            'ringkasan_perubahan' => ['alasan' => 'Otomatis tengah malam', 'otomatis' => true],
            'alamat_ip' => null,
            'dibuat_pada' => '2026-11-25 00:01:00',
        ]);

        // 1. Filter kata kunci nama obat via relasi subquery
        $this->actingAs($this->admin)
            ->get(route('catatan-aktivitas.index', ['q' => 'Paracetamol Khusus']))
            ->assertOk()
            ->assertSee('Paracetamol Khusus')
            ->assertDontSee('Cetirizine Khusus');

        // 2. Filter pelaku sistem otomatis
        $this->actingAs($this->admin)
            ->get(route('catatan-aktivitas.index', ['pengguna_id' => 'sistem']))
            ->assertOk()
            ->assertSee('Otomatis tengah malam')
            ->assertDontSee('Paracetamol Khusus');

        // 3. Filter jenis aksi + rentang tanggal
        $this->actingAs($this->admin)
            ->get(route('catatan-aktivitas.index', [
                'jenis' => JenisAktivitas::Hapus->value,
                'tanggal_mulai' => '2026-11-24',
                'tanggal_selesai' => '2026-11-25',
            ]))
            ->assertOk()
            ->assertSee('Cetirizine Khusus')
            ->assertDontSee('Paracetamol Khusus');
    }

    public function test_avatar_pengguna_menampilkan_foto_profil_valid_dan_fallback_inisial_tanpa_n_plus_1(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('foto-profil/sumarwanto.jpg', 'konten-gambar-dokter');
        Storage::disk('public')->put('foto-profil/siti.jpg', 'konten-gambar-resepsionis');

        $this->admin->forceFill(['foto_profil' => 'foto-profil/sumarwanto.jpg'])->save();

        $sitiDenganFoto = $this->buatPengguna(['resepsionis'], [
            'nama_lengkap' => 'Siti Aminah',
            'foto_profil' => 'foto-profil/siti.jpg',
        ]);

        $petugasTanpaFoto = $this->buatPengguna(['resepsionis'], [
            'nama_lengkap' => 'Rina Kartika',
            'foto_profil' => null,
        ]);

        $petugasFotoHilang = $this->buatPengguna(['resepsionis'], [
            'nama_lengkap' => 'Budi Hartono',
            'foto_profil' => 'foto-profil/file-tidak-ada.jpg',
        ]);

        $obat = Obat::factory()->create();

        foreach (range(1, 3) as $urutan) {
            CatatanAktivitas::query()->create([
                'id_pengguna' => $this->admin->id_pengguna,
                'jenis_aktivitas' => JenisAktivitas::Perbarui,
                'nama_entitas' => 'obat',
                'id_data_terkait' => $obat->id_obat,
                'dibuat_pada' => now()->subMinutes($urutan),
            ]);
        }

        CatatanAktivitas::query()->create([
            'id_pengguna' => $sitiDenganFoto->id_pengguna,
            'jenis_aktivitas' => JenisAktivitas::Status,
            'nama_entitas' => 'stok_obat',
            'id_data_terkait' => $obat->id_obat,
            'dibuat_pada' => now()->subMinutes(4),
        ]);

        CatatanAktivitas::query()->create([
            'id_pengguna' => $petugasTanpaFoto->id_pengguna,
            'jenis_aktivitas' => JenisAktivitas::Buat,
            'nama_entitas' => 'obat',
            'id_data_terkait' => $obat->id_obat,
            'dibuat_pada' => now()->subMinutes(5),
        ]);

        CatatanAktivitas::query()->create([
            'id_pengguna' => $petugasFotoHilang->id_pengguna,
            'jenis_aktivitas' => JenisAktivitas::Perbarui,
            'nama_entitas' => 'obat',
            'id_data_terkait' => $obat->id_obat,
            'dibuat_pada' => now()->subMinutes(6),
        ]);

        CatatanAktivitas::query()->create([
            'id_pengguna' => null,
            'jenis_aktivitas' => JenisAktivitas::Pembatalan,
            'nama_entitas' => 'kunjungan',
            'id_data_terkait' => 500,
            'ringkasan_perubahan' => ['otomatis' => true],
            'dibuat_pada' => now()->subMinutes(7),
        ]);

        DB::enableQueryLog();
        $respons = $this->actingAs($this->admin)->get(route('catatan-aktivitas.index'));
        $jumlahQuery = count(DB::getQueryLog());
        DB::disableQueryLog();

        $urlFotoDokter = Storage::disk('public')->url('foto-profil/sumarwanto.jpg');
        $urlFotoSiti = Storage::disk('public')->url('foto-profil/siti.jpg');

        $respons->assertOk()
            // 1. Foto profil valid dirender di tabel + atribut onerror fallback + masuk payload JSON drawer
            ->assertSee($urlFotoDokter, false)
            ->assertSee($urlFotoSiti, false)
            ->assertSee('alt="Foto profil dr. Sumarwanto"', false)
            ->assertSee('alt="Foto profil Siti Aminah"', false)
            ->assertSee('onerror="this.classList.add(\'hidden\'); this.nextElementSibling?.classList.remove(\'hidden\');', false)
            // 2. Tanpa foto profil & Sistem otomatis menampilkan inisial / badge Sistem
            ->assertSee('RK')
            ->assertSee('Sistem Otomatis')
            // 3. Path foto hilang di storage otomatis fallback ke inisial BH tanpa merender URL rusak
            ->assertSee('BH')
            ->assertDontSee('file-tidak-ada.jpg', false);

        // Pastikan tetap N+1 safe (seluruh pengguna, peran, obat, statistik, dan navbar dimuat konstan).
        $this->assertLessThanOrEqual(20, $jumlahQuery);
    }
}
