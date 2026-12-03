<?php

namespace Tests\Feature;

use App\Enums\JenisAktivitas;
use App\Enums\StatusKunjungan;
use App\Enums\StatusRekamMedis;
use App\Enums\StatusResep;
use App\Models\CatatanAktivitas;
use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\PemenuhanResep;
use App\Models\RekamMedis;
use App\Models\Resep;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class FilterSearchTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    public function test_seluruh_halaman_daftar_memakai_komponen_filter_search_dan_merespons_fragmen_ajax(): void
    {
        $admin = $this->buatPengguna(['administrator', 'dokter', 'resepsionis'], ['nama_lengkap' => 'dr. Sumarwanto']);
        Dokter::query()->create([
            'id_pengguna' => $admin->id_pengguna,
            'nomor_sip' => 'SIP-ADMIN-01',
            'status_aktif' => true,
        ]);

        $pasien = Pasien::factory()->create(['nama_lengkap' => 'Siti Nurlaila']);
        $kunjungan = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 1,
            'status_kunjungan' => StatusKunjungan::Menunggu,
        ]);
        $rekamMedis = RekamMedis::query()->create([
            'id_kunjungan' => $kunjungan->id_kunjungan,
            'hasil_pemeriksaan' => 'Stabil',
            'status_rekam_medis' => StatusRekamMedis::Difinalisasi,
        ]);
        $resep = Resep::query()->create([
            'id_kunjungan' => $kunjungan->id_kunjungan,
            'id_rekam_medis' => $rekamMedis->id_rekam_medis,
            'nomor_resep' => 'RSP-0001',
            'status_resep' => StatusResep::Difinalisasi,
        ]);
        PemenuhanResep::query()->create([
            'id_resep' => $resep->id_resep,
            'status_pemenuhan' => 'menunggu',
        ]);
        Obat::factory()->create(['nama_obat' => 'Amoxicillin']);

        // Pendaftaran kunjungan (/kunjungan/buat) tetap memiliki input primary + topbar global mod+k.
        $this->actingAs($admin)->get('/kunjungan/buat')
            ->assertOk()
            ->assertSee('data-filter-search-global', false)
            ->assertSee('data-filter-shortcut="mod+k"', false)
            ->assertSee('data-filter-search-primary-input', false);

        $halamanFilter = [
            '/pasien',
            '/kunjungan',
            '/obat',
            '/resep',
            '/pemenuhan',
            '/pengguna',
            '/dokter',
            '/catatan-aktivitas',
        ];

        foreach ($halamanFilter as $url) {
            // 1. Render halaman penuh memakai komponen x-filter-search standar.
            $this->actingAs($admin)->get($url)
                ->assertOk()
                ->assertSee('data-filter-search-global', false)
                ->assertSee('data-filter-search-root', false)
                ->assertSee('data-filter-search-primary', false)
                ->assertSee('data-filter-shortcut="/"', false)
                ->assertSee('data-filter-search-clear', false)
                ->assertSee('data-filter-results', false);

            // 2. Permintaan live filter (X-Filter-Search: 1) hanya mengembalikan fragmen HTML tanpa layout shell.
            $this->actingAs($admin)
                ->get($url.'?cari=zzztidakada&q=zzztidakada', [
                    'X-Requested-With' => 'XMLHttpRequest',
                    'X-Filter-Search' => '1',
                ])
                ->assertOk()
                ->assertSee('data-filter-results', false)
                ->assertSee('Reset pencarian')
                ->assertDontSee('<!DOCTYPE html>', false)
                ->assertDontSee('id="sidebar"', false);
        }

        // 3. Permintaan X-Filter-Search ke rute lain tidak mencemari stack breadcrumb halaman terakhir.
        $this->actingAs($admin)->get('/pasien')->assertOk();
        $this->actingAs($admin)
            ->get('/obat?cari=Paracetamol', [
                'X-Requested-With' => 'XMLHttpRequest',
                'X-Filter-Search' => '1',
            ])
            ->assertOk();

        $jejak = session('riwayat_breadcrumb', []);
        $labelTersimpan = array_column($jejak, 'label');
        $this->assertContains('Data Pasien', $labelTersimpan);
        $this->assertNotContains('Katalog Obat', $labelTersimpan);
    }

    public function test_pencarian_lintas_modul_dan_filter_pendamping_bekerja_akurat(): void
    {
        $admin = $this->buatPengguna(['administrator', 'dokter', 'resepsionis'], ['nama_lengkap' => 'dr. Sumarwanto', 'alamat_email' => 'sumarwanto@klinik.test']);
        $stafSiti = $this->buatPengguna(['resepsionis'], ['nama_lengkap' => 'Siti Aminah', 'alamat_email' => 'siti@klinik.test']);

        $dokterUtama = Dokter::query()->create([
            'id_pengguna' => $admin->id_pengguna,
            'nomor_sip' => 'SIP-998877',
            'nomor_telepon_profesional' => '081200011122',
            'status_aktif' => true,
        ]);

        $akunDokterKedua = $this->buatPengguna(['dokter'], ['nama_lengkap' => 'dr. Maya Kusuma', 'alamat_email' => 'maya@klinik.test']);
        $dokterKedua = Dokter::query()->create([
            'id_pengguna' => $akunDokterKedua->id_pengguna,
            'nomor_sip' => 'SIP-554433',
            'nomor_telepon_profesional' => '081399988877',
            'status_aktif' => true,
        ]);

        $pasienAndi = Pasien::factory()->create(['nama_lengkap' => 'Andi Wijaya', 'nomor_rekam_medis' => 'RM-202600011']);
        $pasienBudi = Pasien::factory()->create(['nama_lengkap' => 'Budi Hartono', 'nomor_rekam_medis' => 'RM-202600022']);

        $kAndi = Kunjungan::query()->create([
            'id_pasien' => $pasienAndi->id_pasien,
            'id_dokter' => $dokterUtama->id_dokter,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 1,
            'keluhan_awal' => 'Demam tinggi',
            'status_kunjungan' => StatusKunjungan::Menunggu,
        ]);
        $kBudi = Kunjungan::query()->create([
            'id_pasien' => $pasienBudi->id_pasien,
            'id_dokter' => $dokterKedua->id_dokter,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 2,
            'keluhan_awal' => 'Pusing ringan',
            'status_kunjungan' => StatusKunjungan::Selesai,
        ]);

        $rmAndi = RekamMedis::query()->create(['id_kunjungan' => $kAndi->id_kunjungan, 'hasil_pemeriksaan' => 'Demam', 'status_rekam_medis' => StatusRekamMedis::Difinalisasi]);
        $rmBudi = RekamMedis::query()->create(['id_kunjungan' => $kBudi->id_kunjungan, 'hasil_pemeriksaan' => 'Ringan', 'status_rekam_medis' => StatusRekamMedis::Difinalisasi]);

        $resepAndi = Resep::query()->create([
            'id_kunjungan' => $kAndi->id_kunjungan,
            'id_rekam_medis' => $rmAndi->id_rekam_medis,
            'id_dokter' => $dokterUtama->id_dokter,
            'nomor_resep' => 'RSP-ANDI-01',
            'status_resep' => StatusResep::Difinalisasi,
        ]);
        $resepBudi = Resep::query()->create([
            'id_kunjungan' => $kBudi->id_kunjungan,
            'id_rekam_medis' => $rmBudi->id_rekam_medis,
            'id_dokter' => $dokterKedua->id_dokter,
            'nomor_resep' => 'RSP-BUDI-02',
            'status_resep' => StatusResep::Draf,
        ]);

        $resepBudiFinal = Resep::query()->create([
            'id_kunjungan' => $kBudi->id_kunjungan,
            'id_rekam_medis' => $rmBudi->id_rekam_medis,
            'id_dokter' => $dokterKedua->id_dokter,
            'nomor_resep' => 'RSP-BUDI-99',
            'status_resep' => StatusResep::Difinalisasi,
        ]);

        PemenuhanResep::query()->create(['id_resep' => $resepAndi->id_resep, 'status_pemenuhan' => 'menunggu']);
        PemenuhanResep::query()->create(['id_resep' => $resepBudiFinal->id_resep, 'status_pemenuhan' => 'sedang_diproses']);

        CatatanAktivitas::query()->create([
            'id_pengguna' => $admin->id_pengguna,
            'jenis_aktivitas' => JenisAktivitas::Buat,
            'nama_entitas' => 'resep',
            'id_data_terkait' => $resepAndi->id_resep,
            'deskripsi_aktivitas' => 'Membuat resep untuk Andi Wijaya',
            'dibuat_pada' => now(),
        ]);

        // Kunjungan: cari nomor antrean (A-002) & filter status.
        $this->actingAs($admin)->get('/kunjungan?cari=A-002&tanggal='.today()->format('Y-m-d'))
            ->assertOk()
            ->assertSee('Budi Hartono')
            ->assertDontSee('Andi Wijaya');

        $this->actingAs($admin)->get('/kunjungan?cari=Andi&status=menunggu&tanggal='.today()->format('Y-m-d'))
            ->assertOk()
            ->assertSee('Andi Wijaya')
            ->assertDontSee('Budi Hartono');

        // Resep: cari nomor resep / nama dokter + status.
        $this->actingAs($admin)->get('/resep?cari=Maya')
            ->assertOk()
            ->assertSee('RSP-BUDI-02')
            ->assertDontSee('RSP-ANDI-01');

        $this->actingAs($admin)->get('/resep?cari=Budi&status=draf')
            ->assertOk()
            ->assertSee('RSP-BUDI-02')
            ->assertDontSee('RSP-BUDI-99');

        // Pemenuhan resep: cari nomor resep & filter status.
        $this->actingAs($admin)->get('/pemenuhan?cari=RSP-BUDI-99&status=sedang_diproses')
            ->assertOk()
            ->assertSee('RSP-BUDI-99')
            ->assertDontSee('RSP-ANDI-01');

        // Pengguna: cari email / peran.
        $this->actingAs($admin)->get('/pengguna?cari=siti@klinik.test')
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertDontSee('Maya Kusuma');

        // Dokter: cari berdasarkan No. SIP.
        $this->actingAs($admin)->get('/dokter?cari=SIP-554433')
            ->assertOk()
            ->assertSee('dr. Maya Kusuma')
            ->assertDontSee('SIP-998877');

        // Catatan aktivitas: fragmen X-Filter-Search mempertahankan drawer detail pada baris dan tidak menyertakan modal drawer.
        $this->actingAs($admin)
            ->get('/catatan-aktivitas?q=Andi', [
                'X-Requested-With' => 'XMLHttpRequest',
                'X-Filter-Search' => '1',
            ])
            ->assertOk()
            ->assertSee('data-audit-detail', false)
            ->assertDontSee('data-audit-drawer', false);
    }
}
