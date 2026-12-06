<?php

namespace Tests\Feature;

use App\Models\Obat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class ObatTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    public function test_obat_duplikat_ditolak_dengan_pesan_validasi(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        Obat::query()->create([
            'nama_obat' => 'Oralit',
            'kekuatan_obat' => '200 ml',
            'bentuk_sediaan' => 'Serbuk',
            'satuan_obat' => 'Sachet',
            'stok' => 30,
            'stok_minimum' => 10,
            'status_aktif' => true,
        ]);

        $this->actingAs($admin)->post('/obat', [
            'nama_obat' => 'Oralit',
            'kekuatan_obat' => '200 ml',
            'bentuk_sediaan' => 'Serbuk',
            'satuan_obat' => 'Sachet',
            'stok' => 30,
            'stok_minimum' => 10,
        ])->assertSessionHasErrors('nama_obat');

        $this->assertSame(1, Obat::query()->where('nama_obat', 'Oralit')->count());
    }

    public function test_administrator_dapat_menambah_obat_nonaktif_dari_form_baru(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        $this->actingAs($admin)->get(route('obat.create'))
            ->assertOk()
            ->assertSee('Nama obat (generik/dagang)')
            ->assertSee('Satuan jumlah')
            ->assertSee('Stok tersedia')
            ->assertSee('Stok minimum')
            ->assertSee('Tersedia untuk diresepkan')
            ->assertSee('Obat nonaktif tidak tampil di katalog resep dokter.')
            ->assertSee('Simpan Obat');

        $this->actingAs($admin)->post('/obat', [
            'nama_obat' => 'Ambroxol',
            'kekuatan_obat' => '15 mg/5 ml',
            'bentuk_sediaan' => 'Sirup',
            'satuan_obat' => 'botol',
            'status_aktif' => '0',
        ])->assertRedirect(route('obat.index'));

        $obat = Obat::query()->where('nama_obat', 'Ambroxol')->firstOrFail();

        $this->assertSame('botol', $obat->satuan_obat);
        $this->assertFalse($obat->status_aktif);
    }

    public function test_form_edit_obat_menampilkan_toggle_aktif(): void
    {
        $admin = $this->buatPengguna(['administrator']);
        $obat = Obat::factory()->create(['nama_obat' => 'Ambroxol', 'status_aktif' => true]);

        $this->actingAs($admin)->get("/obat/{$obat->id_obat}/edit")
            ->assertOk()
            ->assertSee('Ambroxol')
            ->assertSee('Tersedia untuk diresepkan')
            ->assertSee('Simpan Obat')
            ->assertSee('value="1"', false);
    }

    public function test_satuan_obat_wajib_diisi(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        $this->actingAs($admin)->post('/obat', [
            'nama_obat' => 'Ambroxol',
        ])->assertSessionHasErrors('satuan_obat');
    }

    public function test_stok_obat_tersimpan_dan_memakai_nilai_bawaan(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        $this->actingAs($admin)->post('/obat', [
            'nama_obat' => 'Ambroxol',
            'satuan_obat' => 'strip',
            'stok' => 12,
            'stok_minimum' => 8,
        ])->assertRedirect(route('obat.index'));

        $obat = Obat::query()->where('nama_obat', 'Ambroxol')->firstOrFail();
        $this->assertSame(12, $obat->stok);
        $this->assertSame(8, $obat->stok_minimum);

        $this->actingAs($admin)->post('/obat', [
            'nama_obat' => 'Cetirizine',
            'satuan_obat' => 'tablet',
        ])->assertRedirect(route('obat.index'));

        $baru = Obat::query()->where('nama_obat', 'Cetirizine')->firstOrFail();
        $this->assertSame(0, $baru->stok);
        $this->assertSame(10, $baru->stok_minimum);
    }

    public function test_katalog_obat_dapat_difilter_dan_diurutkan_berdasarkan_stok_dan_status(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        Obat::factory()->create([
            'nama_obat' => 'Amoxicillin',
            'stok' => 28,
            'stok_minimum' => 10,
            'status_aktif' => true,
        ]);
        Obat::factory()->create([
            'nama_obat' => 'Paracetamol',
            'stok' => 8,
            'stok_minimum' => 10,
            'status_aktif' => true,
        ]);
        Obat::factory()->create([
            'nama_obat' => 'Ibuprofen',
            'stok' => 0,
            'stok_minimum' => 10,
            'status_aktif' => true,
        ]);
        Obat::factory()->create([
            'nama_obat' => 'Vitamin C Lama',
            'stok' => 50,
            'stok_minimum' => 10,
            'status_aktif' => false,
        ]);

        // Filter habis
        $this->actingAs($admin)->get(route('obat.index', ['stok' => 'habis']))
            ->assertOk()
            ->assertSee('Ibuprofen')
            ->assertDontSee('Paracetamol')
            ->assertDontSee('Amoxicillin');

        // Filter menipis
        $this->actingAs($admin)->get(route('obat.index', ['stok' => 'menipis']))
            ->assertOk()
            ->assertSee('Paracetamol')
            ->assertDontSee('Ibuprofen')
            ->assertDontSee('Amoxicillin');

        // Filter perlu_restock (gabungan habis + menipis)
        $this->actingAs($admin)->get(route('obat.index', ['stok' => 'perlu_restock']))
            ->assertOk()
            ->assertSee('Ibuprofen')
            ->assertSee('Paracetamol')
            ->assertDontSee('Amoxicillin');

        // Filter status nonaktif
        $this->actingAs($admin)->get(route('obat.index', ['status' => 'nonaktif']))
            ->assertOk()
            ->assertSee('Vitamin C Lama')
            ->assertDontSee('Amoxicillin');

        // Urutkan prioritas restock: Ibuprofen (0) -> Paracetamol (8) -> Amoxicillin (28) -> Vitamin C Lama (50)
        $this->actingAs($admin)->get(route('obat.index', ['urut' => 'prioritas_restock']))
            ->assertOk()
            ->assertSeeInOrder(['Ibuprofen', 'Paracetamol', 'Amoxicillin', 'Vitamin C Lama']);

        // Urutkan stok terbanyak
        $this->actingAs($admin)->get(route('obat.index', ['urut' => 'stok_desc']))
            ->assertOk()
            ->assertSeeInOrder(['Vitamin C Lama', 'Amoxicillin', 'Paracetamol', 'Ibuprofen']);
    }

    public function test_seeder_dan_migrasi_menggunakan_satuan_botol_untuk_seluruh_obat_sirup(): void
    {
        $this->seed();

        $obatSirup = Obat::query()
            ->where(function ($query): void {
                $query->whereRaw("LOWER(COALESCE(bentuk_sediaan, '')) LIKE ?", ['%sirup%'])
                    ->orWhereRaw("LOWER(COALESCE(bentuk_sediaan, '')) LIKE ?", ['%suspensi%']);
            })
            ->get();

        $this->assertGreaterThanOrEqual(6, $obatSirup->count());

        foreach ($obatSirup as $obat) {
            $this->assertSame('botol', $obat->satuan_obat, "Obat {$obat->namaLengkap()} harus bersatuan botol.");
        }

        $this->assertSame(0, Obat::query()->whereRaw("LOWER(COALESCE(satuan_obat, '')) = ?", ['ml'])->count());
        $this->assertDatabaseHas('obat', [
            'nama_obat' => 'Amoxicillin',
            'kekuatan_obat' => '125 mg/5 ml',
            'bentuk_sediaan' => 'Sirup kering',
            'satuan_obat' => 'botol',
        ]);
        $this->assertDatabaseHas('obat', [
            'nama_obat' => 'Paracetamol',
            'kekuatan_obat' => '120 mg/5 ml',
            'bentuk_sediaan' => 'Sirup',
            'satuan_obat' => 'botol',
        ]);
    }

    public function test_ssot_status_stok_boundary_cases_dan_sinkronisasi_sidebar_halaman_notifikasi(): void
    {
        $admin = $this->buatPengguna(['administrator']);
        $resepsionis = $this->buatPengguna(['resepsionis']);

        // 1. Aktif, stok = 0, min = 10 -> Habis & Perlu Restock
        $habis = Obat::factory()->create([
            'nama_obat' => 'Ibuprofen Habis',
            'stok' => 0,
            'stok_minimum' => 10,
            'status_aktif' => true,
        ]);
        // 2. Aktif, stok = 10, min = 10 -> Stok Menipis & Perlu Restock
        $batasTepat = Obat::factory()->create([
            'nama_obat' => 'Amoxicillin Batas',
            'stok' => 10,
            'stok_minimum' => 10,
            'status_aktif' => true,
        ]);
        // 3. Aktif, stok = 11, min = 10 -> Tersedia (BUKAN Perlu Restock)
        $diAtasSatu = Obat::factory()->create([
            'nama_obat' => 'Amlodipine',
            'stok' => 11,
            'stok_minimum' => 10,
            'status_aktif' => true,
        ]);
        // 4. Aktif, stok = 0, min = 0 -> Habis (BUKAN Stok Menipis)
        $minNolHabis = Obat::factory()->create([
            'nama_obat' => 'Salep Min Nol',
            'stok' => 0,
            'stok_minimum' => 0,
            'status_aktif' => true,
        ]);
        // 5. Aktif, stok = 1, min = 0 -> Tersedia
        $minNolTersedia = Obat::factory()->create([
            'nama_obat' => 'Tetes Mata Min Nol',
            'stok' => 1,
            'stok_minimum' => 0,
            'status_aktif' => true,
        ]);
        // 6. Nonaktif, stok = 0, min = 10 -> TIDAK masuk badge sidebar, Perlu Restock, maupun notifikasi
        $nonaktifHabis = Obat::factory()->create([
            'nama_obat' => 'Obat Lama Nonaktif',
            'stok' => 0,
            'stok_minimum' => 10,
            'status_aktif' => false,
        ]);

        // Cek status SSOT langsung di Model
        $this->assertSame('habis', $habis->statusStok());
        $this->assertSame('menipis', $batasTepat->statusStok());
        $this->assertSame('tersedia', $diAtasSatu->statusStok());
        $this->assertSame('habis', $minNolHabis->statusStok());
        $this->assertSame('tersedia', $minNolTersedia->statusStok());

        // Total aktif perlu restock = 3 (Ibuprofen Habis, Amoxicillin Batas, Salep Min Nol)
        // Habis = 2, Stok Menipis = 1, Tersedia = 2
        $respObat = $this->actingAs($admin)->get(route('obat.index'))->assertOk();
        $ringkasan = $respObat->viewData('ringkasanStok');

        $this->assertSame(6, $ringkasan['semua']);
        $this->assertSame(3, $ringkasan['perlu_restock']);
        $this->assertSame(2, $ringkasan['habis']);
        $this->assertSame(1, $ringkasan['menipis']);
        $this->assertSame(2, $ringkasan['tersedia']);
        $this->assertSame($ringkasan['perlu_restock'], $ringkasan['habis'] + $ringkasan['menipis']);

        // Tab Perlu Restock tidak menampilkan Amlodipine (11 > 10) maupun Obat Lama Nonaktif
        $this->actingAs($admin)->get(route('obat.index', ['stok' => 'perlu_restock']))
            ->assertOk()
            ->assertSee('Ibuprofen Habis')
            ->assertSee('Amoxicillin Batas')
            ->assertSee('Salep Min Nol')
            ->assertDontSee('Amlodipine')
            ->assertDontSee('Obat Lama Nonaktif');

        // Badge sidebar SSR & JSON /notifikasi/terbaru 100% identik = 3
        $this->assertMatchesRegularExpression(
            '/data-sidebar-badge="katalog_obat"[^>]*data-badge-angka="3"/',
            $respObat->getContent()
        );
        $this->actingAs($admin)->getJson('/notifikasi/terbaru')
            ->assertOk()
            ->assertJsonPath('sidebar_badges.katalog_obat', 3);

        // Notifikasi stok oleh resepsionis melaporkan angka SSOT yang 100% identik (3 perlu restock: 1 menipis dan 2 habis)
        $this->actingAs($resepsionis)->post('/stok/notifikasi')->assertRedirect();
        $this->assertDatabaseHas('notifikasi', [
            'id_pengguna_penerima' => $admin->id_pengguna,
            'jenis_notifikasi' => 'stok_obat_menipis',
            'pesan_notifikasi' => 'Resepsionis melaporkan 3 jenis obat perlu restock (1 menipis dan 2 habis). Periksa katalog obat.',
        ]);

        // Restock Amoxicillin Batas dari 10 -> 15: angka tab & badge sidebar langsung turun bersamaan menjadi 2
        $this->actingAs($admin)->put(route('obat.update', $batasTepat), [
            'nama_obat' => $batasTepat->nama_obat,
            'kekuatan_obat' => $batasTepat->kekuatan_obat,
            'bentuk_sediaan' => $batasTepat->bentuk_sediaan,
            'satuan_obat' => $batasTepat->satuan_obat,
            'stok' => 15,
            'stok_minimum' => 10,
            'status_aktif' => '1',
        ])->assertRedirect(route('obat.index'));

        $respSesudah = $this->actingAs($admin)->get(route('obat.index'))->assertOk();
        $this->assertSame(2, $respSesudah->viewData('ringkasanStok')['perlu_restock']);
        $this->actingAs($admin)->getJson('/notifikasi/terbaru')
            ->assertOk()
            ->assertJsonPath('sidebar_badges.katalog_obat', 2);
        $this->assertSame(2, Obat::query()->aktif()->perluRestock()->count());
        $this->assertFalse($nonaktifHabis->status_aktif);
    }

    public function test_counter_katalog_obat_seragam_dengan_format_menampilkan_x_dari_y_obat(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        // 1. Katalog benar-benar kosong -> Menampilkan 0 dari 0 obat
        $this->actingAs($admin)->get(route('obat.index'))
            ->assertOk()
            ->assertSee('Menampilkan 0 dari 0 obat');

        Obat::factory()->create(['nama_obat' => 'Amoxicillin', 'stok' => 8, 'stok_minimum' => 10, 'status_aktif' => true]);
        Obat::factory()->create(['nama_obat' => 'Amlodipine', 'stok' => 12, 'stok_minimum' => 10, 'status_aktif' => true]);
        Obat::factory()->create(['nama_obat' => 'Ibuprofen', 'stok' => 0, 'stok_minimum' => 10, 'status_aktif' => true]);
        Obat::factory()->create(['nama_obat' => 'Vitamin Lama', 'stok' => 20, 'stok_minimum' => 10, 'status_aktif' => false]);

        // 2. Tanpa filter -> Menampilkan 4 dari 4 obat
        $this->actingAs($admin)->get(route('obat.index'))
            ->assertOk()
            ->assertSee('Menampilkan 4 dari 4 obat');

        // 3. Filter tab Stok Menipis -> Menampilkan 1 dari 4 obat
        $this->actingAs($admin)->get(route('obat.index', ['stok' => 'menipis']))
            ->assertOk()
            ->assertSee('Menampilkan 1 dari 4 obat');

        // 4. Filter pencarian cocok -> Menampilkan 1 dari 4 obat
        $this->actingAs($admin)->get(route('obat.index', ['cari' => 'Amox']))
            ->assertOk()
            ->assertSee('Menampilkan 1 dari 4 obat');

        // 5. Filter dropdown status nonaktif -> Menampilkan 1 dari 4 obat
        $this->actingAs($admin)->get(route('obat.index', ['status' => 'nonaktif']))
            ->assertOk()
            ->assertSee('Menampilkan 1 dari 4 obat');

        // 6. Pencarian tidak cocok -> Menampilkan 0 dari 4 obat
        $this->actingAs($admin)->get(route('obat.index', ['cari' => 'ObatTidakDitemukan']))
            ->assertOk()
            ->assertSee('Menampilkan 0 dari 4 obat');

        // 7. Paginasi per_page=10 dengan 12 obat -> halaman 1 tampil 10 dari 12, halaman 2 tampil 2 dari 12
        for ($i = 1; $i <= 8; $i++) {
            Obat::factory()->create(['nama_obat' => "Obat Tambahan {$i}", 'stok' => 25, 'stok_minimum' => 10, 'status_aktif' => true]);
        }

        $this->actingAs($admin)->get(route('obat.index', ['per_page' => 10]))
            ->assertOk()
            ->assertSee('Menampilkan 10 dari 12 obat');

        $this->actingAs($admin)->get(route('obat.index', ['per_page' => 10, 'page' => 2]))
            ->assertOk()
            ->assertSee('Menampilkan 2 dari 12 obat');

        $this->actingAs($admin)->get(route('obat.index', ['per_page' => 25]))
            ->assertOk()
            ->assertSee('Menampilkan 12 dari 12 obat');
    }
}
