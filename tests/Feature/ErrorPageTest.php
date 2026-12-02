<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    public function test_halaman_404_memakai_desain_khusus(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('404')
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Praktik Dokter');
    }

    public function test_halaman_403_memakai_desain_khusus(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);

        $this->actingAs($resepsionis)->get('/obat')
            ->assertForbidden()
            ->assertSee('403')
            ->assertSee('Akses ditolak');
    }
}
