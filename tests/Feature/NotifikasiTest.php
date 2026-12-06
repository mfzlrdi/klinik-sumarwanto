<?php

namespace Tests\Feature;

use App\Enums\JenisNotifikasi;
use App\Models\CatatanAktivitas;
use App\Models\LanggananPush;
use App\Models\Notifikasi;
use App\Models\Pengguna;
use App\Services\LayananBreadcrumb;
use App\Services\WebPushService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class NotifikasiTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function buatNotifikasi(Pengguna $pengguna, array $atribut = []): Notifikasi
    {
        return Notifikasi::query()->create(array_merge([
            'id_pengguna_penerima' => $pengguna->id_pengguna,
            'jenis_notifikasi' => 'kunjungan_baru',
            'judul_notifikasi' => 'Kunjungan baru terdaftar',
            'pesan_notifikasi' => 'Pasien baru masuk antrean.',
            'data_tambahan' => null,
        ], $atribut));
    }

    public function test_halaman_riwayat_notifikasi_menampilkan_notifikasi(): void
    {
        $pengguna = $this->buatPengguna(['dokter']);
        $this->buatNotifikasi($pengguna, ['judul_notifikasi' => 'Judul Uji Notifikasi']);

        $this->actingAs($pengguna)->get('/notifikasi')
            ->assertOk()
            ->assertSee('Riwayat Notifikasi')
            ->assertSee('Judul Uji Notifikasi')
            ->assertSee('Lihat Semua Notifikasi', false);
    }

    public function test_dropdown_json_mengembalikan_notifikasi_dan_jumlah(): void
    {
        $pengguna = $this->buatPengguna(['resepsionis']);
        $this->buatNotifikasi($pengguna);

        $this->actingAs($pengguna)->getJson('/notifikasi')
            ->assertOk()
            ->assertJsonPath('belum_dibaca', 1)
            ->assertJsonCount(1, 'notifikasi');
    }

    public function test_menandai_satu_notifikasi_dibaca(): void
    {
        $pengguna = $this->buatPengguna(['resepsionis']);
        $notifikasi = $this->buatNotifikasi($pengguna);

        $this->actingAs($pengguna)->post("/notifikasi/{$notifikasi->id_notifikasi}/baca")
            ->assertRedirect();

        $this->assertNotNull($notifikasi->fresh()->dibaca_pada);
        $this->assertSame(0, $pengguna->jumlahNotifikasiBelumDibaca());
    }

    public function test_menandai_semua_notifikasi_dibaca(): void
    {
        $pengguna = $this->buatPengguna(['dokter']);
        $this->buatNotifikasi($pengguna);
        $this->buatNotifikasi($pengguna);

        $this->actingAs($pengguna)->post('/notifikasi/tandai-semua-dibaca')->assertRedirect();

        $this->assertSame(0, $pengguna->jumlahNotifikasiBelumDibaca());
    }

    public function test_tidak_boleh_menandai_notifikasi_milik_pengguna_lain(): void
    {
        $pemilik = $this->buatPengguna(['dokter']);
        $pengguna = $this->buatPengguna(['resepsionis']);
        $notifikasi = $this->buatNotifikasi($pemilik);

        $this->actingAs($pengguna)->post("/notifikasi/{$notifikasi->id_notifikasi}/baca")->assertForbidden();
    }

    public function test_filter_belum_dibaca_menyaring_daftar(): void
    {
        $pengguna = $this->buatPengguna(['dokter']);
        $this->buatNotifikasi($pengguna, ['judul_notifikasi' => 'Pesan Belum']);
        $this->buatNotifikasi($pengguna, ['judul_notifikasi' => 'Pesan Sudah', 'dibaca_pada' => now()]);

        $this->actingAs($pengguna)->get('/notifikasi?filter=belum')
            ->assertOk()
            ->assertSee('Pesan Belum')
            ->assertDontSee('Pesan Sudah');
    }

    public function test_link_lihat_semua_notifikasi_tersedia_di_dropdown_navbar(): void
    {
        $pengguna = $this->buatPengguna(['administrator']);

        $this->actingAs($pengguna)->get('/dashboard')
            ->assertOk()
            ->assertSee('Lihat Semua Notifikasi', false)
            ->assertSee(route('notifikasi.index'), false)
            ->assertSee('data-notif-desktop', false)
            ->assertSee('data-notif-desktop-aktifkan', false)
            ->assertSee('data-notif-desktop-uji', false)
            ->assertSee('data-notif-push-label', false)
            ->assertSee('data-notif-desktop-diagnostik', false)
            ->assertSee("data-pengguna-id=\"{$pengguna->id_pengguna}\"", false);
    }

    public function test_endpoint_notifikasi_terbaru_mengembalikan_unread_dan_aman_dari_audit_maupun_breadcrumb(): void
    {
        $this->get('/notifikasi/terbaru')->assertRedirect('/masuk');

        $dokter = $this->buatPengguna(['dokter']);
        $penggunaLain = $this->buatPengguna(['resepsionis']);

        $belumDibaca = $this->buatNotifikasi($dokter, [
            'judul_notifikasi' => 'Pasien Baru Antrean A-001',
            'pesan_notifikasi' => 'Budi Santoso baru saja mendaftar.',
            'data_tambahan' => ['id_kunjungan' => 123],
        ]);
        $this->buatNotifikasi($dokter, [
            'judul_notifikasi' => 'Notifikasi Sudah Dibaca',
            'dibaca_pada' => now(),
        ]);
        $this->buatNotifikasi($penggunaLain, [
            'judul_notifikasi' => 'Notifikasi Milik Orang Lain',
        ]);

        // Kunjungi halaman terlebih dahulu agar breadcrumb aktif, lalu lakukan polling /notifikasi/terbaru.
        $this->actingAs($dokter)->get('/dashboard')->assertOk();

        $respons = $this->actingAs($dokter)->getJson('/notifikasi/terbaru');
        $respons->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonCount(1, 'latest')
            ->assertJsonPath('latest.0.id', $belumDibaca->id_notifikasi)
            ->assertJsonPath('latest.0.title', 'Pasien Baru Antrean A-001')
            ->assertJsonPath('latest.0.message', 'Budi Santoso baru saja mendaftar.')
            ->assertJsonPath('latest.0.url', route('kunjungan.show', 123))
            ->assertJsonStructure([
                'unread_count',
                'latest' => [
                    ['id', 'jenis', 'title', 'message', 'url', 'created_at'],
                ],
            ]);

        // Tidak boleh tercatat di Catatan Aktivitas atau membuat entri di Dynamic Breadcrumb.
        $this->assertSame(0, CatatanAktivitas::query()->count());
        $jejak = session(LayananBreadcrumb::KUNCI_SESI, []);
        $this->assertCount(1, $jejak);
        $this->assertSame('/dashboard', $jejak[0]['url']);
    }

    public function test_langganan_push_menyimpan_memindahkan_kepemilikan_dan_menghapus_dengan_aman(): void
    {
        $endpoint = 'https://fcm.googleapis.com/fcm/send/contoh-endpoint-perangkat-bersama';
        $payload = [
            'endpoint' => $endpoint,
            'keys' => [
                'p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM',
                'auth' => 'tBHItJI5svbpez7KI4CCXg',
            ],
            'contentEncoding' => 'aes128gcm',
        ];

        // Tamu tidak boleh mengakses endpoint langganan.
        $this->postJson('/notifikasi/push/langganan', $payload)->assertUnauthorized();

        $dokter = $this->buatPengguna(['dokter']);
        $resepsionis = $this->buatPengguna(['resepsionis']);

        // 1. Akun dokter mendaftarkan browser.
        $this->actingAs($dokter)
            ->postJson('/notifikasi/push/langganan', $payload)
            ->assertOk()
            ->assertJson([
                'tersimpan' => true,
                'jumlah_perangkat' => 1,
            ]);

        $this->assertDatabaseHas('langganan_push', [
            'id_pengguna' => $dokter->id_pengguna,
            'endpoint_hash' => LanggananPush::hashEndpoint($endpoint),
            'content_encoding' => 'aes128gcm',
        ]);

        // 2. Akun resepsionis login di browser yang sama -> kepemilikan endpoint berpindah, tetap 1 baris.
        $this->actingAs($resepsionis)
            ->postJson('/notifikasi/push/langganan', $payload)
            ->assertOk()
            ->assertJson([
                'tersimpan' => true,
                'jumlah_perangkat' => 1,
            ]);

        $this->assertDatabaseCount('langganan_push', 1);
        $this->assertDatabaseHas('langganan_push', [
            'id_pengguna' => $resepsionis->id_pengguna,
            'endpoint_hash' => LanggananPush::hashEndpoint($endpoint),
        ]);

        // 3. Akun lama tidak dapat menghapus langganan milik akun aktif baru.
        $this->actingAs($dokter)
            ->deleteJson('/notifikasi/push/langganan', ['endpoint' => $endpoint])
            ->assertOk()
            ->assertJson(['terhapus' => false]);
        $this->assertDatabaseCount('langganan_push', 1);

        // 4. Akun aktif dapat menghapus langganannya dengan bersih.
        $this->actingAs($resepsionis)
            ->deleteJson('/notifikasi/push/langganan', ['endpoint' => $endpoint])
            ->assertOk()
            ->assertJson([
                'terhapus' => true,
                'jumlah_perangkat' => 0,
            ]);
        $this->assertDatabaseCount('langganan_push', 0);
    }

    public function test_logout_menghapus_langganan_push_perangkat_yang_digunakan(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $endpoint = 'https://updates.push.services.mozilla.com/wpush/v2/zen-browser-endpoint';

        LanggananPush::query()->create([
            'id_pengguna' => $resepsionis->id_pengguna,
            'endpoint' => $endpoint,
            'endpoint_hash' => LanggananPush::hashEndpoint($endpoint),
            'public_key' => 'kunci-publik-zen',
            'auth_token' => 'token-auth-zen',
            'content_encoding' => 'aes128gcm',
        ]);

        $this->actingAs($resepsionis)
            ->post('/keluar', ['push_endpoint' => $endpoint])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('langganan_push', 0);
    }

    public function test_endpoint_push_uji_terproteksi_dan_mengembalikan_kontrak_json(): void
    {
        $this->postJson('/notifikasi/push/uji')->assertUnauthorized();

        $dokter = $this->buatPengguna(['dokter']);

        // 1. Saat belum ada langganan perangkat aktif -> 422 (tanpa panggilan jaringan eksternal).
        $this->actingAs($dokter)
            ->postJson('/notifikasi/push/uji')
            ->assertStatus(422)
            ->assertJson([
                'berhasil' => false,
                'terkirim' => 0,
            ])
            ->assertJsonStructure(['berhasil', 'terkirim', 'gagal', 'kedaluwarsa', 'pesan']);
    }

    public function test_endpoint_push_uji_mengembalikan_sukses_saat_terkirim(): void
    {
        $dokter = $this->buatPengguna(['dokter']);

        $mockSukses = Mockery::mock(WebPushService::class);
        $mockSukses->shouldReceive('kirimKePengguna')
            ->once()
            ->andReturn([
                'terkirim' => 1,
                'gagal' => 0,
                'kedaluwarsa' => 0,
                'dikonfigurasi' => true,
                'pesan' => null,
            ]);
        $this->app->instance(WebPushService::class, $mockSukses);

        $this->actingAs($dokter)
            ->postJson('/notifikasi/push/uji')
            ->assertOk()
            ->assertJson([
                'berhasil' => true,
                'terkirim' => 1,
                'gagal' => 0,
                'kedaluwarsa' => 0,
            ])
            ->assertJsonStructure(['berhasil', 'terkirim', 'gagal', 'kedaluwarsa', 'pesan']);
    }

    public function test_pemetaan_tautan_lima_jenis_notifikasi_dan_pemicu_web_push_otomatis(): void
    {
        $dokter = $this->buatPengguna(['dokter']);

        $mockPush = Mockery::mock(WebPushService::class);
        $mockPush->shouldReceive('kirimKePengguna')
            ->times(5)
            ->andReturn([
                'terkirim' => 0,
                'gagal' => 0,
                'kedaluwarsa' => 0,
                'dikonfigurasi' => true,
                'pesan' => null,
            ]);
        $this->app->instance(WebPushService::class, $mockPush);

        $n1 = $this->buatNotifikasi($dokter, ['jenis_notifikasi' => JenisNotifikasi::KunjunganBaru->value, 'data_tambahan' => ['id_kunjungan' => 7]]);
        $n2 = $this->buatNotifikasi($dokter, ['jenis_notifikasi' => JenisNotifikasi::StatusAntrean->value, 'data_tambahan' => null]);
        $n3 = $this->buatNotifikasi($dokter, ['jenis_notifikasi' => JenisNotifikasi::ResepDifinalisasi->value]);
        $n4 = $this->buatNotifikasi($dokter, ['jenis_notifikasi' => JenisNotifikasi::PenyerahanObat->value, 'data_tambahan' => ['id_resep' => 9]]);
        $n5 = $this->buatNotifikasi($dokter, ['jenis_notifikasi' => JenisNotifikasi::StokObatMenipis->value]);

        // Jalankan lifecycle afterResponse() seperti akhir permintaan HTTP.
        $this->app->terminate();

        $this->assertSame(route('kunjungan.show', 7), $n1->tautan());
        $this->assertSame(route('kunjungan.index'), $n2->tautan());
        $this->assertSame(route('pemenuhan.index'), $n3->tautan());
        $this->assertSame(route('resep.show', 9), $n4->tautan());
        $this->assertSame(route('obat.index', ['stok' => 'menipis']), $n5->tautan());
    }

    public function test_endpoint_ajax_tandai_satu_dibaca_mengembalikan_kontrak_json_dan_proteksi_kepemilikan(): void
    {
        $pemilik = $this->buatPengguna(['dokter']);
        $penggunaLain = $this->buatPengguna(['resepsionis']);
        $n1 = $this->buatNotifikasi($pemilik, ['judul_notifikasi' => 'Notifikasi Pertama']);
        $this->buatNotifikasi($pemilik, ['judul_notifikasi' => 'Notifikasi Kedua']);

        // Pengguna lain ditolak (403) via AJAX JSON.
        $this->actingAs($penggunaLain)
            ->postJson("/notifikasi/{$n1->id_notifikasi}/baca")
            ->assertForbidden();

        $this->assertNull($n1->fresh()->dibaca_pada);

        // Pemilik berhasil menandai 1 dibaca dan menerima kontrak JSON lengkap termasuk sidebar_badges.
        $this->actingAs($pemilik)
            ->postJson("/notifikasi/{$n1->id_notifikasi}/baca")
            ->assertOk()
            ->assertJson([
                'berhasil' => true,
                'id_notifikasi' => $n1->id_notifikasi,
                'jumlah_ditandai' => 1,
                'belum_dibaca' => 1,
            ])
            ->assertJsonPath('sidebar_badges.riwayat_notifikasi', 1)
            ->assertJsonStructure(['berhasil', 'pesan', 'id_notifikasi', 'jumlah_ditandai', 'belum_dibaca', 'sidebar_badges']);

        $this->assertNotNull($n1->fresh()->dibaca_pada);
    }

    public function test_endpoint_ajax_tandai_semua_dibaca_mengembalikan_kontrak_json_dan_sinkron_sidebar(): void
    {
        $dokter = $this->buatPengguna(['dokter']);
        $penggunaLain = $this->buatPengguna(['resepsionis']);
        $this->buatNotifikasi($dokter, ['judul_notifikasi' => 'Notif A']);
        $this->buatNotifikasi($dokter, ['judul_notifikasi' => 'Notif B']);
        $notifOrangLain = $this->buatNotifikasi($penggunaLain, ['judul_notifikasi' => 'Notif Orang Lain']);

        $this->actingAs($dokter)
            ->postJson('/notifikasi/tandai-semua-dibaca')
            ->assertOk()
            ->assertJson([
                'berhasil' => true,
                'id_notifikasi' => null,
                'jumlah_ditandai' => 2,
                'belum_dibaca' => 0,
            ])
            ->assertJsonPath('sidebar_badges.riwayat_notifikasi', 0)
            ->assertJsonStructure(['berhasil', 'pesan', 'id_notifikasi', 'jumlah_ditandai', 'belum_dibaca', 'sidebar_badges']);

        $this->assertSame(0, $dokter->jumlahNotifikasiBelumDibaca());
        $this->assertNull($notifOrangLain->fresh()->dibaca_pada);
    }

    public function test_tiga_tombol_penanda_baca_notifikasi_memiliki_komponen_centang_animasi(): void
    {
        $dokter = $this->buatPengguna(['dokter']);
        $this->buatNotifikasi($dokter, ['judul_notifikasi' => 'Uji Animasi Centang']);

        $this->actingAs($dokter)->get('/notifikasi')
            ->assertOk()
            ->assertSee('data-notif-form-semua', false)
            ->assertSee('data-notif-btn-semua', false)
            ->assertSee('data-notif-form-baca', false)
            ->assertSee('data-notif-btn-baca', false)
            ->assertSee('data-notifikasi-tandai-semua', false)
            ->assertSee('notif-check-svg', false)
            ->assertSee('notif-check-path--kedua', false)
            ->assertSee('data-notif-live-region', false);
    }
}
