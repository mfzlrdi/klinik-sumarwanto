<?php

namespace Tests\Feature;

use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\Notifikasi;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\PemenuhanResep;
use App\Models\RekamMedis;
use App\Models\Resep;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class SidebarTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    public function test_halaman_pendaftaran_hanya_mengaktifkan_menu_pendaftaran(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        $html = $this->actingAs($admin)->get('/kunjungan/buat')->assertOk()->getContent();

        $this->assertSame(1, $this->jumlahMenuAktif($html), 'Hanya satu menu yang boleh aktif di halaman pendaftaran.');
        $this->assertStringContainsString('title="Pendaftaran"', $html);
        $this->assertStringContainsString('title="Antrean &amp; Kunjungan"', $html);
    }

    public function test_halaman_antrean_hanya_mengaktifkan_menu_antrean(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        $html = $this->actingAs($admin)->get('/kunjungan')->assertOk()->getContent();

        $this->assertSame(1, $this->jumlahMenuAktif($html), 'Hanya satu menu yang boleh aktif di halaman antrean.');
    }

    public function test_halaman_dashboard_hanya_mengaktifkan_menu_dashboard(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        $html = $this->actingAs($admin)->get('/dashboard')->assertOk()->getContent();

        $this->assertSame(1, $this->jumlahMenuAktif($html));
    }

    public function test_layout_menyediakan_wadah_navigasi_klien_dan_penanda_menu(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        $html = $this->actingAs($admin)->get('/dashboard')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'data-halaman'), 'Hanya boleh ada satu wadah konten yang diganti navigasi klien.');
        $this->assertSame(1, substr_count($html, 'data-skrip-halaman'), 'Skrip halaman hanya boleh dirender satu kali.');
        $this->assertStringContainsString('data-sidebar-panel', $html);
        $this->assertStringContainsString('data-sidebar-toggle', $html);
        $this->assertStringContainsString('data-menu-aktif="/dashboard"', $html);
        $this->assertStringContainsString('logo-anim-', $html);
        $this->assertSame(1, substr_count($html, 'data-aktif="1"'), 'Hanya satu menu yang ditandai aktif.');
    }

    public function test_halaman_detail_mengaktifkan_menu_induknya(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        $html = $this->actingAs($admin)->get('/obat/buat')->assertOk()->getContent();

        $this->assertSame(1, $this->jumlahMenuAktif($html));
        $this->assertMatchesRegularExpression('/data-aktif="1"[^>]*aria-current="page"/', $html);
    }

    private function jumlahMenuAktif(string $html): int
    {
        $awal = strpos($html, '<aside id="sidebar"');
        $akhir = $awal === false ? false : strpos($html, '</aside>', $awal);

        if ($awal === false || $akhir === false) {
            return 0;
        }

        return substr_count(substr($html, $awal, $akhir - $awal), 'aria-current="page"');
    }

    public function test_grup_sidebar_collapsible_memiliki_atribut_aria_dan_footer_keluar_tetap_statis(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        $html = $this->actingAs($admin)->get('/dashboard')->assertOk()->getContent();

        foreach (['menu-utama', 'layanan', 'administrasi', 'akun'] as $slug) {
            $this->assertStringContainsString("data-sidebar-group=\"{$slug}\"", $html);
            $this->assertStringContainsString("aria-controls=\"sidebar-grup-{$slug}\"", $html);
            $this->assertStringContainsString("id=\"sidebar-grup-{$slug}\"", $html);
            $this->assertStringContainsString("data-sidebar-group-badge=\"{$slug}\"", $html);
        }

        $this->assertStringContainsString('aria-expanded="true"', $html);
        $this->assertStringContainsString('klinik_sidebar_groups_v1', $html);

        // Footer tombol Keluar tetap berada di luar <nav> agar tidak ikut terlipat.
        $posisiAkhirNav = strpos($html, '</nav>');
        $posisiFooter = strpos($html, 'class="sidebar-footer"');
        $this->assertNotFalse($posisiAkhirNav);
        $this->assertNotFalse($posisiFooter);
        $this->assertGreaterThan($posisiAkhirNav, $posisiFooter);
    }

    public function test_hitungan_lima_badge_sidebar_akurat_sesuai_aturan_klinis(): void
    {
        $admin = $this->buatPengguna(['administrator', 'dokter']);
        $penggunaLain = $this->buatPengguna(['resepsionis']);
        $dokter = Dokter::query()->create(['id_pengguna' => $admin->id_pengguna, 'status_aktif' => true]);
        $pasien = Pasien::factory()->create();

        // 1. Antrean & Kunjungan: hanya hari ini + status menunggu/dipanggil/sedang_konsultasi -> target = 3
        $kMenunggu = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'id_dokter' => $dokter->id_dokter,
            'tanggal_kunjungan' => today()->toDateString(),
            'nomor_antrean' => 1,
            'status_kunjungan' => 'menunggu',
        ]);
        $kDipanggil = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'id_dokter' => $dokter->id_dokter,
            'tanggal_kunjungan' => today()->toDateString(),
            'nomor_antrean' => 2,
            'status_kunjungan' => 'dipanggil',
        ]);
        $kKonsultasi = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'id_dokter' => $dokter->id_dokter,
            'tanggal_kunjungan' => today()->toDateString(),
            'nomor_antrean' => 3,
            'status_kunjungan' => 'sedang_konsultasi',
        ]);
        $kSelesai = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'id_dokter' => $dokter->id_dokter,
            'tanggal_kunjungan' => today()->toDateString(),
            'nomor_antrean' => 4,
            'status_kunjungan' => 'selesai',
        ]);
        Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'id_dokter' => $dokter->id_dokter,
            'tanggal_kunjungan' => today()->toDateString(),
            'nomor_antrean' => 5,
            'status_kunjungan' => 'dibatalkan',
        ]);
        Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'id_dokter' => $dokter->id_dokter,
            'tanggal_kunjungan' => today()->subDay()->toDateString(),
            'nomor_antrean' => 1,
            'status_kunjungan' => 'menunggu',
        ]);

        // 2. Resep draf -> target = 2 (difinalisasi & dibatalkan tidak dihitung)
        $buatResep = function (Kunjungan $k, string $nomor, string $status) use ($dokter): Resep {
            $rm = RekamMedis::query()->firstOrCreate(
                ['id_kunjungan' => $k->id_kunjungan],
                ['id_dokter' => $dokter->id_dokter, 'hasil_pemeriksaan' => 'Stabil', 'status_rekam_medis' => 'draf'],
            );

            return Resep::query()->create([
                'id_kunjungan' => $k->id_kunjungan,
                'id_rekam_medis' => $rm->id_rekam_medis,
                'id_dokter' => $dokter->id_dokter,
                'nomor_resep' => $nomor,
                'status_resep' => $status,
            ]);
        };

        $buatResep($kMenunggu, 'RSP-DRAF-1', 'draf');
        $buatResep($kDipanggil, 'RSP-DRAF-2', 'draf');
        $rFinal1 = $buatResep($kKonsultasi, 'RSP-FIN-1', 'difinalisasi');
        $rFinal2 = $buatResep($kSelesai, 'RSP-FIN-2', 'difinalisasi');
        $rFinal3 = $buatResep($kSelesai, 'RSP-FIN-3', 'difinalisasi');
        $rFinal4 = $buatResep($kSelesai, 'RSP-FIN-4', 'difinalisasi');
        $rFinal5 = $buatResep($kSelesai, 'RSP-FIN-5', 'difinalisasi');
        $buatResep($kSelesai, 'RSP-BATAL-1', 'dibatalkan');

        // 3. Tindak Lanjut Obat: menunggu/sedang_diproses/siap_diserahkan -> target = 3
        PemenuhanResep::query()->create(['id_resep' => $rFinal1->id_resep, 'status_pemenuhan' => 'menunggu']);
        PemenuhanResep::query()->create(['id_resep' => $rFinal2->id_resep, 'status_pemenuhan' => 'sedang_diproses']);
        PemenuhanResep::query()->create(['id_resep' => $rFinal3->id_resep, 'status_pemenuhan' => 'siap_diserahkan']);
        PemenuhanResep::query()->create(['id_resep' => $rFinal4->id_resep, 'status_pemenuhan' => 'selesai_diserahkan']);
        PemenuhanResep::query()->create(['id_resep' => $rFinal5->id_resep, 'status_pemenuhan' => 'dirujuk_ke_apotek_luar']);

        // 4. Katalog Obat: status_aktif = true dan stok <= stok_minimum -> target = 2
        Obat::factory()->create(['status_aktif' => true, 'stok' => 5, 'stok_minimum' => 10]);
        Obat::factory()->create(['status_aktif' => true, 'stok' => 0, 'stok_minimum' => 5]);
        Obat::factory()->create(['status_aktif' => true, 'stok' => 25, 'stok_minimum' => 10]);
        Obat::factory()->create(['status_aktif' => false, 'stok' => 0, 'stok_minimum' => 10]);

        // 5. Riwayat Notifikasi: belum dibaca milik pengguna aktif saja -> target = 2
        Notifikasi::query()->create([
            'id_pengguna_penerima' => $admin->id_pengguna,
            'jenis_notifikasi' => 'kunjungan_baru',
            'judul_notifikasi' => 'Unread 1',
            'pesan_notifikasi' => 'Pesan 1',
        ]);
        Notifikasi::query()->create([
            'id_pengguna_penerima' => $admin->id_pengguna,
            'jenis_notifikasi' => 'stok_obat_menipis',
            'judul_notifikasi' => 'Unread 2',
            'pesan_notifikasi' => 'Pesan 2',
        ]);
        Notifikasi::query()->create([
            'id_pengguna_penerima' => $admin->id_pengguna,
            'jenis_notifikasi' => 'kunjungan_baru',
            'judul_notifikasi' => 'Sudah dibaca',
            'pesan_notifikasi' => 'Pesan 3',
            'dibaca_pada' => now(),
        ]);
        Notifikasi::query()->create([
            'id_pengguna_penerima' => $penggunaLain->id_pengguna,
            'jenis_notifikasi' => 'kunjungan_baru',
            'judul_notifikasi' => 'Milik orang lain',
            'pesan_notifikasi' => 'Pesan 4',
        ]);

        $html = $this->actingAs($admin)->get('/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('data-sidebar-badge="antrean_kunjungan"', $html);
        $this->assertStringContainsString('title="3 antrean aktif hari ini"', $html);
        $this->assertStringContainsString('data-sidebar-badge="tindak_lanjut_obat"', $html);
        $this->assertStringContainsString('title="3 resep perlu tindak lanjut"', $html);
        $this->assertStringContainsString('data-sidebar-badge="resep"', $html);
        $this->assertStringContainsString('title="2 resep draf belum difinalisasi"', $html);
        $this->assertStringContainsString('data-sidebar-badge="katalog_obat"', $html);
        $this->assertStringContainsString('title="2 obat stok menipis/habis"', $html);
        $this->assertStringContainsString('data-sidebar-badge="riwayat_notifikasi"', $html);
        $this->assertStringContainsString('title="2 notifikasi belum dibaca"', $html);

        // Ringkasan grup Layanan = 3 + 3 + 2 = 8, Administrasi = 2, Akun = 2
        $this->assertStringContainsString('title="8 item aktif pada Layanan"', $html);
        $this->assertStringContainsString('title="2 item aktif pada Administrasi"', $html);
        $this->assertStringContainsString('title="2 item aktif pada Akun"', $html);

        // Endpoint polling /notifikasi/terbaru mengembalikan sidebar_badges yang identik.
        $this->actingAs($admin)->getJson('/notifikasi/terbaru')
            ->assertOk()
            ->assertJsonPath('unread_count', 2)
            ->assertJsonPath('sidebar_badges', [
                'antrean_kunjungan' => 3,
                'tindak_lanjut_obat' => 3,
                'resep' => 2,
                'katalog_obat' => 2,
                'riwayat_notifikasi' => 2,
            ]);
    }

    public function test_badge_nol_disembunyikan_dan_lebih_dari_99_tampil_99_plus(): void
    {
        $dokter = $this->buatPengguna(['dokter']);

        // Saat 0: seluruh badge memakai class hidden.
        $htmlKosong = $this->actingAs($dokter)->get('/dashboard')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/data-sidebar-badge="antrean_kunjungan"[^>]*class="[^"]*hidden[^"]*"/', $htmlKosong);
        $this->assertMatchesRegularExpression('/data-sidebar-badge="riwayat_notifikasi"[^>]*class="[^"]*hidden[^"]*"/', $htmlKosong);

        // Buat 105 notifikasi unread -> badge tampil 99+ dengan title angka lengkap.
        $baris = [];
        $sekarang = now();
        for ($i = 1; $i <= 105; $i++) {
            $baris[] = [
                'id_notifikasi' => (string) Str::uuid(),
                'id_pengguna_penerima' => $dokter->id_pengguna,
                'jenis_notifikasi' => 'kunjungan_baru',
                'judul_notifikasi' => 'Notif '.$i,
                'pesan_notifikasi' => 'Pesan '.$i,
                'dibuat_pada' => $sekarang,
            ];
        }
        Notifikasi::query()->insert($baris);

        $htmlBanyak = $this->actingAs($dokter)->get('/dashboard')->assertOk()->getContent();
        $this->assertStringContainsString('title="105 notifikasi belum dibaca"', $htmlBanyak);
        $this->assertMatchesRegularExpression('/data-sidebar-badge="riwayat_notifikasi"[^>]*><span[^>]*>99\+<\/span><\/span>/', $htmlBanyak);
    }

    public function test_sidebar_badges_dibatasi_hanya_sesuai_peran_pengguna(): void
    {
        $dokter = $this->buatPengguna(['dokter']);
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $admin = $this->buatPengguna(['administrator']);

        $jsonDokter = $this->actingAs($dokter)->getJson('/notifikasi/terbaru')->assertOk()->json('sidebar_badges');
        $this->assertSame(['antrean_kunjungan', 'resep', 'riwayat_notifikasi'], array_keys($jsonDokter));

        $jsonResepsionis = $this->actingAs($resepsionis)->getJson('/notifikasi/terbaru')->assertOk()->json('sidebar_badges');
        $this->assertSame(['antrean_kunjungan', 'tindak_lanjut_obat', 'riwayat_notifikasi'], array_keys($jsonResepsionis));

        $jsonAdmin = $this->actingAs($admin)->getJson('/notifikasi/terbaru')->assertOk()->json('sidebar_badges');
        $this->assertSame(['antrean_kunjungan', 'tindak_lanjut_obat', 'resep', 'katalog_obat', 'riwayat_notifikasi'], array_keys($jsonAdmin));
    }
}
