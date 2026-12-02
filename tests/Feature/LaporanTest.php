<?php

namespace Tests\Feature;

use App\Enums\StatusKunjungan;
use App\Models\Kunjungan;
use App\Models\Pasien;
use App\Models\RekamMedis;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    public function test_halaman_laporan_menampilkan_ringkasan_filter_chart_dan_kolom_baru(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        $pasien = Pasien::factory()->create(['nama_lengkap' => 'Hani Puspita']);
        $pasienLain = Pasien::factory()->create();

        $kunjungan = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 1,
            'keluhan_awal' => 'Gatal-gatal di lengan',
            'status_kunjungan' => StatusKunjungan::Selesai,
        ]);
        $kunjungan->forceFill([
            'dipanggil_pada' => $kunjungan->dibuat_pada->copy()->addMinutes(20),
            'mulai_konsultasi_pada' => $kunjungan->dibuat_pada->copy()->addMinutes(20),
            'selesai_pada' => $kunjungan->dibuat_pada->copy()->addMinutes(32),
        ])->save();

        $rekamMedis = RekamMedis::query()->create([
            'id_kunjungan' => $kunjungan->id_kunjungan,
            'hasil_pemeriksaan' => 'Ruam eritematosa pada lengan.',
            'status_rekam_medis' => 'difinalisasi',
            'difinalisasi_pada' => now(),
        ]);
        $rekamMedis->diagnosa()->create([
            'kode_diagnosa' => 'L23.9',
            'nama_diagnosa' => 'Dermatitis kontak alergi',
            'jenis_diagnosa' => 'utama',
        ]);

        Kunjungan::query()->create([
            'id_pasien' => $pasienLain->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 2,
            'status_kunjungan' => StatusKunjungan::Dibatalkan,
        ]);

        $this->actingAs($admin)
            ->get('/laporan?dari='.today()->toDateString().'&sampai='.today()->toDateString())
            ->assertOk()
            ->assertSee('Laporan Kunjungan')
            ->assertSee('Rata-rata tunggu')
            ->assertSee('Rata-rata konsultasi')
            ->assertSee('20 menit')
            ->assertSee('12 menit')
            ->assertSee('Kunjungan per hari')
            ->assertSee('Komposisi status')
            ->assertSee('Diagnosa terbanyak')
            ->assertSee('Keluhan awal')
            ->assertSee('Diagnosa utama')
            ->assertSee('Waktu')
            ->assertSee('Hari ini')
            ->assertSee('7 hari')
            ->assertSee('Bulan ini')
            ->assertSee('Bulan lalu')
            ->assertSee('Dermatitis kontak alergi')
            ->assertSee('data-grafik-laporan', false)
            ->assertSee('Ekspor CSV')
            ->assertSee('Cetak / PDF');
    }

    public function test_laporan_bisa_diekspor_csv(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        $pasien = Pasien::factory()->create(['nama_lengkap' => 'Hani Puspita']);
        $kunjungan = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 1,
            'keluhan_awal' => 'Gatal-gatal di lengan',
            'status_kunjungan' => StatusKunjungan::Selesai,
        ]);
        $rekamMedis = RekamMedis::query()->create([
            'id_kunjungan' => $kunjungan->id_kunjungan,
            'status_rekam_medis' => 'difinalisasi',
            'difinalisasi_pada' => now(),
        ]);
        $rekamMedis->diagnosa()->create([
            'kode_diagnosa' => 'L23.9',
            'nama_diagnosa' => 'Dermatitis kontak alergi',
            'jenis_diagnosa' => 'utama',
        ]);

        $respons = $this->actingAs($admin)->get('/laporan/ekspor?dari='.today()->toDateString().'&sampai='.today()->toDateString());

        $respons->assertOk();
        $respons->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $isi = $respons->streamedContent();

        $this->assertStringContainsString('Tanggal,Antrean,Pasien', $isi);
        $this->assertStringContainsString('Hani Puspita', $isi);
        $this->assertStringContainsString('Dermatitis kontak alergi', $isi);
    }

    public function test_cetak_laporan_menampilkan_kop_ringkasan_dan_kolom_lengkap(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        $pasien = Pasien::factory()->create(['nama_lengkap' => 'Hani Puspita']);
        $kunjungan = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 1,
            'keluhan_awal' => 'Gatal-gatal di lengan',
            'status_kunjungan' => StatusKunjungan::Selesai,
        ]);
        $kunjungan->forceFill([
            'dipanggil_pada' => $kunjungan->dibuat_pada->copy()->addMinutes(20),
            'mulai_konsultasi_pada' => $kunjungan->dibuat_pada->copy()->addMinutes(20),
            'selesai_pada' => $kunjungan->dibuat_pada->copy()->addMinutes(32),
        ])->save();

        $rekamMedis = RekamMedis::query()->create([
            'id_kunjungan' => $kunjungan->id_kunjungan,
            'status_rekam_medis' => 'difinalisasi',
            'difinalisasi_pada' => now(),
        ]);
        $rekamMedis->diagnosa()->create([
            'kode_diagnosa' => 'L23.9',
            'nama_diagnosa' => 'Dermatitis kontak alergi',
            'jenis_diagnosa' => 'utama',
        ]);

        $this->actingAs($admin)
            ->get('/laporan/cetak?dari='.today()->toDateString().'&sampai='.today()->toDateString())
            ->assertOk()
            ->assertSee('Laporan Kunjungan Pasien')
            ->assertSee('Praktik Dokter Umum dr. Sumarwanto')
            ->assertSee('Status: Semua')
            ->assertSee('Total')
            ->assertSee('Selesai')
            ->assertSee('Dibatalkan')
            ->assertSee('Pasien Unik')
            ->assertSee('Rata Tunggu')
            ->assertSee('Rata Konsultasi')
            ->assertSee('Diagnosa terbanyak')
            ->assertSee('Dermatitis kontak alergi (1)')
            ->assertSee('Keluhan awal')
            ->assertSee('Diagnosa utama')
            ->assertSee('Waktu')
            ->assertSee('Cetak / Simpan PDF')
            ->assertSee('Kembali')
            ->assertSee('Hani Puspita')
            ->assertSee('20 mnt')
            ->assertSee('12 mnt');
    }

    public function test_laporan_tidak_dapat_diakses_resepsionis(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);

        $this->actingAs($resepsionis)->get('/laporan')->assertForbidden();
    }
}
