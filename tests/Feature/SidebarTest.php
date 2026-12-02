<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
