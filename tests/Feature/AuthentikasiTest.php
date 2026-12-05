<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthentikasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'dr. Sumarwanto' => ['dokter', 'administrator'],
            'Siti Aminah' => ['resepsionis'],
            'Rina Pelayanan' => ['resepsionis'],
        ] as $nama => $peran) {
            $akun = Pengguna::factory()->create(['nama_lengkap' => $nama]);
            $akun->peran()->sync(collect($peran)->map(fn (string $namaPeran): int => (int) Peran::query()->firstOrCreate(
                ['nama_peran' => $namaPeran],
                ['keterangan_peran' => 'Peran untuk pengujian'],
            )->getKey())->all());
        }

        RateLimiter::clear('email@example.test|127.0.0.1');
    }

    public function test_hal_login_dapat_dirender_dengan_formulir_masuk(): void
    {
        $jamWib = now('Asia/Jakarta')->hour;
        $sapaanWib = match (true) {
            $jamWib < 11 => 'Selamat pagi',
            $jamWib < 15 => 'Selamat siang',
            $jamWib < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };

        $this->get('/masuk')
            ->assertOk()
            ->assertSee('Praktik Dokter')
            ->assertSee('dr. Sumarwanto')
            ->assertSee('Portal Administrasi Klinik')
            ->assertSee($sapaanWib)
            ->assertSee('Administrasi lebih teratur, pelayanan terasa lebih dekat.')
            ->assertSee('family=Inter', false)
            ->assertSee('login-hero-copy', false)
            ->assertSee('login-fluid-waves', false)
            ->assertSee('login-dot-grid', false)
            ->assertSee('login-floor-stage', false)
            ->assertSee('login-floor-ring--outer', false)
            ->assertSee('login-floor-ring--inner', false)
            ->assertSee('login-clay-scene', false)
            ->assertSee('login-clay-item--shield', false)
            ->assertSee('login-clay-item--capsule', false)
            ->assertSee('login-clay-item--heart', false)
            ->assertDontSee('Antrean aktif')
            ->assertDontSee('Pasien hari ini')
            ->assertDontSee('Jl. Kesehatan')
            ->assertDontSee('animate-floaty', false)
            ->assertDontSee('viewBox="0 0 220 12"', false)
            ->assertSee('name="alamat_email"', false)
            ->assertSee('name="kata_sandi"', false)
            ->assertSee('name="ingat_saya"', false)
            ->assertSee('Masuk ke aplikasi');
    }

    public function test_login_mencatat_aktivitas_masuk_dan_mendukung_peran_administrator(): void
    {
        $admin = Pengguna::factory()->create([
            'nama_lengkap' => 'Admin Praktik',
            'alamat_email' => 'admin@praktik.test',
        ]);
        $admin->peran()->sync([
            Peran::query()->where('nama_peran', 'administrator')->firstOrFail()->getKey(),
        ]);

        $this->post('/masuk', [
            'alamat_email' => $admin->alamat_email,
            'kata_sandi' => 'SandiDemo123!',
            'ingat_saya' => '1',
        ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('catatan_aktivitas', [
            'id_pengguna' => $admin->id_pengguna,
            'jenis_aktivitas' => 'masuk',
            'nama_entitas' => 'autentikasi',
            'id_data_terkait' => $admin->id_pengguna,
        ]);
    }

    public function test_pengguna_tanpa_sesi_diarahkan_ke_halaman_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/masuk');
    }

    public function test_pasangan_dokter_dan_administrator_dapat_login_dengan_satu_akun(): void
    {
        $dokter = Pengguna::query()->where('nama_lengkap', 'dr. Sumarwanto')->firstOrFail();

        $this->post('/masuk', [
            'alamat_email' => $dokter->alamat_email,
            'kata_sandi' => 'SandiDemo123!',
        ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($dokter);
        $this->assertTrue($dokter->memilikiPeran('dokter', 'administrator'));
        $this->get('/dashboard')->assertOk()->assertSee('dr. Sumarwanto')->assertSee('dokter')->assertSee('administrator')->assertSee('Pengaturan');
        $this->assertNotNull($dokter->fresh()->terakhir_masuk_pada);
    }

    public function test_resepsionis_login_dengan_kata_sandi_dan_dapat_keluar(): void
    {
        $resepsionis = Pengguna::query()->where('nama_lengkap', 'Siti Aminah')->firstOrFail();

        $this->post('/masuk', [
            'alamat_email' => $resepsionis->alamat_email,
            'kata_sandi' => 'SandiDemo123!',
        ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($resepsionis);
        $this->get('/dashboard')->assertOk()->assertSee('Resepsionis');
        $this->post('/keluar')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_sapaan_dashboard_menampilkan_nama_lengkap_bukan_gelar_saja(): void
    {
        $dokter = Pengguna::query()->where('nama_lengkap', 'dr. Sumarwanto')->firstOrFail();

        $sapaan = match (true) {
            now()->hour < 11 => 'Selamat pagi',
            now()->hour < 15 => 'Selamat siang',
            now()->hour < 19 => 'Selamat sore',
            default => 'Selamat malam',
        };

        $this->actingAs($dokter)->get('/dashboard')
            ->assertOk()
            ->assertSee($sapaan.', dr. Sumarwanto');
    }

    public function test_kata_sandi_yang_salah_ditolak_tanpa_membuka_sesi(): void
    {
        $akun = Pengguna::factory()->create();

        $this->from('/masuk')->post('/masuk', [
            'alamat_email' => $akun->alamat_email,
            'kata_sandi' => 'bukan-kata-sandi',
        ])
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors('alamat_email');

        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_dapat_login(): void
    {
        $akun = Pengguna::factory()->create(['status_aktif' => false]);

        $this->from('/masuk')->post('/masuk', [
            'alamat_email' => $akun->alamat_email,
            'kata_sandi' => 'SandiDemo123!',
        ])->assertSessionHasErrors('alamat_email');

        $this->assertGuest();
    }

    public function test_input_form_login_divalidasi_dengan_pesan_indonesia(): void
    {
        $this->from('/masuk')->post('/masuk', [
            'alamat_email' => 'alamat-salah',
            'kata_sandi' => '',
        ])
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors(['alamat_email', 'kata_sandi'])
            ->assertSessionHasErrorsIn('default', ['alamat_email' => 'Masukkan alamat email yang valid.']);

        $this->assertGuest();
    }

    public function test_peran_diatur_di_server_dan_resepsionis_tidak_mendapatkan_hak_admin(): void
    {
        $tanpaPeran = Pengguna::factory()->create();

        $this->actingAs($tanpaPeran)->get('/dashboard')->assertForbidden();

        $resepsionis = Pengguna::query()->where('nama_lengkap', 'Siti Aminah')->firstOrFail();
        $this->actingAs($resepsionis)->get('/dashboard')->assertOk()->assertDontSee('Pengaturan');
    }

    public function test_peran_dokter_dan_administrator_bisa_diberikan_ke_akun_yang_sama(): void
    {
        $peran = Pengguna::factory()->create();
        $peran->peran()->sync(Peran::query()->whereIn('nama_peran', ['dokter', 'administrator'])->pluck('id_peran'));

        $this->assertTrue($peran->fresh()->memilikiPeran('dokter', 'administrator'));
        $this->assertSame(6, \DB::table('pengguna_peran')->count());
    }

    public function test_sesi_dan_kolom_kata_sandi_sesuai_dengan_skema_autentikasi(): void
    {
        $this->assertTrue(Schema::hasTable('pengguna'));
        $this->assertTrue(Schema::hasColumns('pengguna', ['kata_sandi', 'token_ingatan', 'dibuat_pada', 'diperbarui_pada']));
        $this->assertTrue(Schema::hasTable('sessions'));
        $this->assertFalse(Schema::hasTable('users'));
        $this->assertTrue(Schema::hasTable('cache'));
        $this->assertTrue(Schema::hasTable('jobs'));
    }
}
