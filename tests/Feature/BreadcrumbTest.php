<?php

namespace Tests\Feature;

use App\Models\Kunjungan;
use App\Models\Pasien;
use App\Services\LayananBreadcrumb;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class BreadcrumbTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    public function test_navigasi_berurutan_lintas_menu_merekam_jejak_dan_sinkron_tombol_kembali(): void
    {
        $admin = $this->buatPengguna(['administrator', 'dokter']);
        $pasien = Pasien::factory()->create(['nama_lengkap' => 'Budi Santoso']);
        $kunjungan = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 7,
            'status_kunjungan' => 'menunggu',
        ]);

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertDontSee('data-breadcrumb-kembali', false);

        $this->actingAs($admin)->get('/pasien')->assertOk();
        $this->actingAs($admin)->get('/kunjungan')->assertOk();

        $respons = $this->actingAs($admin)->get("/kunjungan/{$kunjungan->id_kunjungan}");

        $respons->assertOk()
            ->assertSeeInOrder([
                'Dashboard',
                'Data Pasien',
                'Antrean &amp; Kunjungan',
                'Detail Kunjungan A-007',
            ], false)
            ->assertSee('href="/kunjungan"', false)
            ->assertSee('data-breadcrumb-kembali', false)
            ->assertSee('aria-label="Kembali ke Antrean &amp; Kunjungan"', false)
            ->assertSee('aria-current="page"', false);

        $this->assertSame([
            ['label' => 'Dashboard', 'url' => '/dashboard'],
            ['label' => 'Data Pasien', 'url' => '/pasien'],
            ['label' => 'Antrean & Kunjungan', 'url' => '/kunjungan'],
            ['label' => 'Detail Kunjungan A-007', 'url' => "/kunjungan/{$kunjungan->id_kunjungan}"],
        ], session(LayananBreadcrumb::KUNCI_SESI));
    }

    public function test_klik_item_breadcrumb_di_tengah_memotong_trail_tanpa_duplikasi(): void
    {
        $admin = $this->buatPengguna(['administrator']);
        $pasien = Pasien::factory()->create(['nama_lengkap' => 'Siti Rahma']);
        $kunjungan = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 3,
            'status_kunjungan' => 'menunggu',
        ]);

        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/pasien')->assertOk();
        $this->actingAs($admin)->get('/kunjungan')->assertOk();
        $this->actingAs($admin)->get("/kunjungan/{$kunjungan->id_kunjungan}")->assertOk();

        // Kembali ke Data Pasien yang berada di tengah trail.
        $respons = $this->actingAs($admin)->get('/pasien');

        $respons->assertOk()
            ->assertSeeInOrder(['Dashboard', 'Data Pasien'])
            ->assertDontSee('Detail Kunjungan A-003')
            ->assertSee('aria-label="Kembali ke Dashboard"', false);

        $this->assertSame([
            ['label' => 'Dashboard', 'url' => '/dashboard'],
            ['label' => 'Data Pasien', 'url' => '/pasien'],
        ], session(LayananBreadcrumb::KUNCI_SESI));
    }

    public function test_refresh_halaman_dan_query_string_tidak_menduplikasi_breadcrumb(): void
    {
        $admin = $this->buatPengguna(['administrator']);
        $pasien = Pasien::factory()->create(['nama_lengkap' => 'Ahmad Fauzi']);

        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/pasien')->assertOk();
        $this->actingAs($admin)->get('/pasien')->assertOk();
        $this->actingAs($admin)->get('/pasien?cari=Ahmad')->assertOk();

        $this->assertSame([
            ['label' => 'Dashboard', 'url' => '/dashboard'],
            ['label' => 'Data Pasien', 'url' => '/pasien?cari=Ahmad'],
        ], session(LayananBreadcrumb::KUNCI_SESI));

        // Masuk ke detail pasien: tombol kembali mempertahankan query string pencarian.
        $this->actingAs($admin)->get("/pasien/{$pasien->id_pasien}")
            ->assertOk()
            ->assertSee('Detail Pasien: Ahmad Fauzi')
            ->assertSee('href="/pasien?cari=Ahmad"', false);
    }

    public function test_mengakses_dashboard_mereset_seluruh_trail(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        $this->actingAs($admin)->get('/pasien')->assertOk();
        $this->actingAs($admin)->get('/kunjungan')->assertOk();
        $this->actingAs($admin)->get('/pengaturan')->assertOk();

        $respons = $this->actingAs($admin)->get('/dashboard');

        $respons->assertOk()
            ->assertDontSee('data-breadcrumb-kembali', false)
            ->assertSee('data-breadcrumb-stack="[{&quot;label&quot;:&quot;Dashboard&quot;,&quot;url&quot;:&quot;/dashboard&quot;}]"', false);

        $this->assertSame([
            ['label' => 'Dashboard', 'url' => '/dashboard'],
        ], session(LayananBreadcrumb::KUNCI_SESI));
    }

    public function test_overflow_lebih_dari_lima_halaman_menampilkan_ellipsis_dan_tiga_halaman_terakhir(): void
    {
        $admin = $this->buatPengguna(['administrator', 'dokter']);

        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/pasien')->assertOk();
        $this->actingAs($admin)->get('/kunjungan')->assertOk();
        $this->actingAs($admin)->get('/resep')->assertOk();
        $this->actingAs($admin)->get('/obat')->assertOk();

        $respons = $this->actingAs($admin)->get('/pengaturan');

        $respons->assertOk()
            ->assertSee('data-breadcrumb-ellipsis', false)
            ->assertSee('Halaman sebelumnya: Data Pasien › Antrean &amp; Kunjungan', false)
            ->assertSeeInOrder(['Dashboard', 'Resep', 'Katalog Obat', 'Pengaturan'])
            ->assertSee('href="/obat"', false)
            ->assertSee('aria-label="Kembali ke Katalog Obat"', false);
    }

    public function test_request_ajax_unduhan_dan_halaman_terlarang_tidak_mencemari_riwayat(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);

        $this->actingAs($resepsionis)->get('/dashboard')->assertOk();
        $this->actingAs($resepsionis)->get('/pasien')->assertOk();

        // Polling JSON notifikasi & pencarian AJAX pasien tidak boleh terekam.
        $this->actingAs($resepsionis)->getJson('/notifikasi')->assertOk();
        $this->actingAs($resepsionis)->getJson('/pasien/cari?q=budi')->assertOk();

        // Halaman 403 Forbidden (khusus administrator) harus di-rollback dari riwayat.
        $this->actingAs($resepsionis)->get('/pengaturan')->assertForbidden();

        // Navigasi shell klien (navigasi.js) tetap direkam karena membawa X-Klinik-Navigasi.
        $this->actingAs($resepsionis)
            ->withHeaders([
                'Accept' => 'text/html',
                'X-Requested-With' => 'XMLHttpRequest',
                'X-Klinik-Navigasi' => '1',
            ])
            ->get('/kunjungan')
            ->assertOk()
            ->assertSeeInOrder(['Dashboard', 'Data Pasien', 'Antrean &amp; Kunjungan'], false);

        $this->assertSame([
            ['label' => 'Dashboard', 'url' => '/dashboard'],
            ['label' => 'Data Pasien', 'url' => '/pasien'],
            ['label' => 'Antrean & Kunjungan', 'url' => '/kunjungan'],
        ], session(LayananBreadcrumb::KUNCI_SESI));
    }

    public function test_unduhan_csv_tidak_mencemari_riwayat_breadcrumb(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/analitik')->assertOk();
        $this->actingAs($admin)->get('/analitik/csv')->assertOk();

        $this->assertSame([
            ['label' => 'Dashboard', 'url' => '/dashboard'],
            ['label' => 'Analitik Praktik', 'url' => '/analitik'],
        ], session(LayananBreadcrumb::KUNCI_SESI));
    }

    public function test_halaman_publik_tidak_menampilkan_breadcrumb(): void
    {
        $this->get('/')->assertOk()->assertDontSee('aria-label="Breadcrumb"', false);
        $this->get('/monitor-antrean')->assertOk()->assertDontSee('aria-label="Breadcrumb"', false);
    }
}
