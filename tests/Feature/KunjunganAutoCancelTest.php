<?php

namespace Tests\Feature;

use App\Enums\JenisAktivitas;
use App\Enums\StatusKunjungan;
use App\Models\CatatanAktivitas;
use App\Models\Kunjungan;
use App\Models\Pasien;
use App\Services\KunjunganAutoCancelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class KunjunganAutoCancelTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    public function test_kunjungan_lewat_hari_menunggu_dan_dipanggil_dibatalkan_otomatis_saat_membuka_halaman_operasional(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $pasien = Pasien::factory()->create();

        $duaHariLaluMenunggu = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today()->subDays(2),
            'nomor_antrean' => 1,
            'status_kunjungan' => StatusKunjungan::Menunggu,
        ]);

        $kemarinDipanggil = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today()->subDay(),
            'nomor_antrean' => 1,
            'status_kunjungan' => StatusKunjungan::Dipanggil,
        ]);

        $kemarinKonsultasi = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today()->subDay(),
            'nomor_antrean' => 2,
            'status_kunjungan' => StatusKunjungan::SedangKonsultasi,
        ]);

        $kemarinSelesai = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today()->subDay(),
            'nomor_antrean' => 3,
            'status_kunjungan' => StatusKunjungan::Selesai,
        ]);

        $hariIniMenunggu = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 1,
            'status_kunjungan' => StatusKunjungan::Menunggu,
        ]);

        // Membuka detail pasien memicu auto-cancel otomatis.
        $this->actingAs($resepsionis)->get("/pasien/{$pasien->id_pasien}")
            ->assertOk()
            ->assertSee('Dibatalkan')
            ->assertSee(KunjunganAutoCancelService::ALASAN_OTOMATIS)
            ->assertSee('Lewat Hari · Perlu Diselesaikan');

        $this->assertSame('dibatalkan', $duaHariLaluMenunggu->fresh()->status_kunjungan->value);
        $this->assertSame(KunjunganAutoCancelService::ALASAN_OTOMATIS, $duaHariLaluMenunggu->fresh()->catatan_administratif);

        $this->assertSame('dibatalkan', $kemarinDipanggil->fresh()->status_kunjungan->value);
        $this->assertSame(KunjunganAutoCancelService::ALASAN_OTOMATIS, $kemarinDipanggil->fresh()->catatan_administratif);

        // Kunjungan sedang konsultasi, selesai, dan hari ini tidak boleh dibatalkan otomatis.
        $this->assertSame('sedang_konsultasi', $kemarinKonsultasi->fresh()->status_kunjungan->value);
        $this->assertSame('selesai', $kemarinSelesai->fresh()->status_kunjungan->value);
        $this->assertSame('menunggu', $hariIniMenunggu->fresh()->status_kunjungan->value);

        // Audit log tercatat untuk 2 kunjungan yang dibatalkan otomatis dengan id_pengguna = null (Sistem).
        $this->assertSame(2, CatatanAktivitas::query()
            ->whereNull('id_pengguna')
            ->where('jenis_aktivitas', JenisAktivitas::Pembatalan->value)
            ->where('nama_entitas', 'kunjungan')
            ->count());
    }

    public function test_membuka_detail_kunjungan_lewat_hari_langsung_menampilkan_status_dibatalkan_dan_alasan(): void
    {
        $dokter = $this->buatPengguna(['dokter']);
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $pasien = Pasien::factory()->create();

        $kunjunganLama = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today()->subDays(2),
            'nomor_antrean' => 1,
            'status_kunjungan' => StatusKunjungan::Menunggu,
        ]);

        // Middleware berjalan sebelum route model binding sehingga status langsung terbaru.
        $this->actingAs($dokter)->get("/kunjungan/{$kunjunganLama->id_kunjungan}")
            ->assertOk()
            ->assertSee('Dibatalkan')
            ->assertSee('Pembatalan Otomatis')
            ->assertSee(KunjunganAutoCancelService::ALASAN_OTOMATIS);

        $this->actingAs($resepsionis)->get("/kunjungan/{$kunjunganLama->id_kunjungan}")
            ->assertOk()
            ->assertSee('Daftarkan Ulang Hari Ini');
    }

    public function test_auto_cancel_aman_dijalankan_dari_halaman_monitor_publik_tanpa_login(): void
    {
        $admin = $this->buatPengguna(['administrator']);
        $pasien = Pasien::factory()->create();

        $kunjunganLama = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today()->subDay(),
            'nomor_antrean' => 1,
            'status_kunjungan' => StatusKunjungan::Menunggu,
        ]);

        // Akses publik tanpa login ke /monitor-antrean tidak boleh error.
        $this->get('/monitor-antrean')->assertOk();

        $this->assertSame('dibatalkan', $kunjunganLama->fresh()->status_kunjungan->value);

        $this->actingAs($admin)->get('/catatan-aktivitas')
            ->assertOk()
            ->assertSee('Sistem')
            ->assertSee('Pembatalan')
            ->assertSee(KunjunganAutoCancelService::ALASAN_OTOMATIS);
    }

    public function test_pasien_dengan_kunjungan_dibatalkan_otomatis_dapat_langsung_didaftarkan_ulang_hari_ini(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $pasien = Pasien::factory()->create();

        $kunjunganLama = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today()->subDays(2),
            'nomor_antrean' => 1,
            'status_kunjungan' => StatusKunjungan::Menunggu,
        ]);

        $this->actingAs($resepsionis)->get('/kunjungan/buat?id_pasien='.$pasien->id_pasien)->assertOk();
        $this->assertSame('dibatalkan', $kunjunganLama->fresh()->status_kunjungan->value);

        $this->actingAs($resepsionis)->post('/kunjungan', [
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today()->format('Y-m-d'),
            'keluhan_awal' => 'Kontrol ulang',
        ])->assertRedirect();

        $this->assertDatabaseHas('kunjungan', [
            'id_pasien' => $pasien->id_pasien,
            'keluhan_awal' => 'Kontrol ulang',
            'status_kunjungan' => 'menunggu',
        ]);
    }

    public function test_penanda_cache_harian_menjaga_eksekusi_idempotent_dan_berjalan_lagi_saat_ganti_hari(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 24, 9, 0, 0, 'Asia/Jakarta'));

        try {
            $pasien = Pasien::factory()->create();
            $service = app(KunjunganAutoCancelService::class);

            $kunjungan22 = Kunjungan::query()->create([
                'id_pasien' => $pasien->id_pasien,
                'tanggal_kunjungan' => '2026-11-22',
                'nomor_antrean' => 1,
                'status_kunjungan' => StatusKunjungan::Menunggu,
            ]);

            $this->assertSame(1, $service->jalankanJikaPerlu());
            $this->assertSame('dibatalkan', $kunjungan22->fresh()->status_kunjungan->value);

            // Kunjungan hari ini tetap aman dan panggilan kedua di hari yang sama dilewati cache guard.
            $kunjungan24 = Kunjungan::query()->create([
                'id_pasien' => $pasien->id_pasien,
                'tanggal_kunjungan' => '2026-11-24',
                'nomor_antrean' => 1,
                'status_kunjungan' => StatusKunjungan::Menunggu,
            ]);

            $this->assertSame(0, $service->jalankanJikaPerlu());
            $this->assertSame('menunggu', $kunjungan24->fresh()->status_kunjungan->value);

            // Berpindah ke hari berikutnya (25 Nov): guard harian baru memicu auto-cancel untuk kunjungan 24 Nov.
            Carbon::setTestNow(Carbon::create(2026, 11, 25, 0, 5, 0, 'Asia/Jakarta'));

            $this->assertSame(1, $service->jalankanJikaPerlu());
            $this->assertSame('dibatalkan', $kunjungan24->fresh()->status_kunjungan->value);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_artisan_command_kunjungan_auto_cancel_berjalan_sukses(): void
    {
        $pasien = Pasien::factory()->create();

        $kunjunganLama = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today()->subDays(3),
            'nomor_antrean' => 1,
            'status_kunjungan' => StatusKunjungan::Menunggu,
        ]);

        $this->artisan('kunjungan:auto-cancel')
            ->expectsOutput('Auto-cancel selesai: 1 kunjungan lewat hari dibatalkan.')
            ->assertExitCode(0);

        $this->assertSame('dibatalkan', $kunjunganLama->fresh()->status_kunjungan->value);
    }

    public function test_halaman_antrean_menampilkan_tombol_batal_manual_dan_menolak_batal_kunjungan_selesai(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $pasien = Pasien::factory()->create();

        $kunjunganMenunggu = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 1,
            'status_kunjungan' => StatusKunjungan::Menunggu,
        ]);

        $kunjunganSelesai = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 2,
            'status_kunjungan' => StatusKunjungan::Selesai,
        ]);

        $this->actingAs($resepsionis)->get('/kunjungan?tanggal='.today()->format('Y-m-d'))
            ->assertOk()
            ->assertSee('Batalkan antrean')
            ->assertSee(route('kunjungan.batalkan', $kunjunganMenunggu), false);

        $this->actingAs($resepsionis)->post("/kunjungan/{$kunjunganSelesai->id_kunjungan}/batalkan", [
            'alasan_pembatalan' => 'Tes batal',
        ])->assertStatus(422);

        $this->assertSame('selesai', $kunjunganSelesai->fresh()->status_kunjungan->value);
    }
}
