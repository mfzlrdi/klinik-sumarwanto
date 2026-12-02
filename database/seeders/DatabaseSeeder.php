<?php

namespace Database\Seeders;

use App\Models\Dokter;
use App\Models\Obat;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $peran = $this->seedPeran();
        $this->seedPengguna($peran);
        $this->seedObat();
    }

    /**
     * @return array<string, Peran>
     */
    private function seedPeran(): array
    {
        return collect([
            'dokter' => 'Mengakses antrean dan dokumentasi pemeriksaan klinis.',
            'resepsionis' => 'Mengelola administrasi pasien dan pendaftaran kunjungan.',
            'administrator' => 'Mengelola konfigurasi dan akses administratif sistem.',
        ])->mapWithKeys(fn (string $keterangan, string $nama): array => [
            $nama => Peran::updateOrCreate(
                ['nama_peran' => $nama],
                ['keterangan_peran' => $keterangan],
            ),
        ])->all();
    }

    /**
     * @param  array<string, Peran>  $peran
     */
    private function seedPengguna(array $peran): void
    {
        $dokter = Pengguna::updateOrCreate(
            ['alamat_email' => 'dokter@praktik.test'],
            ['nama_lengkap' => 'dr. Sumarwanto', 'kata_sandi' => Hash::make('DokterDemo123!'), 'status_aktif' => true],
        );
        $dokter->peran()->sync([$peran['dokter']->id_peran, $peran['administrator']->id_peran]);

        $resepsionis = Pengguna::updateOrCreate(
            ['alamat_email' => 'resepsionis@praktik.test'],
            ['nama_lengkap' => 'Siti Aminah', 'kata_sandi' => Hash::make('ResepsionisDemo123!'), 'status_aktif' => true],
        );
        $resepsionis->peran()->sync([$peran['resepsionis']->id_peran]);

        $admin = Pengguna::updateOrCreate(
            ['alamat_email' => 'admin@praktik.test'],
            ['nama_lengkap' => 'Admin Praktik', 'kata_sandi' => Hash::make('AdminDemo123!'), 'status_aktif' => true],
        );
        $admin->peran()->sync([$peran['administrator']->id_peran]);

        Dokter::updateOrCreate(
            ['id_pengguna' => $dokter->id_pengguna],
            ['nomor_sip' => 'SIP-001/2026', 'nomor_telepon_profesional' => '081200000001', 'status_aktif' => true],
        );
    }

    private function seedObat(): void
    {
        $daftar = [
            ['Paracetamol', '500 mg', 'Tablet', 'tablet'],
            ['Paracetamol', '120 mg/5 ml', 'Sirup', 'botol'],
            ['Ibuprofen', '400 mg', 'Tablet', 'tablet'],
            ['Asam Mefenamat', '500 mg', 'Tablet', 'tablet'],
            ['Natrium Diklofenak', '50 mg', 'Tablet', 'tablet'],
            ['Amoxicillin', '500 mg', 'Kapsul', 'kapsul'],
            ['Amoxicillin', '125 mg/5 ml', 'Sirup kering', 'botol'],
            ['Azitromisin', '500 mg', 'Tablet', 'tablet'],
            ['Cefadroxil', '500 mg', 'Kapsul', 'kapsul'],
            ['Ciprofloxacin', '500 mg', 'Tablet', 'tablet'],
            ['Metronidazol', '500 mg', 'Tablet', 'tablet'],
            ['Kotrimoksazol', '480 mg', 'Tablet', 'tablet'],
            ['Cetirizine', '10 mg', 'Tablet', 'tablet'],
            ['Loratadine', '10 mg', 'Tablet', 'tablet'],
            ['Chlorpheniramine', '4 mg', 'Tablet', 'tablet'],
            ['Dexamethasone', '0.5 mg', 'Tablet', 'tablet'],
            ['Ambroxol', '30 mg', 'Tablet', 'tablet'],
            ['Ambroxol', '15 mg/5 ml', 'Sirup', 'botol'],
            ['Salbutamol', '2 mg', 'Tablet', 'tablet'],
            ['Salbutamol', '100 mcg', 'Inhaler', 'inhaler'],
            ['Dextromethorphan', '15 mg/5 ml', 'Sirup', 'botol'],
            ['Guaifenesin', '100 mg/5 ml', 'Sirup', 'botol'],
            ['Prednison', '5 mg', 'Tablet', 'tablet'],
            ['Omeprazole', '20 mg', 'Kapsul', 'kapsul'],
            ['Lansoprazole', '30 mg', 'Kapsul', 'kapsul'],
            ['Antasida DOEN', '200 mg', 'Tablet kunyah', 'tablet'],
            ['Domperidone', '10 mg', 'Tablet', 'tablet'],
            ['Ondansetron', '4 mg', 'Tablet', 'tablet'],
            ['Oralit', '200 ml', 'Serbuk', 'sachet'],
            ['Loperamide', '2 mg', 'Tablet', 'tablet'],
            ['Bisacodyl', '5 mg', 'Tablet', 'tablet'],
            ['Amlodipine', '5 mg', 'Tablet', 'tablet'],
            ['Captopril', '25 mg', 'Tablet', 'tablet'],
            ['Bisoprolol', '5 mg', 'Tablet', 'tablet'],
            ['Simvastatin', '20 mg', 'Tablet', 'tablet'],
            ['Furosemide', '40 mg', 'Tablet', 'tablet'],
            ['Aspirin', '80 mg', 'Tablet', 'tablet'],
            ['Metformin', '500 mg', 'Tablet', 'tablet'],
            ['Glimepiride', '2 mg', 'Tablet', 'tablet'],
            ['Allopurinol', '100 mg', 'Tablet', 'tablet'],
            ['Vitamin C', '500 mg', 'Tablet', 'tablet'],
            ['Vitamin B Complex', '100 mg', 'Tablet', 'tablet'],
            ['Vitamin D3', '1000 IU', 'Tablet', 'tablet'],
            ['Zinc', '20 mg', 'Tablet', 'tablet'],
            ['Ferosulfat', '200 mg', 'Tablet', 'tablet'],
            ['Kalsium Laktat', '500 mg', 'Tablet', 'tablet'],
            ['Hidrokortison', '1%', 'Krim', 'tube'],
            ['Ketoconazole', '2%', 'Krim', 'tube'],
            ['Gentamicin', '0.1%', 'Salep', 'tube'],
            ['Betametason', '0.1%', 'Krim', 'tube'],
            ['Povidone Iodine', '10%', 'Larutan', 'botol'],
            ['Chloramphenicol', '0.5%', 'Salep mata', 'tube'],
            ['Ketoprofen', '2.5%', 'Gel', 'tube'],
            ['OBH Combi', '100 ml', 'Sirup', 'botol'],
        ];

        foreach ($daftar as $indeks => [$nama, $kekuatan, $bentuk, $satuan]) {
            Obat::updateOrCreate(
                ['nama_obat' => $nama, 'kekuatan_obat' => $kekuatan, 'bentuk_sediaan' => $bentuk],
                ['satuan_obat' => $satuan, 'stok' => 8 + (($indeks % 6) * 4), 'stok_minimum' => 10, 'status_aktif' => true],
            );
        }
    }
}
