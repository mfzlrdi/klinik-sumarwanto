<?php

namespace Tests\Feature;

use App\Enums\JenisAktivitas;
use App\Enums\StatusKunjungan;
use App\Enums\StatusPemenuhan;
use App\Models\CatatanAktivitas;
use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\RekamMedis;
use App\Models\Resep;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class TabelResponsifTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    public function test_kategori_a_merender_kartu_operasional_sort_mobile_dan_tabel_desktop(): void
    {
        $dokterAkun = $this->buatPengguna(['dokter', 'administrator']);
        $dokter = Dokter::query()->create([
            'id_pengguna' => $dokterAkun->id_pengguna,
            'nomor_sip' => 'SIP-RESP-001',
            'status_aktif' => true,
        ]);
        $pasien = Pasien::factory()->create([
            'nama_lengkap' => 'Surya Pratama',
            'nomor_rekam_medis' => 'RM-2026000011',
        ]);
        $obat = Obat::factory()->create([
            'nama_obat' => 'Paracetamol',
            'kekuatan_obat' => '500 mg',
            'bentuk_sediaan' => 'Tablet',
            'satuan_obat' => 'tablet',
            'stok' => 50,
            'stok_minimum' => 10,
        ]);

        $kunjungan = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'id_dokter' => $dokter->id_dokter,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 1,
            'keluhan_awal' => 'Demam sejak semalam',
            'status_kunjungan' => StatusKunjungan::Menunggu,
        ]);

        $rekamMedis = RekamMedis::query()->create([
            'id_kunjungan' => $kunjungan->id_kunjungan,
            'id_dokter' => $dokter->id_dokter,
            'hasil_pemeriksaan' => 'Suhu 38.2 C.',
            'status_rekam_medis' => 'difinalisasi',
            'difinalisasi_pada' => now(),
        ]);

        $resep = Resep::query()->create([
            'id_kunjungan' => $kunjungan->id_kunjungan,
            'id_dokter' => $dokter->id_dokter,
            'nomor_resep' => 'R-20260001',
            'status_resep' => 'difinalisasi',
            'difinalisasi_pada' => now(),
        ]);

        $resep->rincianResep()->create([
            'id_obat' => $obat->id_obat,
            'nama_obat_saat_diresepkan' => 'Paracetamol 500 mg',
            'kekuatan_saat_diresepkan' => '500 mg',
            'bentuk_sediaan_saat_diresepkan' => 'Tablet',
            'dosis' => '3 x 1 tablet',
            'jumlah_diresepkan' => 10,
            'satuan_jumlah' => 'tablet',
        ]);

        $resep->pemenuhanResep()->create([
            'status_pemenuhan' => StatusPemenuhan::Menunggu->value,
        ]);

        $this->actingAs($dokterAkun)
            ->get(route('kunjungan.index', ['tanggal' => today()->toDateString()]))
            ->assertOk()
            ->assertSee('data-mobile-sort-form', false)
            ->assertSee('data-mobile-sort-direction', false)
            ->assertSee('data-mobile-card', false)
            ->assertSee('hidden overflow-x-auto md:block', false)
            ->assertSee('Surya Pratama');

        $this->actingAs($dokterAkun)
            ->get(route('resep.index'))
            ->assertOk()
            ->assertSee('data-mobile-sort-form', false)
            ->assertSee('data-mobile-sort-direction', false)
            ->assertSee('data-mobile-card', false)
            ->assertSee('hidden overflow-x-auto md:block', false)
            ->assertSee('R-20260001');

        $this->actingAs($dokterAkun)
            ->get(route('pemenuhan.index'))
            ->assertOk()
            ->assertSee('data-mobile-sort-form', false)
            ->assertSee('data-mobile-sort-direction', false)
            ->assertSee('data-mobile-card', false)
            ->assertSee('hidden overflow-x-auto md:block', false)
            ->assertSee('Proses');

        $this->actingAs($dokterAkun)
            ->get(route('rekam-medis.show', $rekamMedis))
            ->assertOk()
            ->assertSee('data-mobile-card', false)
            ->assertSee('hidden overflow-x-auto md:block', false)
            ->assertSee('Paracetamol 500 mg');
    }

    public function test_kategori_b_merender_kartu_accordion_pasien_dan_catatan_aktivitas_tanpa_n_plus_1(): void
    {
        $admin = $this->buatPengguna(['administrator'], ['nama_lengkap' => 'Admin Praktik']);
        $pasien = Pasien::factory()->create([
            'nama_lengkap' => 'Ayu Lestari',
            'nomor_rekam_medis' => 'RM-2026000003',
            'nomor_identitas' => '3201012304950001',
            'nomor_telepon' => '081234567899',
        ]);

        CatatanAktivitas::query()->create([
            'id_pengguna' => $admin->id_pengguna,
            'jenis_aktivitas' => JenisAktivitas::Buat,
            'nama_entitas' => 'pasien',
            'id_data_terkait' => $pasien->id_pasien,
            'ringkasan_perubahan' => ['subjek' => 'Ayu Lestari'],
            'dibuat_pada' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('pasien.index'))
            ->assertOk()
            ->assertSee('data-mobile-sort-form', false)
            ->assertSee('data-mobile-card', false)
            ->assertSee('whitespace-nowrap font-mono', false)
            ->assertSee('data-expand-trigger', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('aria-controls="detail-pasien-'.$pasien->id_pasien.'"', false)
            ->assertSee('mobile-card-accordion', false)
            ->assertSee('hidden overflow-x-auto md:block', false)
            ->assertSee('Detail')
            ->assertSee('Edit')
            ->assertSee('Hapus');

        DB::enableQueryLog();
        $responsAudit = $this->actingAs($admin)->get(route('catatan-aktivitas.index'));
        $jumlahQuery = count(DB::getQueryLog());
        DB::disableQueryLog();

        $responsAudit->assertOk()
            ->assertSee('data-mobile-sort-form', false)
            ->assertSee('data-mobile-card', false)
            ->assertSee('data-expand-trigger', false)
            ->assertSee('aria-controls="detail-log-', false)
            ->assertSee('data-audit-detail', false)
            ->assertSee('hidden overflow-x-auto md:block', false);

        $this->assertLessThanOrEqual(20, $jumlahQuery);
    }

    public function test_kategori_c_merender_kartu_ringkas_pengguna_dan_dokter(): void
    {
        $admin = $this->buatPengguna(['administrator'], ['nama_lengkap' => 'Admin Utama']);
        $dokterAkun = $this->buatPengguna(['dokter'], ['nama_lengkap' => 'dr. Sumarwanto']);
        Dokter::query()->create([
            'id_pengguna' => $dokterAkun->id_pengguna,
            'nomor_sip' => 'SIP-555-2026',
            'nomor_telepon_profesional' => '081200001122',
            'status_aktif' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('pengguna.index'))
            ->assertOk()
            ->assertSee('data-mobile-sort-form', false)
            ->assertSee('data-mobile-card', false)
            ->assertSee('hidden overflow-x-auto md:block', false)
            ->assertSee('Admin Utama');

        $this->actingAs($admin)
            ->get(route('dokter.index'))
            ->assertOk()
            ->assertSee('data-mobile-sort-form', false)
            ->assertSee('data-mobile-card', false)
            ->assertSee('hidden overflow-x-auto md:block', false)
            ->assertSee('SIP-555-2026');
    }

    public function test_kategori_d_laporan_merender_sticky_table_dan_sinkron_sort(): void
    {
        $admin = $this->buatPengguna(['administrator']);
        $pasienA = Pasien::factory()->create(['nama_lengkap' => 'Pasien Pertama']);
        $pasienB = Pasien::factory()->create(['nama_lengkap' => 'Pasien Kedua']);

        Kunjungan::query()->create([
            'id_pasien' => $pasienA->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 1,
            'status_kunjungan' => StatusKunjungan::Selesai,
        ]);

        Kunjungan::query()->create([
            'id_pasien' => $pasienB->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 2,
            'status_kunjungan' => StatusKunjungan::Selesai,
        ]);

        $rentang = [
            'dari' => today()->toDateString(),
            'sampai' => today()->toDateString(),
        ];

        $this->actingAs($admin)
            ->get(route('laporan.index', array_merge($rentang, ['sort' => 'nomor_antrean', 'direction' => 'asc'])))
            ->assertOk()
            ->assertSee('data-mobile-sort-form', false)
            ->assertSee('data-sticky-root', false)
            ->assertSee('data-sticky-hint', false)
            ->assertSee('data-sticky-table-wrap', false)
            ->assertSee('data-sticky-table', false)
            ->assertSeeInOrder(['Pasien Pertama', 'Pasien Kedua']);

        $this->actingAs($admin)
            ->get(route('laporan.index', array_merge($rentang, ['sort' => 'nomor_antrean', 'direction' => 'desc'])))
            ->assertOk()
            ->assertSeeInOrder(['Pasien Kedua', 'Pasien Pertama']);
    }

    public function test_fragmen_ajax_filter_search_mensinkronkan_sort_mobile_kartu_dan_tabel_desktop(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);

        Pasien::factory()->create(['nama_lengkap' => 'Zaki Pratama']);
        Pasien::factory()->create(['nama_lengkap' => 'Andi Wijaya']);

        $respons = $this->actingAs($resepsionis)
            ->withHeader('X-Filter-Search', '1')
            ->get(route('pasien.index', ['sort' => 'nama_lengkap', 'direction' => 'asc']));

        $respons->assertOk()
            ->assertSee('data-filter-results', false)
            ->assertSee('data-mobile-sort-form', false)
            ->assertSee('data-mobile-sort-direction', false)
            ->assertSee('direction=desc', false)
            ->assertSee('data-mobile-card', false)
            ->assertSeeInOrder(['Andi Wijaya', 'Zaki Pratama', 'Andi Wijaya', 'Zaki Pratama']);
    }
}
