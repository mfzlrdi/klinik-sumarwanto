<?php

namespace Tests\Feature;

use App\Enums\StatusKunjungan;
use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\Obat;
use App\Models\Pasien;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatPengguna;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use MembuatPengguna, RefreshDatabase;

    public function test_dashboard_administrator_menampilkan_pemantauan_stok_tim_dan_grafik_area(): void
    {
        $admin = $this->buatPengguna(['administrator']);
        $dokter = $this->buatPengguna(['dokter'], ['nama_lengkap' => 'dr. Sumarwanto']);
        Dokter::query()->create([
            'id_pengguna' => $dokter->id_pengguna,
            'nomor_sip' => 'SIP-001',
            'status_aktif' => true,
        ]);
        $this->buatPengguna(['resepsionis'], ['nama_lengkap' => 'Rina Amelia']);

        Obat::factory()->create([
            'nama_obat' => 'Paracetamol',
            'kekuatan_obat' => '500 mg',
            'bentuk_sediaan' => 'Tablet',
            'satuan_obat' => 'strip',
            'stok' => 6,
            'stok_minimum' => 10,
        ]);

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Stok obat perlu dipantau')
            ->assertSee('Paracetamol 500 mg')
            ->assertSee('Stok:')
            ->assertSee('6 strip')
            ->assertSee('Min:')
            ->assertSee('(60%)')
            ->assertSee('Menipis')
            ->assertSee('stok=perlu_restock', false)
            ->assertSee('Tim praktik hari ini')
            ->assertSee('Tindak lanjut resep')
            ->assertSee('dr. Sumarwanto')
            ->assertSee('Rina Amelia')
            ->assertSee('Dokter umum')
            ->assertSee('Resepsionis')
            ->assertSee('Kunjungan praktik')
            ->assertSee('dibanding periode sebelumnya')
            ->assertSee('data-grafik-area', false)
            ->assertSee('data-bar-periode', false)
            ->assertSee('data-bar-total', false)
            ->assertSee('Kelola stok obat')
            ->assertSee('pasien baru bulan ini')
            ->assertSee('menunggu tindak lanjut')
            ->assertSee('1 dokter · 1 resepsionis')
            ->assertSee('viewBox="0 0 120 36"', false)
            ->assertSee('30 hari');
    }

    public function test_dashboard_dokter_menampilkan_grafik_area_tanpa_pemantauan_stok(): void
    {
        $dokter = $this->buatPengguna(['dokter']);
        $pasien = Pasien::factory()->create();

        for ($i = 1; $i <= 6; $i++) {
            Kunjungan::query()->create([
                'id_pasien' => $pasien->id_pasien,
                'tanggal_kunjungan' => today(),
                'nomor_antrean' => $i,
                'status_kunjungan' => StatusKunjungan::Menunggu,
            ]);
        }

        $this->actingAs($dokter)->get('/dashboard')
            ->assertOk()
            ->assertSeeInOrder(['Menunggu dipanggil', 'Ruang Periksa', 'Menunggu giliran', 'Urutan pasien berikutnya yang menunggu dipanggil.', 'Kunjungan praktik'])
            ->assertSee('A-001')
            ->assertSee('A-006')
            ->assertSee('6 antrean')
            ->assertSee('Panggil Pasien Berikutnya')
            ->assertSee('Berikutnya')
            ->assertSee('h-[240px]', false)
            ->assertSee('% dari pasien hari ini')
            ->assertSee('selesai · ')
            ->assertDontSee('Stok obat perlu dipantau')
            ->assertDontSee('Tim praktik hari ini');
    }

    public function test_dashboard_resepsionis_menampilkan_stok_dan_grafik_area(): void
    {
        $resepsionis = $this->buatPengguna(['resepsionis']);
        Obat::factory()->create(['stok' => 4, 'stok_minimum' => 10]);

        $this->actingAs($resepsionis)->get('/dashboard')
            ->assertOk()
            ->assertSee('Kunjungan praktik')
            ->assertSee('Stok obat perlu dipantau')
            ->assertSee('menunggu dipanggil')
            ->assertSee('% dari antrean hari ini')
            ->assertDontSee('Kelola stok obat')
            ->assertDontSee('Tim praktik hari ini');
    }

    public function test_navbar_menampilkan_tombol_layar_penuh_dengan_shortcut(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('data-layar-penuh', false)
            ->assertSee('aria-keyshortcuts="F"', false)
            ->assertSee('data-ikon-sidebar', false)
            ->assertSee('panel-left-close', false)
            ->assertSee('layar-penuh-masuk', false)
            ->assertSee('navbar-jam', false)
            ->assertSee('navbar-bell', false)
            ->assertSee('navbar-dropdown', false)
            ->assertSee('Layar penuh');
    }

    public function test_grafik_area_menghitung_kunjungan_tujuh_dan_tiga_puluh_hari(): void
    {
        $admin = $this->buatPengguna(['administrator']);
        $pasien = Pasien::factory()->create();

        foreach ([0, 1, 3, 10] as $selisihHari) {
            Kunjungan::query()->create([
                'id_pasien' => $pasien->id_pasien,
                'tanggal_kunjungan' => today()->subDays($selisihHari),
                'nomor_antrean' => 1,
                'status_kunjungan' => StatusKunjungan::Selesai,
            ]);
        }

        $response = $this->actingAs($admin)->get('/dashboard')->assertOk();

        $response->assertSee('data-grafik-area', false);
        $ini = $response->viewData('grafikArea');
        $this->assertSame(3, $ini['tujuh']['total']);
        $this->assertSame(4, $ini['tigaPuluh']['total']);
    }

    public function test_sinkronisasi_status_stok_dashboard_dan_katalog_obat(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        $habis = Obat::factory()->create([
            'nama_obat' => 'Ibuprofen',
            'kekuatan_obat' => '400 mg',
            'bentuk_sediaan' => null,
            'satuan_obat' => 'tablet',
            'stok' => 0,
            'stok_minimum' => 10,
            'status_aktif' => true,
        ]);
        $diBawahMin = Obat::factory()->create([
            'nama_obat' => 'Vitamin C',
            'kekuatan_obat' => '500 mg',
            'bentuk_sediaan' => null,
            'satuan_obat' => 'tablet',
            'stok' => 8,
            'stok_minimum' => 10,
            'status_aktif' => true,
        ]);
        $diBatasMin = Obat::factory()->create([
            'nama_obat' => 'Antasida DOEN',
            'kekuatan_obat' => '200 mg',
            'bentuk_sediaan' => null,
            'satuan_obat' => 'tablet',
            'stok' => 10,
            'stok_minimum' => 10,
            'status_aktif' => true,
        ]);
        $aman = Obat::factory()->create([
            'nama_obat' => 'Amlodipine',
            'kekuatan_obat' => '5 mg',
            'bentuk_sediaan' => null,
            'satuan_obat' => 'tablet',
            'stok' => 12,
            'stok_minimum' => 10,
            'status_aktif' => true,
        ]);

        // Dashboard menampilkan stok 0 (Habis), stok 8 (Menipis 80%), dan stok 10 (Menipis 100%), tidak menampilkan stok 12 (Tersedia)
        $respDashboard = $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('3 jenis perlu restock.')
            ->assertSeeInOrder([$habis->namaLengkap(), $diBawahMin->namaLengkap(), $diBatasMin->namaLengkap()])
            ->assertSee('Habis')
            ->assertSee('Menipis')
            ->assertSee('(0%)')
            ->assertSee('(80%)')
            ->assertSee('(100%)')
            ->assertDontSee('(Mendekati batas)')
            ->assertDontSee($aman->namaLengkap());

        $this->assertSame(3, $respDashboard->viewData('obatMenipis')['total']);

        // Katalog Obat memakai aturan SSOT ketat stok <= stok_minimum yang 100% identik
        $respKatalog = $this->actingAs($admin)->get(route('obat.index', ['stok' => 'perlu_restock']))
            ->assertOk()
            ->assertSee($habis->nama_obat)
            ->assertSee($diBawahMin->nama_obat)
            ->assertSee($diBatasMin->nama_obat)
            ->assertDontSee($aman->nama_obat);

        $this->assertSame([
            'semua' => 4,
            'perlu_restock' => 3,
            'habis' => 1,
            'menipis' => 2,
            'stok_menipis' => 2,
            'tersedia' => 1,
        ], $respKatalog->viewData('ringkasanStok'));

        $this->actingAs($admin)->get(route('obat.index', ['stok' => 'menipis']))
            ->assertOk()
            ->assertSee($diBawahMin->nama_obat)
            ->assertSee($diBatasMin->nama_obat)
            ->assertDontSee($habis->nama_obat)
            ->assertDontSee($aman->nama_obat);

        $this->actingAs($admin)->get(route('obat.index', ['stok' => 'tersedia']))
            ->assertOk()
            ->assertSee($aman->nama_obat)
            ->assertDontSee($habis->nama_obat)
            ->assertDontSee($diBawahMin->nama_obat)
            ->assertDontSee($diBatasMin->nama_obat);

        // Form Edit Obat: stok 10 (min 10) berstatus Stok Menipis, stok 12 (min 10) berstatus Tersedia
        $this->actingAs($admin)->get(route('obat.edit', $diBatasMin))
            ->assertOk()
            ->assertSee('Stok Menipis')
            ->assertSee('stok ≤ stok minimum');

        $this->actingAs($admin)->get(route('obat.edit', $aman))
            ->assertOk()
            ->assertSee('Tersedia');
    }

    public function test_dashboard_menampilkan_empty_state_saat_seluruh_stok_aman(): void
    {
        $admin = $this->buatPengguna(['administrator']);

        Obat::factory()->create([
            'nama_obat' => 'Amlodipine',
            'stok' => 13,
            'stok_minimum' => 10,
            'status_aktif' => true,
        ]);

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Semua stok obat dalam kondisi aman')
            ->assertDontSee('Amlodipine');
    }

    public function test_dashboard_dokter_menampilkan_empty_state_saat_tidak_ada_antrean(): void
    {
        $dokter = $this->buatPengguna(['dokter']);

        $this->actingAs($dokter)->get('/dashboard')
            ->assertOk()
            ->assertSee('data-state="kosong"', false)
            ->assertSee('Tidak ada antrean aktif')
            ->assertSee('Belum ada pasien yang menunggu konsultasi hari ini.')
            ->assertSee('0 antrean')
            ->assertSee('Tidak ada antrean menunggu lagi.')
            ->assertSee('Kunjungan praktik');
    }

    public function test_dashboard_dokter_state_after_dipanggil_dan_sinkron_menunggu_giliran(): void
    {
        $dokter = $this->buatPengguna(['dokter']);
        $pasienPertama = Pasien::factory()->create([
            'nama_lengkap' => 'Opan Prasetyo',
            'nomor_rekam_medis' => 'RM-000002',
            'jenis_kelamin' => 'laki_laki',
            'tanggal_lahir' => now()->subYears(62)->format('Y-m-d'),
        ]);
        $pasienKedua = Pasien::factory()->create(['nama_lengkap' => 'Janet Rahmawati']);
        $pasienKetiga = Pasien::factory()->create(['nama_lengkap' => 'Luis Manullang']);

        Kunjungan::query()->create([
            'id_pasien' => $pasienPertama->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 2,
            'keluhan_awal' => 'Pusing dan mual',
            'status_kunjungan' => StatusKunjungan::Dipanggil,
            'dipanggil_pada' => now(),
        ]);

        Kunjungan::query()->create([
            'id_pasien' => $pasienKedua->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 3,
            'keluhan_awal' => 'Batuk kering',
            'status_kunjungan' => StatusKunjungan::Menunggu,
        ]);

        Kunjungan::query()->create([
            'id_pasien' => $pasienKetiga->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 4,
            'status_kunjungan' => StatusKunjungan::Menunggu,
        ]);

        $response = $this->actingAs($dokter)->get('/dashboard')->assertOk();

        $response
            ->assertSee('data-state="dipanggil"', false)
            ->assertSee('Opan Prasetyo')
            ->assertSee('RM-000002')
            ->assertSee('Laki-laki')
            ->assertSee('62 th')
            ->assertSee('Pusing dan mual')
            ->assertSee('Mulai Konsultasi')
            ->assertSee('Panggil Ulang')
            ->assertSee('Kembalikan')
            ->assertSee('Batalkan')
            ->assertSee('data-confirm', false)
            ->assertSee('2 antrean')
            ->assertSee('Janet Rahmawati')
            ->assertSee('Luis Manullang');

        $daftarMenunggu = $response->viewData('menungguGiliran');
        $this->assertCount(2, $daftarMenunggu);
        $this->assertSame([3, 4], $daftarMenunggu->pluck('nomor_antrean')->all());
    }

    public function test_dashboard_dokter_memprioritaskan_state_sedang_konsultasi(): void
    {
        $dokter = $this->buatPengguna(['dokter']);
        $pasienAktif = Pasien::factory()->create(['nama_lengkap' => 'Siti Aminah Pasien']);
        $pasienDipanggil = Pasien::factory()->create(['nama_lengkap' => 'Pasien Terpanggil']);
        $pasienMenunggu = Pasien::factory()->create(['nama_lengkap' => 'Pasien Menunggu']);

        $konsultasi = Kunjungan::query()->create([
            'id_pasien' => $pasienAktif->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 1,
            'keluhan_awal' => 'Demam tinggi',
            'status_kunjungan' => StatusKunjungan::SedangKonsultasi,
            'mulai_konsultasi_pada' => now()->subMinutes(5),
        ]);

        Kunjungan::query()->create([
            'id_pasien' => $pasienDipanggil->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 2,
            'status_kunjungan' => StatusKunjungan::Dipanggil,
            'dipanggil_pada' => now(),
        ]);

        Kunjungan::query()->create([
            'id_pasien' => $pasienMenunggu->id_pasien,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 3,
            'status_kunjungan' => StatusKunjungan::Menunggu,
        ]);

        $response = $this->actingAs($dokter)->get('/dashboard')->assertOk();

        $response
            ->assertSee('data-state="sedang_konsultasi"', false)
            ->assertSee('Siti Aminah Pasien')
            ->assertSee('Lanjutkan Pemeriksaan')
            ->assertSee(route('pemeriksaan.show', $konsultasi), false)
            ->assertSee('1 antrean')
            ->assertSee('Pasien Menunggu');

        $this->assertSame($konsultasi->id_kunjungan, $response->viewData('ruangPeriksa')->id_kunjungan);
        $this->assertSame([3], $response->viewData('menungguGiliran')->pluck('nomor_antrean')->all());
    }

    public function test_alur_lengkap_aksi_ruang_periksa_oleh_dokter_aman_terhadap_transisi_ilegal(): void
    {
        $dokter = $this->buatPengguna(['dokter'], ['nama_lengkap' => 'dr. Sumarwanto']);
        $profilDokter = Dokter::query()->create(['id_pengguna' => $dokter->id_pengguna, 'status_aktif' => true]);

        $pasienPertama = Pasien::factory()->create(['nama_lengkap' => 'Opan Prasetyo']);
        $pasienKedua = Pasien::factory()->create(['nama_lengkap' => 'Janet Rahmawati']);

        $k1 = Kunjungan::query()->create([
            'id_pasien' => $pasienPertama->id_pasien,
            'id_dokter' => $profilDokter->id_dokter,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 1,
            'status_kunjungan' => StatusKunjungan::Menunggu,
        ]);

        $k2 = Kunjungan::query()->create([
            'id_pasien' => $pasienKedua->id_pasien,
            'id_dokter' => $profilDokter->id_dokter,
            'tanggal_kunjungan' => today(),
            'nomor_antrean' => 2,
            'status_kunjungan' => StatusKunjungan::Menunggu,
        ]);

        // Panggil k1
        $this->actingAs($dokter)->postJson(route('kunjungan.panggil', $k1))
            ->assertOk()
            ->assertJsonPath('status', 'dipanggil')
            ->assertJsonPath('pesan', 'Antrean A-001 (Opan Prasetyo) dipanggil.');

        // Tidak boleh memanggil k2 selama k1 masih aktif dipanggil
        $this->actingAs($dokter)->postJson(route('kunjungan.panggil', $k2))
            ->assertStatus(422);
        $this->assertSame('menunggu', $k2->fresh()->status_kunjungan->value);

        // Panggil ulang k1
        $resUlang = $this->actingAs($dokter)->postJson(route('kunjungan.panggil-ulang', $k1))
            ->assertOk()
            ->assertJsonPath('pesan', 'Antrean A-001 (Opan Prasetyo) dipanggil ulang.');
        $this->assertNotEmpty($resUlang->json('dipanggil_pada'));

        // Kembalikan k1 ke menunggu
        $this->actingAs($dokter)->from('/dashboard')->post(route('kunjungan.kembalikan', $k1))
            ->assertRedirect('/dashboard');
        $this->assertSame('menunggu', $k1->fresh()->status_kunjungan->value);

        // Panggil ulang lagi lalu batalkan k1 sebagai dokter
        $this->actingAs($dokter)->postJson(route('kunjungan.panggil', $k1))->assertOk();
        $this->actingAs($dokter)->from('/dashboard')->post(route('kunjungan.batalkan', $k1), [
            'alasan_pembatalan' => 'Dibatalkan oleh dokter dari ruang periksa.',
        ])->assertRedirect('/dashboard');
        $this->assertSame('dibatalkan', $k1->fresh()->status_kunjungan->value);

        // Sekarang k2 dapat dipanggil dan dilanjutkan ke pemeriksaan
        $this->actingAs($dokter)->postJson(route('kunjungan.panggil', $k2))->assertOk();
        $this->actingAs($dokter)->post(route('kunjungan.mulai-konsultasi', $k2), ['lanjut' => 1])
            ->assertRedirect(route('pemeriksaan.show', $k2));
        $this->assertSame('sedang_konsultasi', $k2->fresh()->status_kunjungan->value);
    }

    public function test_kartu_kpi_tiga_peran_memiliki_tema_bloom_backdrop_dan_tautan_sesuai_hak_akses(): void
    {
        $admin = $this->buatPengguna(['administrator']);
        $dokter = $this->buatPengguna(['dokter']);
        $resepsionis = $this->buatPengguna(['resepsionis']);
        $hariIni = today()->format('Y-m-d');

        $skenario = [
            [
                'pengguna' => $admin,
                'watermark' => ['users', 'calendar-check', 'shield-check', 'pill'],
                'ekstra' => ['Stok obat perlu dipantau', 'Tim praktik hari ini'],
                'tautan' => [
                    route('pasien.index'),
                    route('kunjungan.index', ['tanggal' => $hariIni]),
                    route('pengguna.index'),
                    route('resep.index', ['status' => 'difinalisasi']),
                ],
            ],
            [
                'pengguna' => $dokter,
                'watermark' => ['clock', 'users', 'stethoscope', 'check-circle-2'],
                'ekstra' => ['Ruang Periksa', 'Menunggu giliran', 'proporsi hari ini'],
                'tautan' => [
                    route('kunjungan.index', ['tanggal' => $hariIni, 'status' => 'menunggu']),
                    route('kunjungan.index', ['tanggal' => $hariIni]),
                    route('kunjungan.index', ['tanggal' => $hariIni, 'status' => 'sedang_konsultasi']),
                    route('kunjungan.index', ['tanggal' => $hariIni, 'status' => 'selesai']),
                ],
            ],
            [
                'pengguna' => $resepsionis,
                'watermark' => ['users', 'clipboard-list', 'activity', 'check-circle-2'],
                'ekstra' => ['Stok obat perlu dipantau', 'proporsi hari ini'],
                'tautan' => [
                    route('pasien.index'),
                    route('kunjungan.index', ['tanggal' => $hariIni]),
                    route('kunjungan.index', ['tanggal' => $hariIni, 'status' => 'selesai']),
                ],
            ],
        ];

        foreach ($skenario as $item) {
            $resp = $this->actingAs($item['pengguna'])->get('/dashboard')->assertOk();

            foreach ([
                'kpi-card--amber',
                'kpi-card--sky',
                'kpi-card--teal',
                'kpi-card--violet',
                'kpi-card-bloom',
                'kpi-card-backdrop',
                'kpi-card-motif',
                'kpi-card-title',
                'kpi-card-value',
                'kpi-card-sparkline',
                'kpi-card-subtitle',
                'kpi-card-arrow',
                'tabular-nums',
                'viewBox="0 0 120 36"',
            ] as $token) {
                $resp->assertSee($token, false);
            }

            $resp->assertDontSee('-dots"', false);

            foreach ($item['watermark'] as $ikonWatermark) {
                $resp->assertSee('data-watermark-icon="'.$ikonWatermark.'"', false);
            }

            foreach ($item['ekstra'] as $teks) {
                $resp->assertSee($teks);
            }

            foreach ($item['tautan'] as $url) {
                $resp->assertSee(e($url), false);
                $this->actingAs($item['pengguna'])->get($url)->assertOk();
            }
        }
    }

    public function test_dashboard_tiga_peran_memuat_font_inter_terscope_tanpa_mengubah_halaman_lain(): void
    {
        $this->get('/masuk')
            ->assertOk()
            ->assertDontSee('data-dashboard-font-inter', false)
            ->assertDontSee('dashboard-inter', false);

        $admin = $this->buatPengguna(['administrator']);
        $dokter = $this->buatPengguna(['dokter']);
        $resepsionis = $this->buatPengguna(['resepsionis']);

        foreach ([$admin, $dokter, $resepsionis] as $pengguna) {
            $this->actingAs($pengguna)->get('/dashboard')
                ->assertOk()
                ->assertSee('https://fonts.googleapis.com', false)
                ->assertSee('https://fonts.gstatic.com', false)
                ->assertSee('data-dashboard-font-inter', false)
                ->assertSee('Inter:opsz,wght@14..32,400..800&display=swap', false)
                ->assertSee('class="dashboard-inter" data-page="dashboard"', false);
        }

        foreach (['/pasien', '/kunjungan', '/obat'] as $ruteNonDashboard) {
            $this->actingAs($admin)->get($ruteNonDashboard)
                ->assertOk()
                ->assertDontSee('data-dashboard-font-inter', false)
                ->assertDontSee('dashboard-inter', false);
        }
    }
}
