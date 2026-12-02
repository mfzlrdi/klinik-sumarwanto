<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeaderKeamananTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_keamanan_standar_dikirim_pada_halaman_http(): void
    {
        foreach (['/', '/masuk'] as $rute) {
            $respons = $this->get($rute);

            $respons->assertOk()
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
                ->assertHeaderMissing('Strict-Transport-Security');
        }
    }

    public function test_header_hsts_dikirim_hanya_saat_permintaan_https(): void
    {
        $this->get('https://localhost/')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_halaman_login_memuat_preload_lcp_preconnect_font_dan_logo_svg_inline(): void
    {
        $respons = $this->get('/');

        $respons->assertOk()
            ->assertSee('<link rel="preload" as="image"', false)
            ->assertSee('dokter-clay-pasangan-1x.webp', false)
            ->assertSee('fetchpriority="high"', false)
            ->assertSee('width="304"', false)
            ->assertSee('height="560"', false)
            ->assertSee('decoding="async"', false)
            ->assertDontSee('loading="lazy"', false)
            ->assertSee('<link rel="preconnect" href="https://fonts.googleapis.com">', false)
            ->assertSee('<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>', false)
            ->assertSee('logo-anim-', false)
            ->assertDontSee('data-lucide=', false);
    }
}
