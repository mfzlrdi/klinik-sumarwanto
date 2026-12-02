<?php

namespace Tests\Feature;

use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\Pengguna;
use App\Models\RekamMedis;
use App\Models\Resep;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class RekamMedisResepTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    public function test_resepsionis_dapat_mencetak_resep_untuk_tindak_lanjut(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $kunjungan = $this->kunjunganAktif();

        $resep = Resep::query()->create([
            'id_kunjungan' => $kunjungan->id_kunjungan,
            'id_dokter' => $kunjungan->id_dokter,
            'nomor_resep' => 'R-CETAK-RESEPSIONIS',
            'status_resep' => 'difinalisasi',
        ]);

        $this->actingAs($resepsionis)->get('/resep/'.$resep->id_resep.'/cetak')
            ->assertOk()
            ->assertSee('Cetak / Simpan PDF');
    }

    private function dokterAkun(): Pengguna
    {
        $dokter = $this->buatPengguna(['dokter']);
        Dokter::query()->create(['id_pengguna' => $dokter->id_pengguna, 'status_aktif' => true]);

        return $dokter;
    }

    private function kunjunganAktif(): Kunjungan
    {
        $pasien = Pasien::factory()->create();

        return Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 1,
            'status_kunjungan' => 'menunggu',
        ]);
    }

    public function test_dokter_membuat_rekam_medis_terhubung_ke_kunjungan(): void
    {
        $dokter = $this->dokterAkun();
        $kunjungan = $this->kunjunganAktif();

        $this->actingAs($dokter)->post("/kunjungan/{$kunjungan->id_kunjungan}/rekam-medis", [
            'hasil_pemeriksaan' => 'Pemeriksaan fisik normal.',
            'tanda_vital' => ['suhu' => '36.5', 'nadi' => '80'],
            'diagnosa' => [['nama_diagnosa' => 'Hipertensi', 'jenis_diagnosa' => 'utama']],
            'tindakan' => [['nama_tindakan' => 'Pemberian obat']],
        ])->assertRedirect();

        $this->assertDatabaseHas('rekam_medis', ['id_kunjungan' => $kunjungan->id_kunjungan, 'status_rekam_medis' => 'draf']);
        $this->assertDatabaseHas('diagnosa', ['nama_diagnosa' => 'Hipertensi']);
        $this->assertDatabaseHas('tindakan_medis', ['nama_tindakan' => 'Pemberian obat']);
    }

    public function test_halaman_rekam_medis_menampilkan_rekam_medis_dan_resep_dalam_satu_halaman(): void
    {
        $dokter = $this->dokterAkun();
        $pasien = Pasien::factory()->create(['nama_lengkap' => 'Garan Kenes Ramadhan']);

        $kunjungan = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 6,
            'status_kunjungan' => 'selesai',
            'keluhan_awal' => 'Nyeri ulu hati dan mual setelah makan',
        ]);

        $rekamMedis = RekamMedis::query()->create([
            'id_kunjungan' => $kunjungan->id_kunjungan,
            'id_dokter' => $dokter->dokter?->id_dokter,
            'hasil_pemeriksaan' => 'Nyeri tekan epigastrium.',
            'catatan_klinis' => 'Kondisi pasien stabil.',
            'rencana_terapi' => 'Terapi simptomatik dan edukasi.',
            'tanda_vital' => ['tekanan_darah' => '134/77', 'nadi' => '90', 'suhu' => '37.2', 'pernapasan' => '18', 'saturasi' => '98'],
            'status_rekam_medis' => 'difinalisasi',
            'difinalisasi_pada' => now(),
        ]);
        $rekamMedis->diagnosa()->create(['nama_diagnosa' => 'Dispepsia', 'jenis_diagnosa' => 'utama', 'kode_diagnosa' => 'K30']);

        $resep = Resep::query()->create([
            'id_kunjungan' => $kunjungan->id_kunjungan,
            'id_rekam_medis' => $rekamMedis->id_rekam_medis,
            'id_dokter' => $dokter->dokter?->id_dokter,
            'nomor_resep' => 'R-20261027-006',
            'status_resep' => 'difinalisasi',
        ]);
        $resep->rincianResep()->create([
            'nama_obat_saat_diresepkan' => 'Omeprazole 20 mg',
            'dosis' => '1 kapsul',
            'frekuensi_pemberian' => '1 x sehari',
            'cara_pemberian' => 'Oral',
            'lama_penggunaan_hari' => 7,
            'jumlah_diresepkan' => 7,
            'satuan_jumlah' => 'Kapsul',
        ]);

        $kunjunganLama = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today()->subMonth(),
            'nomor_antrean' => 2,
            'status_kunjungan' => 'selesai',
        ]);
        RekamMedis::query()->create([
            'id_kunjungan' => $kunjunganLama->id_kunjungan,
            'id_dokter' => $dokter->dokter?->id_dokter,
            'hasil_pemeriksaan' => 'Riwayat lama.',
            'status_rekam_medis' => 'difinalisasi',
        ]);

        $this->actingAs($dokter)->get("/rekam-medis/{$rekamMedis->id_rekam_medis}")
            ->assertOk()
            ->assertSee('Rekam Medis')
            ->assertSee('Tekanan darah')
            ->assertSee('134/77')
            ->assertSee('Suhu tubuh')
            ->assertSee('37.2')
            ->assertDontSee('Nadi')
            ->assertDontSee('Laju napas')
            ->assertDontSee('Saturasi O₂')
            ->assertSee('Resep Obat')
            ->assertSee('R-20261027-006')
            ->assertSee('Omeprazole 20 mg')
            ->assertSee('Rencana terapi')
            ->assertSee('Terapi simptomatik dan edukasi.')
            ->assertSee('Riwayat kunjungan')
            ->assertSee('Difinalisasi');
    }

    public function test_dokter_dapat_menyimpan_rencana_terapi(): void
    {
        $dokter = $this->dokterAkun();
        $kunjungan = $this->kunjunganAktif();

        $this->actingAs($dokter)->post("/kunjungan/{$kunjungan->id_kunjungan}/rekam-medis", [
            'rencana_terapi' => 'Edukasi dan kontrol 7 hari.',
            'diagnosa' => [['nama_diagnosa' => 'Dispepsia', 'jenis_diagnosa' => 'utama']],
        ])->assertRedirect();

        $this->assertDatabaseHas('rekam_medis', [
            'id_kunjungan' => $kunjungan->id_kunjungan,
            'rencana_terapi' => 'Edukasi dan kontrol 7 hari.',
        ]);
    }

    public function test_halaman_cetak_resep_mengembalikan_ke_halaman_asal(): void
    {
        $dokter = $this->dokterAkun();
        $kunjungan = $this->kunjunganAktif();
        $obat = Obat::factory()->create();

        $resep = Resep::query()->create([
            'id_kunjungan' => $kunjungan->id_kunjungan,
            'id_dokter' => $dokter->dokter?->id_dokter,
            'nomor_resep' => 'R-CETAK-0001',
            'status_resep' => 'difinalisasi',
            'difinalisasi_pada' => now(),
        ]);
        $resep->rincianResep()->create([
            'id_obat' => $obat->id_obat,
            'nama_obat_saat_diresepkan' => 'Paracetamol 500 mg',
            'dosis' => '1 tablet',
            'frekuensi_pemberian' => '3 x sehari',
            'cara_pemberian' => 'oral',
            'lama_penggunaan_hari' => 3,
            'jumlah_diresepkan' => 10,
            'satuan_jumlah' => 'tablet',
            'petunjuk_penggunaan' => 'Diminum bila demam',
        ]);

        $this->actingAs($dokter)->get('/resep/'.$resep->id_resep.'/cetak?kembali=/rekam-medis/1')
            ->assertOk()
            ->assertSee('R-CETAK-0001')
            ->assertSee('Paracetamol 500 mg')
            ->assertSee('Cetak / Simpan PDF')
            ->assertSee('href="/rekam-medis/1"', false);

        $this->actingAs($dokter)->get('/resep/'.$resep->id_resep.'/cetak')
            ->assertOk()
            ->assertSee('href="/resep/'.$resep->id_resep.'"', false);

        $this->actingAs($dokter)->get('/resep/'.$resep->id_resep.'/cetak?kembali=https://evil.example')
            ->assertOk()
            ->assertDontSee('evil.example')
            ->assertSee('href="/resep/'.$resep->id_resep.'"', false);
    }

    public function test_tab_resep_pemeriksaan_menampilkan_katalog_dan_empty_state(): void
    {
        $dokter = $this->dokterAkun();
        $kunjungan = $this->kunjunganAktif();

        Obat::factory()->create([
            'nama_obat' => 'Paracetamol',
            'status_aktif' => true,
        ]);

        $this->actingAs($dokter)->get("/pemeriksaan/{$kunjungan->id_kunjungan}")
            ->assertOk()
            ->assertSee('Katalog obat')
            ->assertSee('Pilih obat dari katalog di samping untuk menambahkan ke resep.')
            ->assertSee('Tambah baris obat')
            ->assertSee('Paracetamol')
            ->assertSee('data-tambah-obat', false)
            ->assertSee('data-katalog-cari', false);
    }

    public function test_resepsionis_tidak_dapat_mengakses_rekam_medis(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $dokter = $this->dokterAkun();
        $kunjungan = $this->kunjunganAktif();

        $rekamMedis = RekamMedis::query()->create([
            'id_kunjungan' => $kunjungan->id_kunjungan,
            'id_dokter' => $dokter->dokter?->id_dokter,
            'hasil_pemeriksaan' => 'Rahasia klinis',
            'status_rekam_medis' => 'draf',
        ]);

        $this->actingAs($resepsionis)->get("/rekam-medis/{$rekamMedis->id_rekam_medis}")->assertForbidden();
    }

    public function test_draf_resep_tidak_mengirim_notifikasi(): void
    {
        $dokter = $this->dokterAkun();
        $this->buatPengguna(['resepsionis']);
        $kunjungan = $this->kunjunganAktif();
        $obat = Obat::factory()->create();

        $this->actingAs($dokter)->post("/kunjungan/{$kunjungan->id_kunjungan}/resep", [
            'rincian' => [[
                'id_obat' => $obat->id_obat,
                'dosis' => '1 x 500 mg',
                'jumlah_diresepkan' => 10,
            ]],
        ])->assertRedirect();

        $this->assertDatabaseCount('notifikasi', 0);
    }

    public function test_finalisasi_resep_mengirim_notifikasi_ke_resepsionis(): void
    {
        $dokter = $this->dokterAkun();
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $kunjungan = $this->kunjunganAktif();
        $obat = Obat::factory()->create();

        $resep = Resep::query()->create([
            'id_kunjungan' => $kunjungan->id_kunjungan,
            'id_dokter' => $dokter->dokter?->id_dokter,
            'nomor_resep' => 'R-TEST-0001',
            'status_resep' => 'draf',
        ]);
        $resep->rincianResep()->create([
            'id_obat' => $obat->id_obat,
            'nama_obat_saat_diresepkan' => $obat->nama_obat,
            'jumlah_diresepkan' => 10,
        ]);

        $this->actingAs($dokter)->post("/resep/{$resep->id_resep}/finalisasi")->assertRedirect();

        $this->assertSame('difinalisasi', $resep->fresh()->status_resep->value);
        $this->assertDatabaseHas('notifikasi', [
            'id_pengguna_penerima' => $resepsionis->id_pengguna,
            'jenis_notifikasi' => 'resep_difinalisasi',
        ]);
        $this->assertDatabaseHas('pemenuhan_resep', ['id_resep' => $resep->id_resep, 'status_pemenuhan' => 'menunggu']);
    }

    public function test_resepsionis_tidak_dapat_mengubah_resep(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $dokter = $this->dokterAkun();
        $kunjungan = $this->kunjunganAktif();
        $obat = Obat::factory()->create();

        $resep = Resep::query()->create([
            'id_kunjungan' => $kunjungan->id_kunjungan,
            'id_dokter' => $dokter->dokter?->id_dokter,
            'nomor_resep' => 'R-TEST-0002',
            'status_resep' => 'draf',
        ]);

        $this->actingAs($resepsionis)->post("/resep/{$resep->id_resep}/finalisasi")->assertForbidden();
        $this->assertSame('draf', $resep->fresh()->status_resep->value);
    }

    public function test_form_pemeriksaan_hanya_menampilkan_empat_tanda_vital_utama(): void
    {
        $dokter = $this->dokterAkun();
        $kunjungan = $this->kunjunganAktif();

        $this->actingAs($dokter)->get("/pemeriksaan/{$kunjungan->id_kunjungan}")
            ->assertOk()
            ->assertSee('Tekanan darah')
            ->assertSee('Suhu tubuh')
            ->assertSee('Berat badan')
            ->assertSee('Tinggi badan')
            ->assertSee('mmHg')
            ->assertSee('Panduan pengisian:')
            ->assertDontSee('name="tanda_vital[nadi]"', false)
            ->assertDontSee('name="tanda_vital[pernapasan]"', false)
            ->assertDontSee('name="tanda_vital[saturasi]"', false);
    }

    public function test_validasi_tanda_vital_menolak_format_dan_rentang_tidak_valid(): void
    {
        $dokter = $this->dokterAkun();
        $kunjungan = $this->kunjunganAktif();

        $this->actingAs($dokter)
            ->from("/pemeriksaan/{$kunjungan->id_kunjungan}")
            ->post("/kunjungan/{$kunjungan->id_kunjungan}/rekam-medis", [
                'konteks' => 'pemeriksaan',
                'hasil_pemeriksaan' => 'Pasien mengeluh pusing.',
                'tanda_vital' => [
                    'tekanan_darah' => 'seratus-dua-puluh',
                    'suhu' => '99',
                    'berat_badan' => '0',
                    'tinggi_badan' => '500',
                ],
            ])
            ->assertRedirect("/pemeriksaan/{$kunjungan->id_kunjungan}")
            ->assertSessionHasErrors([
                'tanda_vital.tekanan_darah' => 'Format tekanan darah harus sistolik/diastolik, contoh: 120/80.',
                'tanda_vital.suhu' => 'Suhu tubuh harus berada di antara 30 hingga 45 °C.',
                'tanda_vital.berat_badan' => 'Berat badan harus berada di antara 1 hingga 300 kg.',
                'tanda_vital.tinggi_badan' => 'Tinggi badan harus berada di antara 30 hingga 250 cm.',
            ]);

        $this->assertDatabaseCount('rekam_medis', 0);
    }

    public function test_simpan_empat_tanda_vital_valid_mengabaikan_field_lama_dan_tampil_di_riwayat(): void
    {
        $dokter = $this->dokterAkun();
        $pasien = Pasien::factory()->create();

        $kunjunganPertama = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today()->subDay(),
            'nomor_antrean' => 1,
            'status_kunjungan' => 'sedang_konsultasi',
        ]);

        $this->actingAs($dokter)->post("/kunjungan/{$kunjunganPertama->id_kunjungan}/rekam-medis", [
            'konteks' => 'pemeriksaan',
            'hasil_pemeriksaan' => 'Kondisi stabil, tidak ada demam.',
            'rencana_terapi' => 'Istirahat cukup dan minum air hangat.',
            'tanda_vital' => [
                'tekanan_darah' => '120 / 80',
                'suhu' => '36.5',
                'berat_badan' => '60',
                'tinggi_badan' => '165',
                'nadi' => '80',
                'pernapasan' => '18',
                'saturasi' => '99',
            ],
            // Baris kosong bawaan repeater tidak boleh memicu error validasi.
            'diagnosa' => [['nama_diagnosa' => '', 'jenis_diagnosa' => 'utama', 'kode_diagnosa' => '', 'catatan_diagnosa' => '']],
            'tindakan' => [['nama_tindakan' => '', 'catatan_tindakan' => '']],
        ])->assertRedirect(route('pemeriksaan.show', $kunjunganPertama));

        $rm = RekamMedis::query()->where('id_kunjungan', $kunjunganPertama->id_kunjungan)->firstOrFail();

        $this->assertSame([
            'tekanan_darah' => '120/80',
            'suhu' => '36.5',
            'berat_badan' => '60',
            'tinggi_badan' => '165',
        ], $rm->tanda_vital);

        // Detail rekam medis tampil rapi hanya 4 tanda vital aktif tanpa Nadi/Pernapasan/Saturasi.
        $this->actingAs($dokter)->get("/rekam-medis/{$rm->id_rekam_medis}")
            ->assertOk()
            ->assertSee('Tekanan darah')
            ->assertSee('120/80')
            ->assertSee('36.5')
            ->assertSee('60')
            ->assertSee('165')
            ->assertDontSee('Nadi')
            ->assertDontSee('Laju napas')
            ->assertDontSee('Saturasi O₂');

        // Kunjungan berikutnya menampilkan riwayat medis tanpa error.
        $kunjunganKedua = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 2,
            'status_kunjungan' => 'sedang_konsultasi',
        ]);

        $this->actingAs($dokter)->get("/pemeriksaan/{$kunjunganKedua->id_kunjungan}")
            ->assertOk()
            ->assertSee('Riwayat pemeriksaan sebelumnya')
            ->assertSee('Panduan pengisian resep:')
            ->assertSee(route('rekam-medis.show', $rm), false);
    }

    public function test_halaman_pemeriksaan_dan_edit_rme_resep_menampilkan_kunci_draf_dan_validasi(): void
    {
        $dokter = $this->dokterAkun();
        $kunjungan = $this->kunjunganAktif();
        $obat = Obat::factory()->create(['status_aktif' => true]);

        $this->actingAs($dokter)->get("/pemeriksaan/{$kunjungan->id_kunjungan}")
            ->assertOk()
            ->assertSee("data-draft-key=\"klinik_draft_rme_{$kunjungan->id_kunjungan}\"", false)
            ->assertSee("data-draft-key=\"klinik_draft_resep_{$kunjungan->id_kunjungan}\"", false)
            ->assertSee('data-rme-cek="vital"', false)
            ->assertSee('data-rme-cek="hasil"', false)
            ->assertSee('data-rme-cek="diagnosa"', false)
            ->assertSee('data-rme-cek="terapi"', false)
            ->assertDontSee('data-rme-cek="tindakan"', false)
            ->assertDontSee('data-rme-cek="catatan_klinis"', false)
            ->assertSee('data-diagnosa-error', false)
            ->assertSee('data-tindakan-error', false)
            ->assertSee('data-rme-teks-error="catatan_klinis"', false)
            ->assertSee('data-obat-combobox', false)
            ->assertSee('data-obat-trigger', false)
            ->assertSee('data-obat-cari', false)
            ->assertSee('Simpan Draf')
            ->assertSee('Pulihkan Draf')
            ->assertSee('Minimal 1 obat');

        $rm = RekamMedis::query()->create([
            'id_kunjungan' => $kunjungan->id_kunjungan,
            'id_dokter' => $dokter->dokter?->id_dokter,
            'hasil_pemeriksaan' => 'Pemeriksaan awal',
            'status_rekam_medis' => 'draf',
        ]);

        $resep = Resep::query()->create([
            'id_kunjungan' => $kunjungan->id_kunjungan,
            'id_dokter' => $dokter->dokter?->id_dokter,
            'nomor_resep' => 'R-DRAFT-0001',
            'status_resep' => 'draf',
        ]);
        $resep->rincianResep()->create([
            'id_obat' => $obat->id_obat,
            'nama_obat_saat_diresepkan' => $obat->nama_obat,
            'jumlah_diresepkan' => 5,
        ]);

        $this->actingAs($dokter)->get("/rekam-medis/{$rm->id_rekam_medis}/edit")
            ->assertOk()
            ->assertSee("data-draft-key=\"klinik_draft_rme_{$kunjungan->id_kunjungan}\"", false);

        $this->actingAs($dokter)->get("/resep/{$resep->id_resep}/edit")
            ->assertOk()
            ->assertSee("data-draft-key=\"klinik_draft_resep_{$kunjungan->id_kunjungan}\"", false);
    }

    public function test_validasi_form_resep_menampilkan_pesan_indonesia_yang_jelas(): void
    {
        $dokter = $this->dokterAkun();
        $kunjungan = $this->kunjunganAktif();

        $this->actingAs($dokter)
            ->from("/pemeriksaan/{$kunjungan->id_kunjungan}")
            ->post("/kunjungan/{$kunjungan->id_kunjungan}/resep", [
                'konteks' => 'pemeriksaan',
                'rincian' => [],
            ])
            ->assertRedirect("/pemeriksaan/{$kunjungan->id_kunjungan}")
            ->assertSessionHasErrors([
                'rincian' => 'Tambahkan minimal 1 obat sebelum menyimpan resep.',
            ]);

        $this->actingAs($dokter)
            ->from("/pemeriksaan/{$kunjungan->id_kunjungan}")
            ->post("/kunjungan/{$kunjungan->id_kunjungan}/resep", [
                'konteks' => 'pemeriksaan',
                'rincian' => [
                    ['id_obat' => '', 'jumlah_diresepkan' => 0, 'lama_penggunaan_hari' => 0],
                ],
            ])
            ->assertRedirect("/pemeriksaan/{$kunjungan->id_kunjungan}")
            ->assertSessionHasErrors([
                'rincian.0.id_obat' => 'Obat wajib dipilih pada setiap baris resep.',
                'rincian.0.jumlah_diresepkan' => 'Jumlah obat minimal 1.',
                'rincian.0.lama_penggunaan_hari' => 'Lama penggunaan minimal 1 hari.',
            ]);
    }
}
