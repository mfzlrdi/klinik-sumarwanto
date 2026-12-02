<?php

namespace Tests\Feature;

use App\Enums\StatusPemenuhan;
use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\Notifikasi;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\PemenuhanResep;
use App\Models\Pengguna;
use App\Models\Resep;
use App\Models\RincianPenyerahanObat;
use App\Models\RincianResep;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class PenyerahanStokObatTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    /**
     * @param  list<array{obat: Obat, jumlah: int}>  $items
     * @return array{resepsionis: Pengguna, dokter: Pengguna, pemenuhan: PemenuhanResep, rincian: list<RincianResep>}
     */
    private function siapkanPemenuhanSiap(array $items, StatusPemenuhan $status = StatusPemenuhan::SiapDiserahkan): array
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $dokter = $this->buatPengguna(['dokter']);
        $profilDokter = Dokter::query()->create(['id_pengguna' => $dokter->id_pengguna, 'status_aktif' => true]);
        $pasien = Pasien::factory()->create();

        $kunjungan = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'id_dokter' => $profilDokter->id_dokter,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 1,
            'status_kunjungan' => 'selesai',
        ]);

        $resep = Resep::query()->create([
            'id_kunjungan' => $kunjungan->id_kunjungan,
            'id_dokter' => $profilDokter->id_dokter,
            'nomor_resep' => 'R-STOK-'.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT),
            'status_resep' => 'difinalisasi',
            'difinalisasi_pada' => now(),
        ]);

        $rincianDaftar = [];
        foreach ($items as $item) {
            /** @var Obat $obat */
            $obat = $item['obat'];
            $rincianDaftar[] = $resep->rincianResep()->create([
                'id_obat' => $obat->id_obat,
                'nama_obat_saat_diresepkan' => $obat->namaLengkap(),
                'kekuatan_saat_diresepkan' => $obat->kekuatan_obat,
                'bentuk_sediaan_saat_diresepkan' => $obat->bentuk_sediaan,
                'dosis' => '1 x 500 mg',
                'jumlah_diresepkan' => $item['jumlah'],
                'satuan_jumlah' => $obat->satuan_obat,
            ]);
        }

        $pemenuhan = $resep->pemenuhanResep()->create([
            'status_pemenuhan' => $status->value,
        ]);

        return [
            'resepsionis' => $resepsionis,
            'dokter' => $dokter,
            'pemenuhan' => $pemenuhan,
            'rincian' => $rincianDaftar,
        ];
    }

    public function test_penyerahan_valid_mengurangi_stok_obat_secara_otomatis_dan_menyelesaikan_tindak_lanjut(): void
    {
        $amoxicillin = Obat::factory()->create([
            'nama_obat' => 'Amoxicillin',
            'kekuatan_obat' => '500 mg',
            'bentuk_sediaan' => 'Kapsul',
            'satuan_obat' => 'kapsul',
            'stok' => 28,
            'stok_minimum' => 10,
        ]);

        $konteks = $this->siapkanPemenuhanSiap([
            ['obat' => $amoxicillin, 'jumlah' => 15],
        ]);

        $rincian = $konteks['rincian'][0];
        $pemenuhan = $konteks['pemenuhan'];

        $this->actingAs($konteks['resepsionis'])
            ->post(route('pemenuhan.serahkan', $pemenuhan), [
                'jumlah' => [$rincian->id_rincian_resep => 15],
                'catatan_penyerahan' => 'Diserahkan lengkap ke pasien.',
            ])
            ->assertRedirect(route('pemenuhan.show', $pemenuhan))
            ->assertSessionHasNoErrors();

        $this->assertSame(13, $amoxicillin->fresh()->stok);
        $this->assertSame(StatusPemenuhan::SelesaiDiserahkan, $pemenuhan->fresh()->status_pemenuhan);
        $this->assertDatabaseHas('rincian_penyerahan_obat', [
            'id_pemenuhan_resep' => $pemenuhan->id_pemenuhan_resep,
            'id_rincian_resep' => $rincian->id_rincian_resep,
            'jumlah_diserahkan' => 15,
        ]);
        $this->assertDatabaseHas('notifikasi', [
            'id_pengguna_penerima' => $konteks['dokter']->id_pengguna,
            'jenis_notifikasi' => 'penyerahan_obat',
        ]);

        $admin = $this->buatPengguna(['administrator']);

        $this->actingAs($admin)
            ->get(route('obat.index'))
            ->assertOk()
            ->assertSee('13 kapsul')
            ->assertSee('Tersedia');
    }

    public function test_penyerahan_melebihi_stok_ditolak_dengan_pesan_spesifik_dan_rollback_atomik(): void
    {
        $amoxicillin = Obat::factory()->create([
            'nama_obat' => 'Amoxicillin',
            'kekuatan_obat' => '500 mg',
            'bentuk_sediaan' => 'Kapsul',
            'satuan_obat' => 'kapsul',
            'stok' => 28,
            'stok_minimum' => 10,
        ]);

        $paracetamol = Obat::factory()->create([
            'nama_obat' => 'Paracetamol',
            'kekuatan_obat' => '500 mg',
            'bentuk_sediaan' => 'Tablet',
            'satuan_obat' => 'tablet',
            'stok' => 8,
            'stok_minimum' => 10,
        ]);

        $konteks = $this->siapkanPemenuhanSiap([
            ['obat' => $amoxicillin, 'jumlah' => 15],
            ['obat' => $paracetamol, 'jumlah' => 9],
        ]);

        $rincianAmox = $konteks['rincian'][0];
        $rincianPct = $konteks['rincian'][1];
        $pemenuhan = $konteks['pemenuhan'];

        $respons = $this->actingAs($konteks['resepsionis'])
            ->from(route('pemenuhan.show', $pemenuhan))
            ->post(route('pemenuhan.serahkan', $pemenuhan), [
                'jumlah' => [
                    $rincianAmox->id_rincian_resep => 15,
                    $rincianPct->id_rincian_resep => 9,
                ],
            ]);

        $respons->assertRedirect(route('pemenuhan.show', $pemenuhan))
            ->assertSessionHasErrors(["jumlah.{$rincianPct->id_rincian_resep}"]);

        $pesanError = session('errors')->first("jumlah.{$rincianPct->id_rincian_resep}");
        $this->assertStringContainsString('Paracetamol 500 mg Tablet', $pesanError);
        $this->assertStringContainsString('diminta: 9 tablet', $pesanError);
        $this->assertStringContainsString('tersedia: 8 tablet', $pesanError);

        // Pastikan seluruh transaksi ter-rollback atomik: Amoxicillin juga tidak berkurang.
        $this->assertSame(8, $paracetamol->fresh()->stok);
        $this->assertSame(28, $amoxicillin->fresh()->stok);
        $this->assertSame(0, RincianPenyerahanObat::query()->count());
        $this->assertSame(StatusPemenuhan::SiapDiserahkan, $pemenuhan->fresh()->status_pemenuhan);
    }

    public function test_submit_ulang_penyerahan_yang_sudah_selesai_ditolak_secara_idempoten(): void
    {
        $amoxicillin = Obat::factory()->create([
            'nama_obat' => 'Amoxicillin',
            'kekuatan_obat' => '500 mg',
            'bentuk_sediaan' => 'Kapsul',
            'satuan_obat' => 'kapsul',
            'stok' => 28,
            'stok_minimum' => 10,
        ]);

        $konteks = $this->siapkanPemenuhanSiap([
            ['obat' => $amoxicillin, 'jumlah' => 15],
        ]);

        $rincian = $konteks['rincian'][0];
        $pemenuhan = $konteks['pemenuhan'];

        $this->actingAs($konteks['resepsionis'])
            ->post(route('pemenuhan.serahkan', $pemenuhan), [
                'jumlah' => [$rincian->id_rincian_resep => 15],
            ])
            ->assertRedirect(route('pemenuhan.show', $pemenuhan))
            ->assertSessionHasNoErrors();

        $this->assertSame(13, $amoxicillin->fresh()->stok);
        $this->assertSame(StatusPemenuhan::SelesaiDiserahkan, $pemenuhan->fresh()->status_pemenuhan);

        // Simulasi double click / resubmit POST ulang
        $this->actingAs($konteks['resepsionis'])
            ->from(route('pemenuhan.show', $pemenuhan))
            ->post(route('pemenuhan.serahkan', $pemenuhan), [
                'jumlah' => [$rincian->id_rincian_resep => 15],
            ])
            ->assertRedirect(route('pemenuhan.show', $pemenuhan))
            ->assertSessionHasErrors('penyerahan');

        $this->assertSame(13, $amoxicillin->fresh()->stok);
        $this->assertSame(1, RincianPenyerahanObat::query()->count());
    }

    public function test_penyerahan_sebagian_bertahap_dan_penolakan_melebihi_sisa_resep(): void
    {
        $amoxicillin = Obat::factory()->create([
            'nama_obat' => 'Amoxicillin',
            'kekuatan_obat' => '500 mg',
            'bentuk_sediaan' => 'Kapsul',
            'satuan_obat' => 'kapsul',
            'stok' => 28,
            'stok_minimum' => 10,
        ]);

        $konteks = $this->siapkanPemenuhanSiap([
            ['obat' => $amoxicillin, 'jumlah' => 15],
        ]);

        $rincian = $konteks['rincian'][0];
        $pemenuhan = $konteks['pemenuhan'];

        // Tahap 1: serahkan 10 kapsul
        $this->actingAs($konteks['resepsionis'])
            ->post(route('pemenuhan.serahkan', $pemenuhan), [
                'jumlah' => [$rincian->id_rincian_resep => 10],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(18, $amoxicillin->fresh()->stok);
        $this->assertSame(StatusPemenuhan::DiserahkanSebagian, $pemenuhan->fresh()->status_pemenuhan);

        // Coba serahkan semua bernilai 0
        $this->actingAs($konteks['resepsionis'])
            ->post(route('pemenuhan.serahkan', $pemenuhan), [
                'jumlah' => [$rincian->id_rincian_resep => 0],
            ])
            ->assertSessionHasErrors('penyerahan');

        $this->assertSame(18, $amoxicillin->fresh()->stok);

        // Coba serahkan 6 kapsul (melebihi sisa 5, walau stok masih 18)
        $this->actingAs($konteks['resepsionis'])
            ->post(route('pemenuhan.serahkan', $pemenuhan), [
                'jumlah' => [$rincian->id_rincian_resep => 6],
            ])
            ->assertSessionHasErrors(["jumlah.{$rincian->id_rincian_resep}"]);

        $this->assertSame(18, $amoxicillin->fresh()->stok);

        // Tahap 2: serahkan sisa 5 kapsul
        $this->actingAs($konteks['resepsionis'])
            ->post(route('pemenuhan.serahkan', $pemenuhan), [
                'jumlah' => [$rincian->id_rincian_resep => 5],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(13, $amoxicillin->fresh()->stok);
        $this->assertSame(StatusPemenuhan::SelesaiDiserahkan, $pemenuhan->fresh()->status_pemenuhan);
    }

    public function test_penyerahan_duplikat_obat_dalam_satu_resep_divalidasi_agregat_terhadap_stok(): void
    {
        $paracetamol = Obat::factory()->create([
            'nama_obat' => 'Paracetamol',
            'kekuatan_obat' => '500 mg',
            'bentuk_sediaan' => 'Tablet',
            'satuan_obat' => 'tablet',
            'stok' => 8,
            'stok_minimum' => 10,
        ]);

        $konteks = $this->siapkanPemenuhanSiap([
            ['obat' => $paracetamol, 'jumlah' => 5],
            ['obat' => $paracetamol, 'jumlah' => 4],
        ]);

        $r1 = $konteks['rincian'][0];
        $r2 = $konteks['rincian'][1];
        $pemenuhan = $konteks['pemenuhan'];

        $this->actingAs($konteks['resepsionis'])
            ->post(route('pemenuhan.serahkan', $pemenuhan), [
                'jumlah' => [
                    $r1->id_rincian_resep => 5,
                    $r2->id_rincian_resep => 4,
                ],
            ])
            ->assertSessionHasErrors(["jumlah.{$r1->id_rincian_resep}", "jumlah.{$r2->id_rincian_resep}"]);

        $this->assertSame(8, $paracetamol->fresh()->stok);
        $this->assertSame(0, RincianPenyerahanObat::query()->count());
    }

    public function test_penyerahan_memicu_notifikasi_stok_menipis_atau_habis_ke_administrator(): void
    {
        $admin = $this->buatPengguna(['administrator']);
        $paracetamol = Obat::factory()->create([
            'nama_obat' => 'Paracetamol',
            'kekuatan_obat' => '500 mg',
            'bentuk_sediaan' => 'Tablet',
            'satuan_obat' => 'tablet',
            'stok' => 12,
            'stok_minimum' => 10,
        ]);

        $konteks = $this->siapkanPemenuhanSiap([
            ['obat' => $paracetamol, 'jumlah' => 4],
        ]);

        $rincian = $konteks['rincian'][0];
        $pemenuhan = $konteks['pemenuhan'];

        $this->actingAs($konteks['resepsionis'])
            ->post(route('pemenuhan.serahkan', $pemenuhan), [
                'jumlah' => [$rincian->id_rincian_resep => 4],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(8, $paracetamol->fresh()->stok);
        $this->assertDatabaseHas('notifikasi', [
            'id_pengguna_penerima' => $admin->id_pengguna,
            'jenis_notifikasi' => 'stok_obat_menipis',
        ]);

        $notifikasi = Notifikasi::query()
            ->where('id_pengguna_penerima', $admin->id_pengguna)
            ->where('jenis_notifikasi', 'stok_obat_menipis')
            ->firstOrFail();

        $this->assertStringContainsString('Paracetamol 500 mg Tablet (sisa 8 tablet)', $notifikasi->pesan_notifikasi);
    }

    public function test_validasi_stok_negatif_peringatan_stok_resep_dan_indikator_ui(): void
    {
        $admin = $this->buatPengguna(['administrator']);
        $amoxicillin = Obat::factory()->create([
            'nama_obat' => 'Amoxicillin',
            'kekuatan_obat' => '500 mg',
            'bentuk_sediaan' => 'Kapsul',
            'satuan_obat' => 'kapsul',
            'stok' => 28,
            'stok_minimum' => 10,
        ]);
        $paracetamol = Obat::factory()->create([
            'nama_obat' => 'Paracetamol',
            'kekuatan_obat' => '500 mg',
            'bentuk_sediaan' => 'Tablet',
            'satuan_obat' => 'tablet',
            'stok' => 8,
            'stok_minimum' => 10,
        ]);
        $ibuprofen = Obat::factory()->create([
            'nama_obat' => 'Ibuprofen',
            'kekuatan_obat' => '400 mg',
            'bentuk_sediaan' => 'Tablet',
            'satuan_obat' => 'tablet',
            'stok' => 0,
            'stok_minimum' => 10,
        ]);

        // Katalog obat menolak stok negatif saat create maupun update
        $this->actingAs($admin)->post(route('obat.store'), [
            'nama_obat' => 'Cetirizine',
            'satuan_obat' => 'tablet',
            'stok' => -5,
        ])->assertSessionHasErrors('stok');

        $this->actingAs($admin)->put(route('obat.update', $paracetamol), [
            'nama_obat' => 'Paracetamol',
            'kekuatan_obat' => '500 mg',
            'bentuk_sediaan' => 'Tablet',
            'satuan_obat' => 'tablet',
            'stok' => -1,
            'stok_minimum' => 10,
        ])->assertSessionHasErrors('stok');

        $this->assertSame(8, $paracetamol->fresh()->stok);

        // Katalog obat menampilkan stok dan badge status
        $this->actingAs($admin)->get(route('obat.index'))
            ->assertOk()
            ->assertSee('28 kapsul')
            ->assertSee('Tersedia')
            ->assertSee('8 tablet')
            ->assertSee('Stok Menipis')
            ->assertSee('0 tablet')
            ->assertSee('Habis');

        // Halaman tindak lanjut menampilkan stok tersedia dan badge "Stok Tidak Cukup"
        $konteks = $this->siapkanPemenuhanSiap([
            ['obat' => $amoxicillin, 'jumlah' => 15],
            ['obat' => $paracetamol, 'jumlah' => 9],
        ]);

        $this->actingAs($konteks['resepsionis'])
            ->get(route('pemenuhan.show', $konteks['pemenuhan']))
            ->assertOk()
            ->assertSee('Stok tersedia:')
            ->assertSee('28 kapsul')
            ->assertSee('8 tablet')
            ->assertSee('Stok Tidak Cukup');

        // Form resep menampilkan peringatan stok bila jumlah diresepkan melebihi stok
        $pasien = Pasien::factory()->create();
        $kunjungan = Kunjungan::query()->create([
            'id_pasien' => $pasien->id_pasien,
            'id_dokter' => $konteks['dokter']->dokter?->id_dokter,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 9,
            'status_kunjungan' => 'dipanggil',
        ]);

        $this->actingAs($konteks['dokter'])
            ->get(route('pemeriksaan.show', ['kunjungan' => $kunjungan, 'tab' => 'resep']))
            ->assertOk()
            ->assertSee('data-stok="8"', false)
            ->assertSee('Habis (0)');

        $this->actingAs($konteks['dokter'])
            ->post(route('resep.store', $kunjungan), [
                'konteks' => 'pemeriksaan',
                'rincian' => [[
                    'id_obat' => $paracetamol->id_obat,
                    'dosis' => '1 tablet',
                    'jumlah_diresepkan' => 9,
                ]],
            ])
            ->assertRedirect(route('pemeriksaan.show', ['kunjungan' => $kunjungan, 'tab' => 'resep']))
            ->assertSessionHas('peringatan_stok_resep');
    }
}
