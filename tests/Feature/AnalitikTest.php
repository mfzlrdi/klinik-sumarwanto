<?php

namespace Tests\Feature;

use App\Enums\StatusKunjungan;
use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\Pasien;
use App\Models\RekamMedis;
use App\Models\Resep;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class AnalitikTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    public function test_administrator_dapat_melihat_analitik_praktik(): void
    {
        $admin = $this->buatPengguna(['administrator']);
        $this->siapkanData();

        $this->actingAs($admin)
            ->get('/analitik?tahun='.now()->year)
            ->assertOk()
            ->assertSee('Analitik Praktik')
            ->assertSee('Kunjungan dilayani')
            ->assertSee('Pasien unik')
            ->assertSee('Rata-rata pasien/hari praktik')
            ->assertSee('Waktu layanan rata-rata')
            ->assertSee('Tren kunjungan bulanan')
            ->assertSee('Demografi pasien')
            ->assertSee('Pola hari praktik')
            ->assertSee('Jam kedatangan')
            ->assertSee('Waktu tunggu & konsultasi', false)
            ->assertSee('Obat paling sering diresepkan')
            ->assertSee('Diagnosa utama terbanyak')
            ->assertSee('Status tindak lanjut obat')
            ->assertSee('Paracetamol 500 mg')
            ->assertSee('Infeksi saluran pernapasan atas akut')
            ->assertSee('data-grafik-analitik', false)
            ->assertSee('Rincian di Laporan')
            ->assertSee('Excel (.xlsx)')
            ->assertSee('Cetak / PDF')
            ->assertSee('Dibandingkan dengan tahun');
    }

    public function test_analitik_hanya_dapat_diakses_administrator(): void
    {
        $dokter = $this->buatPengguna(['dokter']);
        $resepsionis = $this->buatPengguna(['resepsionis']);

        $this->actingAs($dokter)->get('/analitik')->assertForbidden();
        $this->actingAs($resepsionis)->get('/analitik')->assertForbidden();
    }

    public function test_menu_analitik_hanya_tampil_untuk_administrator(): void
    {
        $admin = $this->buatPengguna(['administrator']);
        $dokter = $this->buatPengguna(['dokter']);
        Dokter::query()->create(['id_pengguna' => $dokter->id_pengguna, 'status_aktif' => true]);

        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Analitik Praktik');
        $this->actingAs($dokter)->get('/dashboard')->assertOk()->assertDontSee('Analitik Praktik');
    }

    public function test_analitik_dapat_diekspor_csv_dan_excel(): void
    {
        $admin = $this->buatPengguna(['administrator']);
        $this->siapkanData();

        $csv = $this->actingAs($admin)->get('/analitik/csv?tahun='.now()->year);
        $csv->assertOk();
        $csv->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $isiCsv = $csv->streamedContent();
        $this->assertStringContainsString('Kunjungan dilayani', $isiCsv);
        $this->assertStringContainsString('Tren kunjungan bulanan', $isiCsv);

        $excel = $this->actingAs($admin)->get('/analitik/excel?tahun='.now()->year);
        $excel->assertOk();
        $excel->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringStartsWith('PK', $excel->streamedContent());
    }

    private function siapkanData(): void
    {
        $pasien = Pasien::factory()->create([
            'nama_lengkap' => 'Hani Puspita',
            'jenis_kelamin' => 'perempuan',
            'tanggal_lahir' => now()->subYears(30)->toDateString(),
        ]);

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
            'kode_diagnosa' => 'J06.9',
            'nama_diagnosa' => 'Infeksi saluran pernapasan atas akut',
            'jenis_diagnosa' => 'utama',
        ]);

        $resep = Resep::query()->create([
            'id_kunjungan' => $kunjungan->id_kunjungan,
            'id_rekam_medis' => $rekamMedis->id_rekam_medis,
            'nomor_resep' => 'R-ANALITIK-001',
            'status_resep' => 'difinalisasi',
            'difinalisasi_pada' => now(),
        ]);
        $resep->rincianResep()->create([
            'nama_obat_saat_diresepkan' => 'Paracetamol 500 mg',
            'jumlah_diresepkan' => 10,
            'satuan_jumlah' => 'tablet',
            'dosis' => '1 tablet',
        ]);
        $resep->pemenuhanResep()->create([
            'status_pemenuhan' => 'selesai_diserahkan',
        ]);
    }
}
