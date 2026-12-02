<?php

namespace Tests\Feature;

use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\Pengguna;
use App\Models\RekamMedis;
use App\Models\Resep;
use App\Services\LayananBreadcrumb;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class PemeriksaanSuratTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    private function dokterAkun(): Pengguna
    {
        $dokter = $this->buatPengguna(['dokter']);
        Dokter::query()->create(['id_pengguna' => $dokter->id_pengguna, 'status_aktif' => true]);

        return $dokter;
    }

    private function kunjungan(Pasien $pasien, string $status = 'sedang_konsultasi', int $nomor = 1): Kunjungan
    {
        return Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => $nomor,
            'status_kunjungan' => $status,
        ]);
    }

    public function test_dokter_dapat_membuka_halaman_pemeriksaan(): void
    {
        $dokter = $this->dokterAkun();
        $pasien = Pasien::factory()->create(['nama_lengkap' => 'Budi Santoso']);
        $kunjungan = $this->kunjungan($pasien);

        $this->actingAs($dokter)->get("/pemeriksaan/{$kunjungan->id_kunjungan}")
            ->assertOk()
            ->assertSee('Pemeriksaan (RME)')
            ->assertSee('Resep Obat')
            ->assertSee('Surat Sakit');
    }

    public function test_resepsionis_tidak_dapat_membuka_halaman_pemeriksaan(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $pasien = Pasien::factory()->create();
        $kunjungan = $this->kunjungan($pasien);

        $this->actingAs($resepsionis)->get("/pemeriksaan/{$kunjungan->id_kunjungan}")->assertForbidden();
    }

    public function test_panggil_mengembalikan_json_nomor_antrean_untuk_suara(): void
    {
        $dokter = $this->dokterAkun();
        $pasien = Pasien::factory()->create();
        $kunjungan = $this->kunjungan($pasien, 'menunggu', 1);

        $this->actingAs($dokter)
            ->postJson("/kunjungan/{$kunjungan->id_kunjungan}/panggil")
            ->assertOk()
            ->assertJsonPath('kode_antrean', 'A-001')
            ->assertJsonPath('status', 'dipanggil')
            ->assertJsonStructure(['kode_antrean', 'nama_dokter', 'status']);
    }

    public function test_monitor_antrean_publik_menampilkan_data_tersamar(): void
    {
        $pasien = Pasien::factory()->create(['nama_lengkap' => 'Budi Santoso']);
        $kunjungan = $this->kunjungan($pasien, 'dipanggil', 1);

        $this->get('/monitor-antrean')->assertOk();

        $this->getJson('/monitor-antrean/data')
            ->assertOk()
            ->assertJsonPath('aktif.kode', 'A-001')
            ->assertJsonPath('aktif.nama', 'Budi S.')
            ->assertJsonMissing(['nama' => 'Budi Santoso']);
    }

    public function test_dokter_membuat_surat_keterangan_sakit_dan_mencetak(): void
    {
        $dokter = $this->dokterAkun();
        $pasien = Pasien::factory()->create();
        $kunjungan = $this->kunjungan($pasien);

        $this->actingAs($dokter)->post("/kunjungan/{$kunjungan->id_kunjungan}/surat-sakit", [
            'tanggal_mulai' => today()->format('Y-m-d'),
            'tanggal_selesai' => today()->addDays(2)->format('Y-m-d'),
            'diagnosa_ringkas' => 'Demam akut',
            'keterangan' => 'Perlu istirahat total.',
            'konteks' => 'pemeriksaan',
        ])->assertRedirect();

        $this->assertDatabaseHas('surat_keterangan_sakit', [
            'id_kunjungan' => $kunjungan->id_kunjungan,
            'diagnosa_ringkas' => 'Demam akut',
        ]);

        $surat = $kunjungan->suratKeteranganSakit()->firstOrFail();

        $this->actingAs($dokter)->get("/surat-sakit/{$surat->id_surat_keterangan_sakit}/cetak")
            ->assertOk()
            ->assertSee('Surat Keterangan Sakit')
            ->assertSee($pasien->nama_lengkap);
    }

    public function test_riwayat_rekam_medis_pasien_menampilkan_pemeriksaan_sebelumnya(): void
    {
        $dokter = $this->dokterAkun();
        $pasien = Pasien::factory()->create();

        $kunjunganLama = $this->kunjungan($pasien, 'selesai', 1);
        $rm = RekamMedis::query()->create([
            'id_kunjungan' => $kunjunganLama->id_kunjungan,
            'hasil_pemeriksaan' => 'Pemeriksaan lama',
            'status_rekam_medis' => 'difinalisasi',
        ]);
        $rm->diagnosa()->create(['nama_diagnosa' => 'Hipertensi', 'jenis_diagnosa' => 'utama']);

        $this->actingAs($dokter)->get("/pasien/{$pasien->id_pasien}/riwayat-rekam-medis")
            ->assertOk()
            ->assertSee('Hipertensi')
            ->assertSee('Riwayat Rekam Medis');
    }

    public function test_halaman_pemeriksaan_membaca_query_tab_valid_dan_mencegah_flicker_server_side(): void
    {
        $dokter = $this->dokterAkun();
        $pasien = Pasien::factory()->create();
        $kunjungan = $this->kunjungan($pasien);

        // Tab Resep aktif sejak render server.
        $this->actingAs($dokter)->get("/pemeriksaan/{$kunjungan->id_kunjungan}?tab=resep")
            ->assertOk()
            ->assertSee('data-tab-awal="resep"', false)
            ->assertSee('data-tab-eksplisit="1"', false)
            ->assertSee("data-tab-storage-key=\"klinik_pemeriksaan_tab_{$kunjungan->id_kunjungan}\"", false)
            ->assertSee('id="panel-resep" data-panel="resep" role="tabpanel" aria-labelledby="tab-resep" class="mt-4 "', false)
            ->assertSee('id="panel-rme" data-panel="rme" role="tabpanel" aria-labelledby="tab-rme" class="mt-4 hidden"', false);

        // Alias surat-sakit dan tab riwayat aktif sejak render server.
        $this->actingAs($dokter)->get("/pemeriksaan/{$kunjungan->id_kunjungan}?tab=surat-sakit")
            ->assertOk()
            ->assertSee('data-tab-awal="surat"', false)
            ->assertSee('id="panel-surat" data-panel="surat" role="tabpanel" aria-labelledby="tab-surat" class="mt-4 "', false);

        $this->actingAs($dokter)->get("/pemeriksaan/{$kunjungan->id_kunjungan}?tab=riwayat")
            ->assertOk()
            ->assertSee('data-tab-awal="riwayat"', false)
            ->assertSee('id="panel-riwayat" data-panel="riwayat" role="tabpanel" aria-labelledby="tab-riwayat" class="mt-4 "', false);

        // Query tab tidak valid fallback aman ke default rme.
        $this->actingAs($dokter)->get("/pemeriksaan/{$kunjungan->id_kunjungan}?tab=acak-tidak-sah")
            ->assertOk()
            ->assertSee('data-tab-awal="rme"', false)
            ->assertSee('data-tab-eksplisit="0"', false);
    }

    public function test_simpan_resep_dan_hapus_surat_di_pemeriksaan_mempertahankan_tab_aktif(): void
    {
        $dokter = $this->dokterAkun();
        $pasien = Pasien::factory()->create();
        $kunjungan = $this->kunjungan($pasien);
        $obat = Obat::factory()->create(['status_aktif' => true]);

        // Simpan resep baru -> redirect tetap membawa ?tab=resep dan active_tab=resep.
        $this->actingAs($dokter)->post("/kunjungan/{$kunjungan->id_kunjungan}/resep", [
            'konteks' => 'pemeriksaan',
            'rincian' => [[
                'id_obat' => $obat->id_obat,
                'dosis' => '1 x 500 mg',
                'jumlah_diresepkan' => 10,
            ]],
        ])
            ->assertRedirect("/pemeriksaan/{$kunjungan->id_kunjungan}?tab=resep")
            ->assertSessionHas('active_tab', 'resep');

        $resep = Resep::query()->where('id_kunjungan', $kunjungan->id_kunjungan)->firstOrFail();

        // Update resep -> redirect tetap membawa ?tab=resep dan active_tab=resep.
        $this->actingAs($dokter)->put("/resep/{$resep->id_resep}", [
            'konteks' => 'pemeriksaan',
            'rincian' => [[
                'id_obat' => $obat->id_obat,
                'dosis' => '3 x 500 mg',
                'jumlah_diresepkan' => 6,
            ]],
        ])
            ->assertRedirect("/pemeriksaan/{$kunjungan->id_kunjungan}?tab=resep")
            ->assertSessionHas('active_tab', 'resep');

        // Finalisasi resep dari pemeriksaan -> flash active_tab=resep.
        $this->actingAs($dokter)
            ->from("/pemeriksaan/{$kunjungan->id_kunjungan}?tab=resep")
            ->post("/resep/{$resep->id_resep}/finalisasi")
            ->assertRedirect("/pemeriksaan/{$kunjungan->id_kunjungan}?tab=resep")
            ->assertSessionHas('active_tab', 'resep');

        // Error validasi resep (bahkan jika dibuka tanpa ?tab=resep) tetap merender tab resep aktif.
        $this->actingAs($dokter)
            ->from("/pemeriksaan/{$kunjungan->id_kunjungan}")
            ->followingRedirects()
            ->post("/kunjungan/{$kunjungan->id_kunjungan}/resep", [
                'konteks' => 'pemeriksaan',
                'rincian' => [],
            ])
            ->assertOk()
            ->assertSee('data-tab-awal="resep"', false)
            ->assertSee('id="panel-resep" data-panel="resep" role="tabpanel" aria-labelledby="tab-resep" class="mt-4 "', false);

        // Error validasi surat sakit tetap merender tab surat aktif.
        $this->actingAs($dokter)
            ->from("/pemeriksaan/{$kunjungan->id_kunjungan}")
            ->followingRedirects()
            ->post("/kunjungan/{$kunjungan->id_kunjungan}/surat-sakit", [
                'konteks' => 'pemeriksaan',
                'tanggal_mulai' => today()->addDays(3)->format('Y-m-d'),
                'tanggal_selesai' => today()->format('Y-m-d'),
            ])
            ->assertOk()
            ->assertSee('data-tab-awal="surat"', false)
            ->assertSee('id="panel-surat" data-panel="surat" role="tabpanel" aria-labelledby="tab-surat" class="mt-4 "', false);

        // Buat surat sakit -> cetak membawa tautan kembali ke ?tab=surat; hapus -> redirect ke ?tab=surat.
        $surat = $kunjungan->suratKeteranganSakit()->create([
            'id_dokter' => $dokter->dokter?->id_dokter,
            'nomor_surat' => 'SKS-TEST-001',
            'tanggal_mulai' => today()->format('Y-m-d'),
            'tanggal_selesai' => today()->addDays(2)->format('Y-m-d'),
        ]);

        $this->actingAs($dokter)->get("/surat-sakit/{$surat->id_surat_keterangan_sakit}/cetak?konteks=pemeriksaan")
            ->assertOk()
            ->assertSee("href=\"/pemeriksaan/{$kunjungan->id_kunjungan}?tab=surat\"", false);

        $this->actingAs($dokter)->delete("/surat-sakit/{$surat->id_surat_keterangan_sakit}")
            ->assertRedirect("/pemeriksaan/{$kunjungan->id_kunjungan}?tab=surat")
            ->assertSessionHas('active_tab', 'surat');
    }

    public function test_perpindahan_tab_dengan_query_tab_tidak_menduplikasi_breadcrumb(): void
    {
        $dokter = $this->dokterAkun();
        $pasien = Pasien::factory()->create();
        $kunjungan = $this->kunjungan($pasien);

        $this->actingAs($dokter)->get('/kunjungan')->assertOk();
        $this->actingAs($dokter)->get("/kunjungan/{$kunjungan->id_kunjungan}")->assertOk();
        $this->actingAs($dokter)->get("/pemeriksaan/{$kunjungan->id_kunjungan}")->assertOk();
        $this->actingAs($dokter)->get("/pemeriksaan/{$kunjungan->id_kunjungan}?tab=resep")->assertOk();
        $this->actingAs($dokter)->get("/pemeriksaan/{$kunjungan->id_kunjungan}?tab=surat")->assertOk();

        $jejak = session(LayananBreadcrumb::KUNCI_SESI, []);

        $pemeriksaanEntries = collect($jejak)->filter(
            fn (array $item): bool => str_starts_with($item['url'], "/pemeriksaan/{$kunjungan->id_kunjungan}")
        );

        $this->assertCount(1, $pemeriksaanEntries);
        $this->assertCount(4, $jejak);
        $this->assertSame("/kunjungan/{$kunjungan->id_kunjungan}", $jejak[2]['url']);
    }

    public function test_tab_surat_sakit_merender_custom_datepicker_durasi_dan_quick_presets(): void
    {
        $dokter = $this->dokterAkun();
        $pasien = Pasien::factory()->create();
        $kunjungan = $this->kunjungan($pasien);

        $hariIni = today()->format('Y-m-d');
        $duaHariLagi = today()->addDays(2)->format('Y-m-d');

        $this->actingAs($dokter)->get("/pemeriksaan/{$kunjungan->id_kunjungan}?tab=surat")
            ->assertOk()
            ->assertDontSee('type="date"', false)
            ->assertSee('data-datepicker-wrapper', false)
            ->assertSee('name="tanggal_mulai"', false)
            ->assertSee('value="'.$hariIni.'"', false)
            ->assertSee('data-range-end="#tanggal_selesai"', false)
            ->assertSee('name="tanggal_selesai"', false)
            ->assertSee('value="'.$duaHariLagi.'"', false)
            ->assertSee('data-range-start="#tanggal_mulai"', false)
            ->assertSee('Durasi istirahat:')
            ->assertSee('3 hari')
            ->assertSee('data-dp-duration-preset="1"', false)
            ->assertSee('data-dp-duration-preset="2"', false)
            ->assertSee('data-dp-duration-preset="3"', false)
            ->assertSee('data-dp-duration-preset="5"', false);
    }
}
