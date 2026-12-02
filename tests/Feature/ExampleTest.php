<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_awal_menampilkan_halaman_login(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Masuk ke aplikasi')
            ->assertSee('Praktik Dokter');
    }
}
