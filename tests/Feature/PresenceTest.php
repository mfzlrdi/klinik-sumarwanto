<?php

namespace Tests\Feature;

use App\Services\LayananBreadcrumb;
use App\Services\LayananPresence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class PresenceTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_dashboard_administrator_menampilkan_seluruh_petugas_terdaftar(): void
    {
        $admin = $this->buatPengguna(['administrator'], ['nama_lengkap' => 'Admin Praktik']);
        $this->buatPengguna(['dokter'], ['nama_lengkap' => 'dr. Sumarwanto']);
        $this->buatPengguna(['resepsionis'], ['nama_lengkap' => 'Rina Amelia']);
        $this->buatPengguna(['resepsionis'], ['nama_lengkap' => 'Petugas Lama', 'status_aktif' => false]);

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Tim praktik hari ini')
            ->assertSee('Admin Praktik')
            ->assertSee('dr. Sumarwanto')
            ->assertSee('Rina Amelia')
            ->assertSee('Petugas Lama')
            ->assertSee('Nonaktif')
            ->assertSee('data-tim-praktik', false)
            ->assertSee('data-tim-daftar', false)
            ->assertSee('data-tim-template', false)
            // Administrator yang membuka dashboard ikut tercatat online.
            ->assertSee('1 dari 4 petugas sedang online');
    }

    public function test_dashboard_dokter_tidak_menampilkan_widget_tim(): void
    {
        $dokter = $this->buatPengguna(['dokter']);

        $this->actingAs($dokter)->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Tim praktik hari ini');
    }

    public function test_endpoint_polling_mengembalikan_seluruh_petugas_dengan_urutan_online_dulu(): void
    {
        $admin = $this->buatPengguna(['administrator'], ['nama_lengkap' => 'Admin Praktik']);
        $dokter = $this->buatPengguna(['dokter'], ['nama_lengkap' => 'dr. Sumarwanto']);

        app(LayananPresence::class)->tandaiAktif($dokter);

        $data = $this->actingAs($admin)->getJson('/dashboard/tim-praktik')
            ->assertOk()
            ->assertJsonStructure([
                'anggota' => [[
                    'id', 'nama', 'peran', 'jam_praktik', 'avatar_url', 'inisial',
                    'is_online', 'is_aktif', 'last_seen_human', 'last_seen_iso',
                    'status_label', 'status_judul',
                ]],
                'online_count',
                'total_count',
                'ringkasan',
                'diperbarui_pada',
            ])
            ->json();

        $this->assertSame(2, $data['total_count']);
        $this->assertSame(2, $data['online_count']);
        $this->assertSame('2 dari 2 petugas sedang online.', $data['ringkasan']);

        // Online di urutan atas, lalu nama A-Z.
        $this->assertSame(['Admin Praktik', 'dr. Sumarwanto'], array_column($data['anggota'], 'nama'));

        $petugas = collect($data['anggota'])->firstWhere('id', $dokter->id_pengguna);
        $this->assertTrue($petugas['is_online']);
        $this->assertSame('Online', $petugas['status_label']);
        $this->assertSame('Dokter umum', $petugas['peran']);
    }

    public function test_endpoint_polling_menolak_selain_administrator(): void
    {
        $dokter = $this->buatPengguna(['dokter']);
        $resepsionis = $this->buatPengguna(['resepsionis']);

        $this->actingAs($dokter)->getJson('/dashboard/tim-praktik')->assertForbidden();
        $this->actingAs($resepsionis)->getJson('/dashboard/tim-praktik')->assertForbidden();
    }

    public function test_heartbeat_menandai_online_dan_menyimpan_terakhir_aktif(): void
    {
        $admin = $this->buatPengguna(['administrator']);
        $dokter = $this->buatPengguna(['dokter']);

        $this->actingAs($admin)->getJson('/dashboard/tim-praktik')
            ->assertOk()
            ->assertJsonPath('online_count', 1);

        $this->actingAs($dokter)->postJson('/presence/heartbeat')
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertNotNull($dokter->fresh()->terakhir_aktif_pada);

        $data = $this->actingAs($admin)->getJson('/dashboard/tim-praktik')->json();
        $baris = collect($data['anggota'])->firstWhere('id', $dokter->id_pengguna);

        $this->assertTrue($baris['is_online']);
        $this->assertSame(2, $data['online_count']);
    }

    public function test_logout_langsung_menandai_offline(): void
    {
        $dokter = $this->buatPengguna(['dokter']);

        $this->actingAs($dokter)->postJson('/presence/heartbeat')->assertOk();

        $layanan = app(LayananPresence::class);
        $this->assertTrue($layanan->status($dokter->fresh())['online']);

        $this->actingAs($dokter)->post('/keluar')->assertRedirect(route('login'));

        $status = $layanan->status($dokter->fresh());
        $this->assertFalse($status['online']);
        $this->assertNotNull($status['terakhir_aktif']);

        // Label waktu tetap informatif sesaat setelah logout, bukan "Online".
        $this->assertSame('Baru saja', $layanan->ringkasTimPraktik()['anggota'][0]['last_seen_human']);
    }

    public function test_petugas_nonaktif_tidak_pernah_dianggap_online(): void
    {
        $petugas = $this->buatPengguna(['resepsionis'], ['status_aktif' => false]);

        app(LayananPresence::class)->tandaiAktif($petugas);

        $this->assertFalse(app(LayananPresence::class)->status($petugas->fresh())['online']);
    }

    public function test_endpoint_presence_tidak_masuk_riwayat_breadcrumb(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        $this->actingAs($admin)->get('/dashboard')->assertOk();

        $riwayatAwal = session(LayananBreadcrumb::KUNCI_SESI);
        $this->assertNotEmpty($riwayatAwal);

        $this->actingAs($admin)->getJson('/dashboard/tim-praktik')->assertOk();
        $this->actingAs($admin)->postJson('/presence/heartbeat')->assertOk();

        $this->assertSame($riwayatAwal, session(LayananBreadcrumb::KUNCI_SESI));
    }

    public function test_heartbeat_butuh_autentikasi(): void
    {
        $this->postJson('/presence/heartbeat')->assertUnauthorized();
        $this->getJson('/dashboard/tim-praktik')->assertUnauthorized();
    }
}
