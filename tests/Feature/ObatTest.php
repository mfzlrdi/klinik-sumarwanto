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
}
