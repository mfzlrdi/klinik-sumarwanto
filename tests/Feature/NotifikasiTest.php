<?php

namespace Tests\Feature;

use App\Models\CatatanAktivitas;
use App\Models\Notifikasi;
use App\Models\Pengguna;
use App\Services\LayananBreadcrumb;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertSee('data-notif-desktop-selalu', false)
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
}
