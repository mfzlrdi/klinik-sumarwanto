<?php

namespace Tests\Feature;

use App\Enums\StatusKunjungan;
use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\Pasien;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class KunjunganAntreanTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    private function dokterAkun()
    {
        $dokter = $this->buatPengguna(['dokter']);
        Dokter::query()->create(['id_pengguna' => $dokter->id_pengguna, 'status_aktif' => true]);

        return $dokter;
    }

    public function test_resepsionis_mendaftarkan_kunjungan_dengan_nomor_antrean_berurutan(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $pasien = Pasien::factory()->create();

        $this->actingAs($resepsionis)->post('/kunjungan', [
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today()->format('Y-m-d'),
            'keluhan_awal' => 'Demam',
        ])->assertRedirect();

        $this->actingAs($resepsionis)->post('/kunjungan', [
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today()->format('Y-m-d'),
        ])->assertRedirect();

        $nomor = Kunjungan::query()->pluck('nomor_antrean')->sort()->values()->all();
        $this->assertSame([1, 2], $nomor);
    }

    public function test_kunjungan_menyimpan_keluhan_awal_dan_status_menunggu(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $pasien = Pasien::factory()->create();

        $this->actingAs($resepsionis)->post('/kunjungan', [
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today()->format('Y-m-d'),
            'keluhan_awal' => 'Sakit kepala',
        ])->assertRedirect();

        $this->assertDatabaseHas('kunjungan', [
            'id_pasien' => $pasien->id_pasien,
            'keluhan_awal' => 'Sakit kepala',
            'status_kunjungan' => 'menunggu',
        ]);
    }

    public function test_dokter_dapat_memanggil_dan_memulai_konsultasi(): void
    {
        $dokter = $this->dokterAkun();
        $pasien = Pasien::factory()->create();
        $kunjungan = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 1,
            'status_kunjungan' => StatusKunjungan::Menunggu,
        ]);

        $this->actingAs($dokter)->post("/kunjungan/{$kunjungan->id_kunjungan}/panggil")->assertRedirect();
        $this->assertSame('dipanggil', $kunjungan->fresh()->status_kunjungan->value);
        $this->assertNotNull($kunjungan->fresh()->dipanggil_pada);

        $this->actingAs($dokter)->post("/kunjungan/{$kunjungan->id_kunjungan}/mulai-konsultasi")->assertRedirect();
        $this->assertSame('sedang_konsultasi', $kunjungan->fresh()->status_kunjungan->value);
        $this->assertNotNull($kunjungan->fresh()->mulai_konsultasi_pada);
    }

    public function test_transisi_status_tidak_valid_ditolak(): void
    {
        $dokter = $this->dokterAkun();
        $pasien = Pasien::factory()->create();
        $kunjungan = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 1,
            'status_kunjungan' => StatusKunjungan::Menunggu,
        ]);

        // Dari "menunggu" tidak boleh langsung "selesai".
        $this->actingAs($dokter)->post("/kunjungan/{$kunjungan->id_kunjungan}/selesai")->assertStatus(422);
        $this->assertSame('menunggu', $kunjungan->fresh()->status_kunjungan->value);
    }

    public function test_halaman_tiket_antrean_menampilkan_tiket_dan_antrean_di_depan(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $pasien = Pasien::factory()->create(['nama_lengkap' => 'Elma Kezia Safitri']);

        Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 1,
            'status_kunjungan' => StatusKunjungan::Menunggu,
        ]);

        $kunjungan = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 2,
            'status_kunjungan' => StatusKunjungan::Menunggu,
        ]);

        $this->actingAs($resepsionis)->get("/kunjungan/{$kunjungan->id_kunjungan}/cetak")
            ->assertOk()
            ->assertSee('Tiket Antrean')
            ->assertSee('A-002')
            ->assertSee('Elma Kezia Safitri')
            ->assertSee('Antrean di depan')
            ->assertSee('1 pasien')
            ->assertSee('Cetak Tiket')
            ->assertSee('Daftarkan Pasien Lain')
            ->assertDontSee('Selesai');
    }

    public function test_halaman_antrean_menampilkan_waktu_ikon_status_dan_refresh(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $pasien = Pasien::factory()->create();
        $kunjungan = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 1,
            'status_kunjungan' => StatusKunjungan::Menunggu,
        ]);

        $this->actingAs($resepsionis)->get('/kunjungan?tanggal='.today()->format('Y-m-d'))
            ->assertOk()
            ->assertSee('Waktu')
            ->assertSee('Daftar '.($kunjungan->dibuat_pada?->format('H:i')))
            ->assertSee('Diperbarui')
            ->assertSee('data-refresh', false)
            ->assertSee('data-lucide="clock"', false);
    }

    public function test_halaman_pendaftaran_menampilkan_detail_pasien_terpilih(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $pasien = Pasien::factory()->create([
            'nama_lengkap' => 'Ridwan Hutasoit',
            'nomor_rekam_medis' => 'RM-202634274',
            'nomor_telepon' => '081234567890',
            'jenis_kelamin' => 'laki_laki',
            'alamat' => 'Jl. Merdeka No. 1',
        ]);

        $this->actingAs($resepsionis)->get('/kunjungan/buat?id_pasien='.$pasien->id_pasien)
            ->assertOk()
            ->assertSee('data-pasien-pilih', false)
            ->assertSee('data-pasien-terpilih', false)
            ->assertSee('data-cari-url', false)
            ->assertSee('Ridwan Hutasoit')
            ->assertSee('081234567890')
            ->assertSee('Jl. Merdeka No. 1')
            ->assertSee('Data hanya untuk dilihat');
    }

    public function test_panggil_antrean_mengembalikan_kode_dan_nama_dokter_untuk_suara(): void
    {
        $dokter = $this->dokterAkun();
        $pasien = Pasien::factory()->create();
        $kunjungan = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'id_dokter' => $dokter->dokter?->id_dokter,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 3,
            'status_kunjungan' => StatusKunjungan::Menunggu,
        ]);

        $namaDokter = str_starts_with($dokter->nama_lengkap, 'dr.') ? $dokter->nama_lengkap : 'dr. '.$dokter->nama_lengkap;

        $this->actingAs($dokter)->postJson("/kunjungan/{$kunjungan->id_kunjungan}/panggil")
            ->assertOk()
            ->assertJsonPath('kode_antrean', 'A-003')
            ->assertJsonPath('nama_dokter', $namaDokter)
            ->assertJsonPath('status', 'dipanggil');
    }

    public function test_dokter_dapat_memanggil_ulang_dan_mengembalikan_antrean(): void
    {
        $dokter = $this->dokterAkun();
        $pasien = Pasien::factory()->create();
        $kunjungan = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'id_dokter' => $dokter->dokter?->id_dokter,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 4,
            'status_kunjungan' => StatusKunjungan::Dipanggil,
        ]);

        $namaDokter = str_starts_with($dokter->nama_lengkap, 'dr.') ? $dokter->nama_lengkap : 'dr. '.$dokter->nama_lengkap;

        $this->actingAs($dokter)->postJson("/kunjungan/{$kunjungan->id_kunjungan}/panggil-ulang")
            ->assertOk()
            ->assertJsonPath('kode_antrean', 'A-004')
            ->assertJsonPath('nama_dokter', $namaDokter);

        $this->assertSame('dipanggil', $kunjungan->fresh()->status_kunjungan->value);
        $this->assertNotNull($kunjungan->fresh()->dipanggil_pada);

        $this->actingAs($dokter)->post("/kunjungan/{$kunjungan->id_kunjungan}/kembalikan")
            ->assertRedirect();

        $this->assertSame('menunggu', $kunjungan->fresh()->status_kunjungan->value);
        $this->assertNull($kunjungan->fresh()->dipanggil_pada);
    }

    public function test_halaman_pemeriksaan_menampilkan_preview_pasien_dan_keluhan_awal(): void
    {
        $dokter = $this->dokterAkun();
        $pasien = Pasien::factory()->create([
            'nama_lengkap' => 'Hani Puspita',
            'nomor_rekam_medis' => 'RM-000002',
            'jenis_kelamin' => 'perempuan',
            'nomor_telepon' => '080731607736',
            'tanggal_lahir' => now()->subYears(78)->format('Y-m-d'),
        ]);
        $kunjungan = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'id_dokter' => $dokter->dokter?->id_dokter,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 2,
            'keluhan_awal' => 'Gatal-gatal di lengan',
            'status_kunjungan' => StatusKunjungan::SedangKonsultasi,
            'dipanggil_pada' => now()->setTime(23, 51),
            'mulai_konsultasi_pada' => now()->setTime(0, 4),
        ]);

        $this->actingAs($dokter)->get("/pemeriksaan/{$kunjungan->id_kunjungan}")
            ->assertOk()
            ->assertSee('A-002')
            ->assertSee('Hani Puspita')
            ->assertSee('RM-000002')
            ->assertSee('Perempuan')
            ->assertSee('080731607736')
            ->assertSee('Keluhan awal (pendaftaran):')
            ->assertSee('Gatal-gatal di lengan')
            ->assertSee('Dipanggil')
            ->assertSee('Mulai')
            ->assertSee('Dokter');
    }

    public function test_halaman_kunjungan_menampilkan_tombol_panggil_ulang_dan_kembalikan(): void
    {
        $dokter = $this->dokterAkun();
        $pasien = Pasien::factory()->create();
        $kunjungan = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'id_dokter' => $dokter->dokter?->id_dokter,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 5,
            'status_kunjungan' => StatusKunjungan::Dipanggil,
        ]);

        $this->actingAs($dokter)->get("/kunjungan/{$kunjungan->id_kunjungan}")
            ->assertOk()
            ->assertSee('Panggil Ulang')
            ->assertSee('Kembalikan')
            ->assertSee('Mulai Pemeriksaan')
            ->assertDontSee('Halaman Pemeriksaan');
    }

    public function test_halaman_kunjungan_menampilkan_halaman_pemeriksaan_setelah_mulai(): void
    {
        $dokter = $this->dokterAkun();
        $pasien = Pasien::factory()->create();
        $kunjungan = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'id_dokter' => $dokter->dokter?->id_dokter,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 6,
            'status_kunjungan' => StatusKunjungan::SedangKonsultasi,
        ]);

        $this->actingAs($dokter)->get("/kunjungan/{$kunjungan->id_kunjungan}")
            ->assertOk()
            ->assertSee('Halaman Pemeriksaan')
            ->assertSee('Selesaikan')
            ->assertDontSee('Mulai Pemeriksaan')
            ->assertDontSee('Panggil Ulang');
    }

    public function test_halaman_monitor_menampilkan_desain_panggilan_dan_empty_state(): void
    {
        $this->get('/monitor-antrean')
            ->assertOk()
            ->assertSee('Belum ada antrean yang dipanggil')
            ->assertSee('Silakan menuju Ruang Periksa')
            ->assertSee('data-monitor-kosong', false)
            ->assertSee('data-monitor-aktif', false)
            ->assertSee('data-monitor-ucapan', false);
    }

    public function test_resepsionis_dapat_membatalkan_kunjungan(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $pasien = Pasien::factory()->create();
        $kunjungan = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 1,
            'status_kunjungan' => StatusKunjungan::Menunggu,
        ]);

        $this->actingAs($resepsionis)->post("/kunjungan/{$kunjungan->id_kunjungan}/batalkan", [
            'alasan_pembatalan' => 'Pasien berhalangan hadir.',
        ])->assertRedirect();

        $this->assertSame('dibatalkan', $kunjungan->fresh()->status_kunjungan->value);
    }

    public function test_pendaftaran_kunjungan_dan_halaman_lain_memakai_custom_datepicker_dengan_min_hari_ini(): void
    {
        $admin = $this->buatPengguna(['administrator', 'resepsionis']);
        $pasien = Pasien::factory()->create();
        $hariIni = today()->format('Y-m-d');
        $besok = today()->addDay()->format('Y-m-d');

        // Halaman Pendaftaran Kunjungan memiliki minDate hari ini + quick chips Hari ini & Besok
        $this->actingAs($admin)->get('/kunjungan/buat')
            ->assertOk()
            ->assertDontSee('type="date"', false)
            ->assertSee('data-datepicker-wrapper', false)
            ->assertSee('name="tanggal_kunjungan"', false)
            ->assertSee('data-min="'.$hariIni.'"', false)
            ->assertSee('data-dp-quick="#tanggal_kunjungan"', false)
            ->assertSee('Hari ini')
            ->assertSee('Besok');

        // Pendaftaran tanggal masa lalu tetap ditolak backend, sedangkan tanggal besok valid YYYY-MM-DD diterima
        $this->actingAs($admin)->post('/kunjungan', [
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today()->subDay()->format('Y-m-d'),
        ])->assertSessionHasErrors('tanggal_kunjungan');

        $this->actingAs($admin)->post('/kunjungan', [
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => $besok,
            'keluhan_awal' => 'Kontrol rutin',
        ])->assertRedirect();

        $this->assertDatabaseHas('kunjungan', [
            'id_pasien' => $pasien->id_pasien,
            'keluhan_awal' => 'Kontrol rutin',
        ]);

        // Halaman lain (Antrean, Laporan, Form Pasien, Catatan Aktivitas) bebas dari native type="date"
        // dan ikon chevron selalu sejajar rapi di ujung kanan (px-3, tanpa pr-14 statis).
        foreach (['/kunjungan', '/laporan', '/pasien/buat', '/catatan-aktivitas'] as $url) {
            $this->actingAs($admin)->get($url)
                ->assertOk()
                ->assertDontSee('type="date"', false)
                ->assertDontSee('pr-14', false)
                ->assertSee('data-datepicker-wrapper', false);
        }

        // Date picker opsional saat kosong: tombol clear di kiri chevron (right-[34px]) dan tersembunyi (hidden)
        $this->actingAs($admin)->get('/pasien/buat')
            ->assertOk()
            ->assertSee('data-datepicker-clear', false)
            ->assertSee('hidden absolute right-[34px]', false)
            ->assertDontSee('flex absolute right-[34px]', false);

        // Date picker opsional saat terisi: tombol clear tampil (flex) di kiri chevron & konten diberi pr-7
        $this->actingAs($admin)->get('/catatan-aktivitas?tanggal_mulai=2026-11-25')
            ->assertOk()
            ->assertSee('flex absolute right-[34px]', false)
            ->assertSee('data-datepicker-content class="flex min-w-0 flex-1 items-center gap-2.5 pr-7"', false);
    }

    public function test_halaman_pendaftaran_master_detail_menampilkan_daftar_dan_state_awal(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $pasienA = Pasien::factory()->create([
            'nama_lengkap' => 'Abid Ghaiyyas Prabaswara',
            'nomor_rekam_medis' => 'RM-202600001',
            'nomor_telepon' => '081290327082',
        ]);
        $pasienB = Pasien::factory()->create([
            'nama_lengkap' => 'Fauzan Eldianzah',
            'nomor_rekam_medis' => 'RM-202600002',
            'nomor_telepon' => '081234567890',
        ]);

        // Ketika belum ada pasien terpilih: semua pasien tampil, empty state kanan aktif, tombol submit disabled.
        $this->actingAs($resepsionis)->get('/kunjungan/buat')
            ->assertOk()
            ->assertSee('Semua pasien')
            ->assertSee('2 dari 2')
            ->assertSee('Belum ada pasien dipilih')
            ->assertSee('Belum terdaftar?')
            ->assertSee('Daftarkan pasien baru.')
            ->assertSee('Penjadwalan antrean otomatis')
            ->assertSee('A-001')
            ->assertSee('Abid Ghaiyyas Prabaswara')
            ->assertSee('Fauzan Eldianzah')
            ->assertSee('0 / 1.000')
            ->assertSee('disabled', false)
            ->assertSee('data-pendaftaran-workspace', false)
            ->assertSee('data-kunjungan-font-inter', false);

        // Pre-selected patient melalui ?pasien_id= atau ?id_pasien= langsung mengisi preview kanan & mengaktifkan submit.
        $this->actingAs($resepsionis)->get('/kunjungan/buat?pasien_id='.$pasienA->id_pasien)
            ->assertOk()
            ->assertSee('value="'.$pasienA->id_pasien.'"', false)
            ->assertSee('Abid Ghaiyyas Prabaswara')
            ->assertSee('Kunjungan pertama')
            ->assertSee('data-submit-pendaftaran', false);

        // Validasi gagal tetap mempertahankan old('id_pasien') dan old('keluhan_awal').
        $this->actingAs($resepsionis)
            ->from('/kunjungan/buat')
            ->post('/kunjungan', [
                'id_pasien' => $pasienB->id_pasien,
                'tanggal_kunjungan' => today()->subDay()->format('Y-m-d'),
                'keluhan_awal' => 'Batuk kering sejak kemarin',
            ])
            ->assertRedirect('/kunjungan/buat')
            ->assertSessionHasErrors('tanggal_kunjungan');

        $this->followingRedirects()
            ->actingAs($resepsionis)
            ->from('/kunjungan/buat')
            ->post('/kunjungan', [
                'id_pasien' => $pasienB->id_pasien,
                'tanggal_kunjungan' => today()->subDay()->format('Y-m-d'),
                'keluhan_awal' => 'Batuk kering sejak kemarin',
            ])
            ->assertOk()
            ->assertSee('Fauzan Eldianzah')
            ->assertSee('Batuk kering sejak kemarin');
    }

    public function test_endpoint_pencarian_dan_ringkasan_tanggal_pendaftaran_berfungsi_sesuai_hak_akses(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $dokter = $this->dokterAkun();
        $hariIni = today()->format('Y-m-d');
        $besok = today()->addDay()->format('Y-m-d');

        $pasienAktif = Pasien::factory()->create([
            'nama_lengkap' => 'Akmal Dwi Saputra',
            'nomor_rekam_medis' => 'RM-202600001',
            'nomor_telepon' => '089578893421',
            'nomor_identitas' => '3374000000000099',
        ]);
        $pasienLain = Pasien::factory()->create([
            'nama_lengkap' => 'Daffa Anugerah Purnama',
            'nomor_rekam_medis' => 'RM-202600003',
            'nomor_telepon' => '088578807654',
            'nomor_identitas' => '3374000000000088',
        ]);

        // Buat 1 kunjungan selesai + 1 kunjungan aktif pada hari ini, dan 1 dibatalkan pada besok.
        Kunjungan::query()->create([
            'id_pasien' => $pasienLain->id_pasien,
            'tanggal_kunjungan' => today()->subDays(3),
            'nomor_antrean' => 1,
            'status_kunjungan' => StatusKunjungan::Selesai,
        ]);
        Kunjungan::query()->create([
            'id_pasien' => $pasienAktif->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 1,
            'status_kunjungan' => StatusKunjungan::Selesai,
        ]);
        Kunjungan::query()->create([
            'id_pasien' => $pasienAktif->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 2,
            'status_kunjungan' => StatusKunjungan::Menunggu,
        ]);
        Kunjungan::query()->create([
            'id_pasien' => $pasienLain->id_pasien,
            'tanggal_kunjungan' => today()->addDay(),
            'nomor_antrean' => 1,
            'status_kunjungan' => StatusKunjungan::Dibatalkan,
        ]);

        // Dokter (bukan pendaftar) ditolak mengakses endpoint pendaftaran.
        $this->actingAs($dokter)->getJson('/kunjungan/pendaftaran/pasien')->assertForbidden();
        $this->actingAs($dokter)->getJson('/kunjungan/pendaftaran/ringkasan-tanggal?tanggal='.$hariIni)->assertForbidden();

        // Cari berdasarkan nama, RM, telepon, dan NIK.
        $this->actingAs($resepsionis)->getJson('/kunjungan/pendaftaran/pasien?q=Akmal&tanggal='.$hariIni)
            ->assertOk()
            ->assertJsonPath('total_cocok', 1)
            ->assertJsonPath('total_semua', 2)
            ->assertJsonPath('hasil.0.id', $pasienAktif->id_pasien)
            ->assertJsonPath('hasil.0.antrean_aktif.kode_antrean', 'A-002');

        $this->actingAs($resepsionis)->getJson('/kunjungan/pendaftaran/pasien?q=RM-202600003&tanggal='.$hariIni)
            ->assertOk()
            ->assertJsonPath('total_cocok', 1)
            ->assertJsonPath('hasil.0.nama', 'Daffa Anugerah Purnama')
            ->assertJsonPath('hasil.0.antrean_aktif', null);

        $this->actingAs($resepsionis)->getJson('/kunjungan/pendaftaran/pasien?q=088578807654')
            ->assertOk()
            ->assertJsonPath('hasil.0.id', $pasienLain->id_pasien);

        $this->actingAs($resepsionis)->getJson('/kunjungan/pendaftaran/pasien?q=3374000000000099')
            ->assertOk()
            ->assertJsonPath('hasil.0.id', $pasienAktif->id_pasien);

        // Ringkasan tanggal menghitung nomor berikutnya secara akurat dari seluruh status & mendeteksi antrean aktif saja.
        $this->actingAs($resepsionis)->getJson('/kunjungan/pendaftaran/ringkasan-tanggal?tanggal='.$hariIni)
            ->assertOk()
            ->assertJsonPath('estimasi_kode', 'A-003')
            ->assertJsonPath("antrean_aktif.{$pasienAktif->id_pasien}.kode_antrean", 'A-002');

        $this->actingAs($resepsionis)->getJson('/kunjungan/pendaftaran/ringkasan-tanggal?tanggal='.$besok)
            ->assertOk()
            ->assertJsonPath('estimasi_kode', 'A-002')
            ->assertJsonPath('antrean_aktif', []);

        // Tanggal tidak valid ditolak dengan 422.
        $this->actingAs($resepsionis)->getJson('/kunjungan/pendaftaran/ringkasan-tanggal?tanggal=bukan-tanggal')
            ->assertStatus(422);
    }
}
