<?php

namespace App\Services;

use App\Enums\JenisNotifikasi;
use App\Enums\StatusPemenuhan;
use App\Enums\StatusResep;
use App\Models\Obat;
use App\Models\PemenuhanResep;
use App\Models\Pengguna;
use App\Models\Resep;
use App\Models\RincianResep;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LayananPenyerahanObat
{
    public function __construct(private readonly LayananNotifikasi $notifikasi) {}

    /**
     * Catat penyerahan obat secara atomik dengan validasi status, sisa resep,
     * penguncian baris stok obat, dan pengurangan stok anti-minus.
     *
     * @param  array<int|string, int|string>  $jumlahPerRincian
     * @return array{pemenuhan: PemenuhanResep, obat_menipis: list<Obat>, item_diserahkan: int}
     *
     * @throws ValidationException
     */
    public function serahkan(
        PemenuhanResep $pemenuhanResep,
        array $jumlahPerRincian,
        ?string $catatanPenyerahan,
        Pengguna $petugas,
    ): array {
        return DB::transaction(function () use ($pemenuhanResep, $jumlahPerRincian, $catatanPenyerahan, $petugas): array {
            $terkunci = PemenuhanResep::query()
                ->lockForUpdate()
                ->findOrFail($pemenuhanResep->id_pemenuhan_resep);

            if ($terkunci->status_pemenuhan === StatusPemenuhan::SelesaiDiserahkan) {
                throw ValidationException::withMessages([
                    'penyerahan' => 'Penyerahan untuk resep ini sudah selesai diproses dan tidak dapat dicatat ulang.',
                ]);
            }

            if (! in_array($terkunci->status_pemenuhan, [StatusPemenuhan::SiapDiserahkan, StatusPemenuhan::DiserahkanSebagian], true)) {
                throw ValidationException::withMessages([
                    'penyerahan' => 'Status tindak lanjut saat ini ('.($terkunci->status_pemenuhan?->label() ?? '-').') tidak mengizinkan pencatatan penyerahan obat.',
                ]);
            }

            $resep = $terkunci->resep()->with('rincianResep')->first();

            if ($resep === null || $resep->status_resep === StatusResep::Dibatalkan) {
                throw ValidationException::withMessages([
                    'penyerahan' => 'Resep sudah dibatalkan sehingga obat tidak dapat diserahkan.',
                ]);
            }

            /** @var list<array{rincian: RincianResep, jumlah: int}> $itemDiproses */
            $itemDiproses = [];
            /** @var array<int, int> $totalDimintaPerObat */
            $totalDimintaPerObat = [];
            /** @var array<int, list<int>> $rincianIdsPerObat */
            $rincianIdsPerObat = [];
            /** @var array<string, string> $errors */
            $errors = [];

            foreach ($resep->rincianResep as $rincian) {
                $jumlah = (int) ($jumlahPerRincian[$rincian->id_rincian_resep] ?? 0);

                if ($jumlah <= 0) {
                    continue;
                }

                $sisa = max(0, $rincian->jumlah_diresepkan - $rincian->totalTerserahkan());
                $satuan = $rincian->satuan_jumlah ?: 'unit';

                if ($jumlah > $sisa) {
                    $errors["jumlah.{$rincian->id_rincian_resep}"] = "Jumlah penyerahan {$rincian->nama_obat_saat_diresepkan} melebihi sisa resep (diminta: {$jumlah} {$satuan}, sisa: {$sisa} {$satuan}).";

                    continue;
                }

                if ($rincian->id_obat === null) {
                    $errors["jumlah.{$rincian->id_rincian_resep}"] = "Obat {$rincian->nama_obat_saat_diresepkan} tidak lagi terhubung ke katalog obat sehingga tidak dapat diserahkan dari stok klinik.";

                    continue;
                }

                $idObat = (int) $rincian->id_obat;
                $itemDiproses[] = ['rincian' => $rincian, 'jumlah' => $jumlah];
                $totalDimintaPerObat[$idObat] = ($totalDimintaPerObat[$idObat] ?? 0) + $jumlah;
                $rincianIdsPerObat[$idObat][] = (int) $rincian->id_rincian_resep;
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            if ($itemDiproses === []) {
                throw ValidationException::withMessages([
                    'penyerahan' => 'Masukkan minimal 1 jumlah obat yang akan diserahkan.',
                ]);
            }

            $idObatTerkait = array_keys($totalDimintaPerObat);
            sort($idObatTerkait);

            $daftarObat = Obat::query()
                ->whereIn('id_obat', $idObatTerkait)
                ->orderBy('id_obat')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_obat');

            /** @var array<string, string> $errorsStok */
            $errorsStok = [];

            foreach ($totalDimintaPerObat as $idObat => $totalDiminta) {
                $obat = $daftarObat->get($idObat);

                if ($obat === null) {
                    foreach ($rincianIdsPerObat[$idObat] as $idRincian) {
                        $errorsStok["jumlah.{$idRincian}"] = 'Data obat di katalog tidak ditemukan sehingga penyerahan dibatalkan.';
                    }

                    continue;
                }

                if ($obat->stok < $totalDiminta) {
                    $satuanObat = $obat->satuan_obat ?: 'unit';
                    $pesan = "Stok {$obat->namaLengkap()} tidak mencukupi (diminta: {$totalDiminta} {$satuanObat}, tersedia: {$obat->stok} {$satuanObat}).";

                    foreach ($rincianIdsPerObat[$idObat] as $idRincian) {
                        $errorsStok["jumlah.{$idRincian}"] = $pesan;
                    }
                }
            }

            if ($errorsStok !== []) {
                throw ValidationException::withMessages($errorsStok);
            }

            /** @var list<Obat> $obatMenipis */
            $obatMenipis = [];
            /** @var list<array{obat: string, sebelum: string, sesudah: string}> $perubahanStok */
            $perubahanStok = [];
            $statusAwal = $terkunci->status_pemenuhan?->value ?? 'siap_diserahkan';

            foreach ($totalDimintaPerObat as $idObat => $totalDiminta) {
                /** @var Obat $obatAsal */
                $obatAsal = $daftarObat->get($idObat);
                $stokSebelum = $obatAsal->stok;

                $terubah = Obat::query()
                    ->where('id_obat', $idObat)
                    ->where('stok', '>=', $totalDiminta)
                    ->decrement('stok', $totalDiminta);

                if ($terubah === 0) {
                    $obatGagal = $daftarObat->get($idObat);

                    throw ValidationException::withMessages([
                        'penyerahan' => 'Stok '.($obatGagal?->namaLengkap() ?? 'obat').' tidak lagi mencukupi saat diproses.',
                    ]);
                }

                /** @var Obat $obatSegar */
                $obatSegar = $daftarObat->get($idObat);
                $obatSegar->refresh();
                $satuanLog = $obatSegar->satuan_obat ?: 'unit';

                $perubahanStok[] = [
                    'obat' => $obatSegar->namaLengkap(),
                    'sebelum' => "{$stokSebelum} {$satuanLog}",
                    'sesudah' => "{$obatSegar->stok} {$satuanLog}",
                ];

                if ($obatSegar->status_aktif && $obatSegar->statusStok() !== 'tersedia') {
                    $obatMenipis[] = $obatSegar;
                }
            }

            foreach ($itemDiproses as $item) {
                $terkunci->penyerahan()->create([
                    'id_rincian_resep' => $item['rincian']->id_rincian_resep,
                    'jumlah_diserahkan' => $item['jumlah'],
                    'id_pengguna_penyerah' => $petugas->id_pengguna,
                    'diserahkan_pada' => now(),
                    'catatan_penyerahan' => $catatanPenyerahan,
                ]);
            }

            $statusBaru = $this->statusPenyerahan($resep);

            $terkunci->forceFill([
                'status_pemenuhan' => $statusBaru,
                'id_pengguna_penanggung_jawab' => $petugas->id_pengguna,
                'selesai_diproses_pada' => $statusBaru === StatusPemenuhan::SelesaiDiserahkan->value
                    ? now()
                    : $terkunci->selesai_diproses_pada,
            ])->save();

            return [
                'pemenuhan' => $terkunci->fresh(),
                'obat_menipis' => $obatMenipis,
                'item_diserahkan' => count($itemDiproses),
                'dari' => $statusAwal,
                'perubahan_stok' => $perubahanStok,
            ];
        });
    }

    /**
     * Kirim notifikasi ke administrator aktif apabila penyerahan membuat stok menipis atau habis.
     *
     * @param  list<Obat>  $obatMenipis
     */
    public function beriTahuStokMenipis(PemenuhanResep $pemenuhanResep, array $obatMenipis): void
    {
        if ($obatMenipis === []) {
            return;
        }

        $penerima = Pengguna::query()
            ->where('status_aktif', true)
            ->whereHas('peran', fn ($q) => $q->where('nama_peran', 'administrator'))
            ->get();

        if ($penerima->isEmpty()) {
            return;
        }

        $daftarRingkas = collect($obatMenipis)->map(function (Obat $obat): string {
            $satuan = $obat->satuan_obat ?: 'unit';

            return $obat->stok <= 0
                ? "{$obat->namaLengkap()} (habis: 0 {$satuan})"
                : "{$obat->namaLengkap()} (sisa {$obat->stok} {$satuan})";
        })->all();

        $jumlahHabis = collect($obatMenipis)->filter(fn (Obat $obat): bool => $obat->stok <= 0)->count();
        $nomorResep = $pemenuhanResep->resep?->nomor_resep ?? '-';
        $pesan = "Penyerahan resep {$nomorResep} membuat stok menipis pada: ".implode(', ', $daftarRingkas).'.';

        foreach ($penerima as $admin) {
            $this->notifikasi->kirim(
                $admin,
                JenisNotifikasi::StokObatMenipis,
                $jumlahHabis > 0 ? 'Stok obat habis / menipis' : 'Stok obat menipis',
                $pesan,
                [
                    'id_resep' => $pemenuhanResep->id_resep,
                    'jumlah' => count($obatMenipis),
                    'habis' => $jumlahHabis,
                    'daftar' => $daftarRingkas,
                ],
            );
        }
    }

    private function statusPenyerahan(Resep $resep): string
    {
        foreach ($resep->rincianResep as $rincian) {
            if ($rincian->totalTerserahkan() < $rincian->jumlah_diresepkan) {
                return StatusPemenuhan::DiserahkanSebagian->value;
            }
        }

        return StatusPemenuhan::SelesaiDiserahkan->value;
    }
}
