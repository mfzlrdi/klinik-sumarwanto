<?php

namespace App\Services;

use App\Enums\JenisAktivitas;
use App\Enums\StatusKunjungan;
use App\Enums\StatusPemenuhan;
use App\Models\CatatanAktivitas;
use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\PemenuhanResep;
use App\Models\Pengguna;
use App\Models\RekamMedis;
use App\Models\Resep;
use App\Models\SuratKeteranganSakit;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class PenyelesaiCatatanAktivitas
{
    /**
     * Daftar modul/entitas yang dapat difilter di halaman Catatan Aktivitas.
     *
     * @return array<string, string>
     */
    public static function daftarEntitas(): array
    {
        return [
            'kunjungan' => 'Antrean & Kunjungan',
            'pasien' => 'Data Pasien',
            'rekam_medis' => 'Pemeriksaan / RME',
            'resep' => 'Resep Obat',
            'pemenuhan_resep' => 'Tindak Lanjut Obat',
            'surat_keterangan_sakit' => 'Surat Sakit',
            'obat' => 'Katalog Obat',
            'stok_obat' => 'Stok Obat',
            'pengguna' => 'Akun Pengguna',
            'dokter' => 'Profil Dokter',
            'pengaturan_sistem' => 'Pengaturan Sistem',
            'autentikasi' => 'Autentikasi (Login/Logout)',
        ];
    }

    public static function labelEntitas(string $entitas): string
    {
        return self::daftarEntitas()[$entitas] ?? Str::headline(str_replace('_', ' ', $entitas));
    }

    public static function ikonEntitas(string $entitas): string
    {
        return match ($entitas) {
            'kunjungan' => 'clipboard-list',
            'pasien' => 'users',
            'rekam_medis' => 'heart-pulse',
            'resep' => 'pill',
            'pemenuhan_resep' => 'package-check',
            'surat_keterangan_sakit' => 'file-text',
            'obat' => 'pill-bottle',
            'stok_obat' => 'package',
            'pengguna' => 'user-cog',
            'dokter' => 'stethoscope',
            'pengaturan_sistem' => 'settings',
            'autentikasi' => 'log-in',
            default => 'activity',
        };
    }

    /**
     * Batch-resolve seluruh baris log dalam satu halaman pagination tanpa N+1 query.
     *
     * @param  Collection<int, CatatanAktivitas>  $daftarLog
     * @return array<int, array<string, mixed>>
     */
    public function selesaikanKoleksi(Collection $daftarLog): array
    {
        if ($daftarLog->isEmpty()) {
            return [];
        }

        $petaEntitas = $this->muatBatchEntitas($daftarLog);
        /** @var array<int, ?string> $petaFotoPengguna */
        $petaFotoPengguna = [];
        $hasil = [];

        foreach ($daftarLog as $log) {
            $pengguna = $log->pengguna;
            if ($pengguna !== null && ! array_key_exists($pengguna->id_pengguna, $petaFotoPengguna)) {
                $petaFotoPengguna[$pengguna->id_pengguna] = $pengguna->urlFotoProfil();
            }

            $fotoAktor = $pengguna !== null ? $petaFotoPengguna[$pengguna->id_pengguna] : null;
            $hasil[$log->id_log_aktivitas] = $this->formatBaris($log, $petaEntitas, $fotoAktor);
        }

        return $hasil;
    }

    /**
     * @param  Collection<int, CatatanAktivitas>  $daftarLog
     * @return array<string, Collection<int, mixed>>
     */
    private function muatBatchEntitas(Collection $daftarLog): array
    {
        /** @var array<string, list<int>> $idPerTipe */
        $idPerTipe = [];

        foreach ($daftarLog as $log) {
            $id = (int) ($log->id_data_terkait ?? 0);
            if ($id <= 0) {
                continue;
            }

            $kunci = $log->nama_entitas === 'stok_obat' ? 'obat' : $log->nama_entitas;
            $idPerTipe[$kunci][] = $id;
        }

        $hasil = [];

        if (! empty($idPerTipe['obat'])) {
            $hasil['obat'] = Obat::query()
                ->whereIn('id_obat', array_values(array_unique($idPerTipe['obat'])))
                ->get()
                ->keyBy('id_obat');
        }

        if (! empty($idPerTipe['kunjungan'])) {
            $hasil['kunjungan'] = Kunjungan::query()
                ->with('pasien')
                ->whereIn('id_kunjungan', array_values(array_unique($idPerTipe['kunjungan'])))
                ->get()
                ->keyBy('id_kunjungan');
        }

        if (! empty($idPerTipe['pasien'])) {
            $hasil['pasien'] = Pasien::query()
                ->whereIn('id_pasien', array_values(array_unique($idPerTipe['pasien'])))
                ->get()
                ->keyBy('id_pasien');
        }

        if (! empty($idPerTipe['resep'])) {
            $hasil['resep'] = Resep::query()
                ->with('kunjungan.pasien')
                ->whereIn('id_resep', array_values(array_unique($idPerTipe['resep'])))
                ->get()
                ->keyBy('id_resep');
        }

        if (! empty($idPerTipe['pemenuhan_resep'])) {
            $hasil['pemenuhan_resep'] = PemenuhanResep::query()
                ->with('resep.kunjungan.pasien')
                ->whereIn('id_pemenuhan_resep', array_values(array_unique($idPerTipe['pemenuhan_resep'])))
                ->get()
                ->keyBy('id_pemenuhan_resep');
        }

        if (! empty($idPerTipe['rekam_medis'])) {
            $hasil['rekam_medis'] = RekamMedis::query()
                ->with('kunjungan.pasien')
                ->whereIn('id_rekam_medis', array_values(array_unique($idPerTipe['rekam_medis'])))
                ->get()
                ->keyBy('id_rekam_medis');
        }

        if (! empty($idPerTipe['surat_keterangan_sakit'])) {
            $hasil['surat_keterangan_sakit'] = SuratKeteranganSakit::query()
                ->with('kunjungan.pasien')
                ->whereIn('id_surat_keterangan_sakit', array_values(array_unique($idPerTipe['surat_keterangan_sakit'])))
                ->get()
                ->keyBy('id_surat_keterangan_sakit');
        }

        if (! empty($idPerTipe['pengguna'])) {
            $hasil['pengguna'] = Pengguna::query()
                ->whereIn('id_pengguna', array_values(array_unique($idPerTipe['pengguna'])))
                ->get()
                ->keyBy('id_pengguna');
        }

        if (! empty($idPerTipe['dokter'])) {
            $hasil['dokter'] = Dokter::query()
                ->with('pengguna')
                ->whereIn('id_dokter', array_values(array_unique($idPerTipe['dokter'])))
                ->get()
                ->keyBy('id_dokter');
        }

        return $hasil;
    }

    /**
     * @param  array<string, Collection<int, mixed>>  $petaEntitas
     * @return array<string, mixed>
     */
    private function formatBaris(CatatanAktivitas $log, array $petaEntitas, ?string $fotoAktor = null): array
    {
        $entitas = $log->nama_entitas;
        $id = (int) ($log->id_data_terkait ?? 0);
        $ringkasan = is_array($log->ringkasan_perubahan) ? $log->ringkasan_perubahan : [];

        [$judulData, $tautan, $terhapus] = $this->selesaikanTarget($entitas, $id, $ringkasan, $petaEntitas);

        $satuanObat = null;
        if (in_array($entitas, ['obat', 'stok_obat'], true) && $id > 0) {
            /** @var ?Obat $obatTerkait */
            $obatTerkait = ($petaEntitas['obat'] ?? collect())->get($id);
            $satuanObat = $ringkasan['sesudah']['satuan_obat']
                ?? $ringkasan['sebelum']['satuan_obat']
                ?? $obatTerkait?->satuan_obat;
        }

        $diff = $this->susunDiff($entitas, $ringkasan, is_string($satuanObat) ? $satuanObat : null);
        $meta = $this->susunMeta($ringkasan);
        $kalimat = $this->susunKalimat($log, $judulData, $ringkasan, $diff);
        $alasan = is_string($ringkasan['alasan'] ?? null) && trim($ringkasan['alasan']) !== ''
            ? trim($ringkasan['alasan'])
            : null;

        $pengguna = $log->pengguna;
        $namaAktor = $pengguna?->nama_lengkap ?? 'Sistem Otomatis';
        $peranAktor = $pengguna !== null
            ? ($pengguna->peran->pluck('nama_peran')->map(fn (string $p): string => Str::ucfirst($p))->implode(' · ') ?: 'Petugas')
            : 'Sistem';
        $inisialAktor = $pengguna !== null
            ? collect(preg_split('/\s+/', trim(preg_replace('/^dr\.?\s*/i', '', $namaAktor) ?? $namaAktor)) ?: [])
                ->filter()
                ->take(2)
                ->map(fn (string $k): string => mb_strtoupper(mb_substr($k, 0, 1)))
                ->implode('') ?: 'PT'
            : 'SYS';

        return [
            'id_log' => $log->id_log_aktivitas,
            'waktu_relatif' => $log->dibuat_pada?->locale('id')->diffForHumans() ?? '-',
            'waktu_lengkap' => $log->dibuat_pada ? $log->dibuat_pada->locale('id')->translatedFormat('j M Y, H:i').' WIB' : '-',
            'waktu_detail' => $log->dibuat_pada ? $log->dibuat_pada->locale('id')->translatedFormat('l, j F Y · H:i:s').' WIB' : '-',
            'aktor_sistem' => $pengguna === null,
            'aktor_nama' => $namaAktor,
            'aktor_peran' => $peranAktor,
            'aktor_inisial' => $inisialAktor,
            'aktor_foto' => $fotoAktor,
            'jenis_nilai' => $log->jenis_aktivitas?->value ?? 'lainnya',
            'jenis_label' => $log->jenis_aktivitas?->label() ?? Str::ucfirst((string) $log->getRawOriginal('jenis_aktivitas')),
            'jenis_kelas' => $log->jenis_aktivitas?->kelasBadge() ?? 'bg-slate-100 text-slate-600 ring-slate-200',
            'jenis_titik' => $log->jenis_aktivitas?->warnaTitik() ?? 'bg-slate-400',
            'entitas_kode' => $entitas,
            'entitas_label' => self::labelEntitas($entitas),
            'entitas_ikon' => self::ikonEntitas($entitas),
            'id_data' => $id,
            'judul_data' => $judulData,
            'tautan' => $tautan,
            'terhapus' => $terhapus,
            'kalimat' => $kalimat,
            'alasan' => $alasan,
            'diff' => $diff,
            'meta' => $meta,
            'alamat_ip' => $log->alamat_ip ?: 'Internal / Lokal',
            'perangkat' => $this->ringkasPerangkat($log->perangkat),
            'perangkat_mentah' => $log->perangkat,
        ];
    }

    /**
     * @param  array<string, mixed>  $ringkasan
     * @param  array<string, Collection<int, mixed>>  $petaEntitas
     * @return array{0: string, 1: ?string, 2: bool}
     */
    private function selesaikanTarget(string $entitas, int $id, array $ringkasan, array $petaEntitas): array
    {
        $subjekTersimpan = is_string($ringkasan['subjek'] ?? null) && trim($ringkasan['subjek']) !== ''
            ? trim($ringkasan['subjek'])
            : null;

        return match ($entitas) {
            'obat' => $this->targetObat($id, $subjekTersimpan ?? ($ringkasan['nama_obat'] ?? null), $petaEntitas['obat'] ?? collect()),
            'stok_obat' => $this->targetStokObat($id, $subjekTersimpan, $ringkasan, $petaEntitas['obat'] ?? collect()),
            'kunjungan' => $this->targetKunjungan($id, $subjekTersimpan, $ringkasan, $petaEntitas['kunjungan'] ?? collect()),
            'pasien' => $this->targetPasien($id, $subjekTersimpan ?? ($ringkasan['nama_lengkap'] ?? null), $petaEntitas['pasien'] ?? collect()),
            'resep' => $this->targetResep($id, $subjekTersimpan ?? ($ringkasan['nomor_resep'] ?? null), $petaEntitas['resep'] ?? collect()),
            'pemenuhan_resep' => $this->targetPemenuhan($id, $subjekTersimpan, $petaEntitas['pemenuhan_resep'] ?? collect()),
            'rekam_medis' => $this->targetRekamMedis($id, $subjekTersimpan, $petaEntitas['rekam_medis'] ?? collect()),
            'surat_keterangan_sakit' => $this->targetSuratSakit($id, $subjekTersimpan ?? ($ringkasan['nomor_surat'] ?? null), $petaEntitas['surat_keterangan_sakit'] ?? collect()),
            'pengguna' => $this->targetPengguna($id, $subjekTersimpan ?? ($ringkasan['alamat_email'] ?? null), $petaEntitas['pengguna'] ?? collect()),
            'dokter' => $this->targetDokter($id, $subjekTersimpan, $petaEntitas['dokter'] ?? collect()),
            'pengaturan_sistem' => ['Konfigurasi Praktik', route('pengaturan.index'), false],
            'autentikasi' => [$subjekTersimpan ?? 'Sesi Pengguna', null, false],
            default => [$subjekTersimpan ?? ($id > 0 ? "Data #{$id}" : self::labelEntitas($entitas)), null, false],
        };
    }

    /**
     * @param  Collection<int, Obat>  $koleksi
     * @return array{0: string, 1: ?string, 2: bool}
     */
    private function targetObat(int $id, mixed $cadangan, Collection $koleksi): array
    {
        /** @var ?Obat $obat */
        $obat = $koleksi->get($id);
        if ($obat !== null) {
            return [$obat->namaLengkap(), route('obat.edit', $obat), false];
        }

        $nama = is_string($cadangan) && $cadangan !== '' ? $cadangan : "Obat #{$id}";

        return ["{$nama} (telah dihapus)", null, true];
    }

    /**
     * @param  array<string, mixed>  $ringkasan
     * @param  Collection<int, Obat>  $koleksi
     * @return array{0: string, 1: ?string, 2: bool}
     */
    private function targetStokObat(int $id, ?string $cadangan, array $ringkasan, Collection $koleksi): array
    {
        /** @var ?Obat $obat */
        $obat = $id > 0 ? $koleksi->get($id) : null;
        $jumlahJenis = isset($ringkasan['jumlah']) ? (int) $ringkasan['jumlah'] : null;

        if ($jumlahJenis !== null && $jumlahJenis > 1) {
            return ["Stok Obat · {$jumlahJenis} jenis perlu dipantau", route('obat.index', ['stok' => 'perlu_restock']), false];
        }

        if ($obat !== null) {
            return ['Stok Obat · '.$obat->namaLengkap(), route('obat.edit', $obat), false];
        }

        if ($cadangan !== null) {
            return [$cadangan, route('obat.index', ['stok' => 'perlu_restock']), false];
        }

        return ['Pemantauan Stok Obat', route('obat.index', ['stok' => 'perlu_restock']), false];
    }

    /**
     * @param  array<string, mixed>  $ringkasan
     * @param  Collection<int, Kunjungan>  $koleksi
     * @return array{0: string, 1: ?string, 2: bool}
     */
    private function targetKunjungan(int $id, ?string $cadangan, array $ringkasan, Collection $koleksi): array
    {
        /** @var ?Kunjungan $kunjungan */
        $kunjungan = $koleksi->get($id);
        if ($kunjungan !== null) {
            $pasienNama = $kunjungan->pasien?->nama_lengkap;
            $label = 'Kunjungan '.$kunjungan->kodeAntrean().($pasienNama ? ' · '.$pasienNama : '');

            return [$label, route('kunjungan.show', $kunjungan), false];
        }

        if ($cadangan !== null) {
            return ["{$cadangan} (telah dihapus)", null, true];
        }

        $kode = isset($ringkasan['kode_antrean'])
            ? (string) $ringkasan['kode_antrean']
            : (isset($ringkasan['nomor_antrean']) ? 'A-'.str_pad((string) $ringkasan['nomor_antrean'], 3, '0', STR_PAD_LEFT) : "#{$id}");

        return ["Kunjungan {$kode} (telah dihapus)", null, true];
    }

    /**
     * @param  Collection<int, Pasien>  $koleksi
     * @return array{0: string, 1: ?string, 2: bool}
     */
    private function targetPasien(int $id, mixed $cadangan, Collection $koleksi): array
    {
        /** @var ?Pasien $pasien */
        $pasien = $koleksi->get($id);
        if ($pasien !== null) {
            $rm = $pasien->nomor_rekam_medis ? " ({$pasien->nomor_rekam_medis})" : '';

            return [$pasien->nama_lengkap.$rm, route('pasien.show', $pasien), false];
        }

        $nama = is_string($cadangan) && $cadangan !== '' ? $cadangan : "Pasien #{$id}";

        return ["{$nama} (telah dihapus)", null, true];
    }

    /**
     * @param  Collection<int, Resep>  $koleksi
     * @return array{0: string, 1: ?string, 2: bool}
     */
    private function targetResep(int $id, mixed $cadangan, Collection $koleksi): array
    {
        /** @var ?Resep $resep */
        $resep = $koleksi->get($id);
        if ($resep !== null) {
            $pasienNama = $resep->kunjungan?->pasien?->nama_lengkap;

            return ['Resep '.$resep->nomor_resep.($pasienNama ? ' · '.$pasienNama : ''), route('resep.show', $resep), false];
        }

        $nomor = is_string($cadangan) && $cadangan !== '' ? $cadangan : "#{$id}";

        return ["Resep {$nomor} (telah dihapus)", null, true];
    }

    /**
     * @param  Collection<int, PemenuhanResep>  $koleksi
     * @return array{0: string, 1: ?string, 2: bool}
     */
    private function targetPemenuhan(int $id, ?string $cadangan, Collection $koleksi): array
    {
        /** @var ?PemenuhanResep $pemenuhan */
        $pemenuhan = $koleksi->get($id);
        if ($pemenuhan !== null) {
            $nomor = $pemenuhan->resep?->nomor_resep ?? "#{$id}";
            $pasienNama = $pemenuhan->resep?->kunjungan?->pasien?->nama_lengkap;

            return ['Tindak Lanjut '.$nomor.($pasienNama ? ' · '.$pasienNama : ''), route('pemenuhan.show', $pemenuhan), false];
        }

        return [($cadangan ?? "Tindak Lanjut #{$id}").' (telah dihapus)', null, true];
    }

    /**
     * @param  Collection<int, RekamMedis>  $koleksi
     * @return array{0: string, 1: ?string, 2: bool}
     */
    private function targetRekamMedis(int $id, ?string $cadangan, Collection $koleksi): array
    {
        /** @var ?RekamMedis $rm */
        $rm = $koleksi->get($id);
        if ($rm !== null) {
            $antrean = $rm->kunjungan?->kodeAntrean();
            $pasienNama = $rm->kunjungan?->pasien?->nama_lengkap;
            $info = collect([$antrean, $pasienNama])->filter()->implode(' · ');

            return ['Rekam Medis'.($info !== '' ? ' · '.$info : " #{$id}"), route('rekam-medis.show', $rm), false];
        }

        return [($cadangan ?? "Rekam Medis #{$id}").' (telah dihapus)', null, true];
    }

    /**
     * @param  Collection<int, SuratKeteranganSakit>  $koleksi
     * @return array{0: string, 1: ?string, 2: bool}
     */
    private function targetSuratSakit(int $id, mixed $cadangan, Collection $koleksi): array
    {
        /** @var ?SuratKeteranganSakit $surat */
        $surat = $koleksi->get($id);
        if ($surat !== null) {
            $pasienNama = $surat->kunjungan?->pasien?->nama_lengkap;

            return ['Surat '.$surat->nomor_surat.($pasienNama ? ' · '.$pasienNama : ''), route('surat-sakit.cetak', $surat), false];
        }

        $nomor = is_string($cadangan) && $cadangan !== '' ? $cadangan : "#{$id}";

        return ["Surat {$nomor} (telah dihapus)", null, true];
    }

    /**
     * @param  Collection<int, Pengguna>  $koleksi
     * @return array{0: string, 1: ?string, 2: bool}
     */
    private function targetPengguna(int $id, mixed $cadangan, Collection $koleksi): array
    {
        /** @var ?Pengguna $akun */
        $akun = $koleksi->get($id);
        if ($akun !== null) {
            return ["{$akun->nama_lengkap} ({$akun->alamat_email})", route('pengguna.edit', $akun), false];
        }

        $info = is_string($cadangan) && $cadangan !== '' ? $cadangan : "Akun #{$id}";

        return ["{$info} (telah dihapus)", null, true];
    }

    /**
     * @param  Collection<int, Dokter>  $koleksi
     * @return array{0: string, 1: ?string, 2: bool}
     */
    private function targetDokter(int $id, ?string $cadangan, Collection $koleksi): array
    {
        /** @var ?Dokter $dokter */
        $dokter = $koleksi->get($id);
        if ($dokter !== null) {
            $nama = $dokter->pengguna?->nama_lengkap ?? "Dokter #{$id}";

            return ["Profil Dokter · {$nama}", route('dokter.edit', $dokter), false];
        }

        return [($cadangan ?? "Profil Dokter #{$id}").' (telah dihapus)', null, true];
    }

    /**
     * Bangun daftar perbandingan Sebelum -> Sesudah (kompatibel log baru maupun lama).
     *
     * @param  array<string, mixed>  $ringkasan
     * @return list<array{label: string, sebelum: string, sesudah: string}>
     */
    private function susunDiff(string $entitas, array $ringkasan, ?string $satuanObat = null): array
    {
        $baris = [];

        if (is_array($ringkasan['sebelum'] ?? null) || is_array($ringkasan['sesudah'] ?? null)) {
            $sebelum = is_array($ringkasan['sebelum'] ?? null) ? $ringkasan['sebelum'] : [];
            $sesudah = is_array($ringkasan['sesudah'] ?? null) ? $ringkasan['sesudah'] : [];
            $semuaKunci = array_values(array_unique(array_merge(array_keys($sebelum), array_keys($sesudah))));

            foreach ($semuaKunci as $kunci) {
                $nilaiLama = $this->formatNilaiField($entitas, (string) $kunci, $sebelum[$kunci] ?? null, $satuanObat);
                $nilaiBaru = $this->formatNilaiField($entitas, (string) $kunci, $sesudah[$kunci] ?? null, $satuanObat);

                if ($nilaiLama === $nilaiBaru) {
                    continue;
                }

                $baris[] = [
                    'label' => $this->labelKolom((string) $kunci),
                    'sebelum' => $nilaiLama,
                    'sesudah' => $nilaiBaru,
                ];
            }
        }

        if ($baris === [] && (isset($ringkasan['dari']) || isset($ringkasan['ke']))) {
            $baris[] = [
                'label' => 'Status',
                'sebelum' => isset($ringkasan['dari']) ? $this->terjemahkanStatus($entitas, (string) $ringkasan['dari']) : '-',
                'sesudah' => isset($ringkasan['ke']) ? $this->terjemahkanStatus($entitas, (string) $ringkasan['ke']) : '-',
            ];
        }

        if (is_array($ringkasan['perubahan_stok'] ?? null)) {
            foreach ($ringkasan['perubahan_stok'] as $itemStok) {
                if (! is_array($itemStok)) {
                    continue;
                }
                $baris[] = [
                    'label' => 'Stok '.($itemStok['obat'] ?? 'Obat'),
                    'sebelum' => (string) ($itemStok['sebelum'] ?? '-'),
                    'sesudah' => (string) ($itemStok['sesudah'] ?? '-'),
                ];
            }
        }

        return $baris;
    }

    /**
     * @param  array<string, mixed>  $ringkasan
     * @return list<array{label: string, nilai: string}>
     */
    private function susunMeta(array $ringkasan): array
    {
        $abaikan = ['sebelum', 'sesudah', 'perubahan_stok', 'dari', 'ke', 'subjek', 'deskripsi'];
        $meta = [];

        foreach ($ringkasan as $kunci => $nilai) {
            if (in_array($kunci, $abaikan, true) || $nilai === null || $nilai === '') {
                continue;
            }

            if (is_bool($nilai)) {
                $teks = $nilai ? 'Ya' : 'Tidak';
            } elseif (is_array($nilai)) {
                $teks = implode(', ', array_map(fn ($v): string => is_scalar($v) ? (string) $v : json_encode($v), $nilai));
            } else {
                $teks = (string) $nilai;
            }

            if ($teks !== '') {
                $meta[] = [
                    'label' => $this->labelKolom((string) $kunci),
                    'nilai' => $teks,
                ];
            }
        }

        return $meta;
    }

    /**
     * @param  array<string, mixed>  $ringkasan
     * @param  list<array{label: string, sebelum: string, sesudah: string}>  $diff
     */
    private function susunKalimat(CatatanAktivitas $log, string $judulData, array $ringkasan, array $diff): string
    {
        $deskripsiEksplisit = is_string($ringkasan['deskripsi'] ?? null) && trim($ringkasan['deskripsi']) !== ''
            ? trim($ringkasan['deskripsi'])
            : null;

        if ($deskripsiEksplisit !== null) {
            return $deskripsiEksplisit;
        }

        $subjek = is_string($ringkasan['subjek'] ?? null) ? trim($ringkasan['subjek']) : null;
        if (is_string($log->deskripsi_aktivitas) && trim($log->deskripsi_aktivitas) !== '' && trim($log->deskripsi_aktivitas) !== $subjek) {
            return trim($log->deskripsi_aktivitas);
        }

        $entitas = $log->nama_entitas;
        $jenis = $log->jenis_aktivitas;
        $judulBersih = str_replace(' (telah dihapus)', '', $judulData);

        if ($jenis === JenisAktivitas::Masuk) {
            return 'Masuk (login) ke dalam sistem klinik.';
        }

        if ($jenis === JenisAktivitas::Keluar) {
            return 'Keluar (logout) dari sesi aplikasi.';
        }

        if ($entitas === 'kunjungan' && ($ringkasan['aksi'] ?? null) === 'panggil_ulang') {
            return "Memanggil ulang antrean pada {$judulBersih}.";
        }

        if ($entitas === 'stok_obat') {
            $jml = (int) ($ringkasan['jumlah'] ?? 0);

            return $jml > 0
                ? "Mengirim pengingat pemantauan untuk {$jml} jenis obat yang stoknya menipis/habis."
                : 'Mengirim pengingat pemantauan stok obat ke administrator.';
        }

        if ($entitas === 'pemenuhan_resep' && isset($ringkasan['item_diserahkan'])) {
            $jmlItem = (int) $ringkasan['item_diserahkan'];

            return "Mencatat penyerahan {$jmlItem} item obat pada {$judulBersih} beserta pemotongan stok.";
        }

        if ($jenis === JenisAktivitas::Status && isset($ringkasan['ke'])) {
            $ke = $this->terjemahkanStatus($entitas, (string) $ringkasan['ke']);
            $dari = isset($ringkasan['dari']) ? $this->terjemahkanStatus($entitas, (string) $ringkasan['dari']) : null;

            return $dari !== null
                ? "Mengubah status {$judulBersih} dari {$dari} menjadi {$ke}."
                : "Memperbarui status {$judulBersih} menjadi {$ke}.";
        }

        if ($jenis === JenisAktivitas::Pembatalan) {
            $otomatis = ($ringkasan['otomatis'] ?? false) === true || $log->id_pengguna === null;

            return $otomatis
                ? "Membatalkan otomatis {$judulBersih} karena melewati tanggal kunjungan."
                : "Membatalkan {$judulBersih}.";
        }

        if ($jenis === JenisAktivitas::Finalisasi) {
            return "Memfinalisasi {$judulBersih}.";
        }

        if ($jenis === JenisAktivitas::Buat) {
            return 'Menambahkan '.Str::lower(self::labelEntitas($entitas))." baru: {$judulBersih}.";
        }

        if ($jenis === JenisAktivitas::Hapus) {
            return 'Menghapus '.Str::lower(self::labelEntitas($entitas)).": {$judulBersih}.";
        }

        if ($jenis === JenisAktivitas::Perbarui) {
            if ($diff !== []) {
                $ringkasDiff = collect($diff)
                    ->take(2)
                    ->map(fn (array $d): string => "{$d['label']}: {$d['sebelum']} → {$d['sesudah']}")
                    ->implode(', ');
                $sisa = count($diff) - 2;

                return "Memperbarui {$judulBersih} ({$ringkasDiff}".($sisa > 0 ? ", +{$sisa} lainnya" : '').').';
            }

            return "Memperbarui data {$judulBersih}.";
        }

        return ($jenis?->label() ?? 'Aktivitas')." pada {$judulBersih}.";
    }

    private function formatNilaiField(string $entitas, string $kunci, mixed $nilai, ?string $satuanObat = null): string
    {
        if ($nilai === null || $nilai === '') {
            return '-';
        }

        if (is_bool($nilai)) {
            return $kunci === 'status_aktif' ? ($nilai ? 'Aktif' : 'Nonaktif') : ($nilai ? 'Ya' : 'Tidak');
        }

        if (in_array($kunci, ['stok', 'stok_minimum'], true) && is_numeric($nilai) && $satuanObat !== null && trim($satuanObat) !== '') {
            return ((int) $nilai).' '.trim($satuanObat);
        }

        if (in_array($kunci, ['status_kunjungan', 'status_pemenuhan', 'status'], true)) {
            return $this->terjemahkanStatus($entitas, (string) $nilai);
        }

        if (is_array($nilai)) {
            return implode(', ', array_map(fn ($v): string => (string) $v, $nilai));
        }

        return (string) $nilai;
    }

    private function terjemahkanStatus(string $entitas, string $nilai): string
    {
        if ($entitas === 'kunjungan') {
            return StatusKunjungan::tryFrom($nilai)?->label() ?? Str::headline(str_replace('_', ' ', $nilai));
        }

        if ($entitas === 'pemenuhan_resep') {
            if ($nilai === 'penyerahan') {
                return 'Penyerahan Obat';
            }

            return StatusPemenuhan::tryFrom($nilai)?->label() ?? Str::headline(str_replace('_', ' ', $nilai));
        }

        return Str::headline(str_replace('_', ' ', $nilai));
    }

    private function labelKolom(string $kunci): string
    {
        return match ($kunci) {
            'nama_obat' => 'Nama Obat',
            'kekuatan_obat' => 'Kekuatan / Dosis',
            'bentuk_sediaan' => 'Bentuk Sediaan',
            'satuan_obat' => 'Satuan',
            'stok' => 'Stok Tersedia',
            'stok_minimum' => 'Stok Minimum',
            'status_aktif' => 'Status Aktif',
            'nama_lengkap' => 'Nama Lengkap',
            'nomor_rekam_medis' => 'No. Rekam Medis',
            'nomor_identitas' => 'NIK / Identitas',
            'tanggal_lahir' => 'Tanggal Lahir',
            'jenis_kelamin' => 'Jenis Kelamin',
            'nomor_telepon' => 'No. Telepon',
            'nomor_telepon_profesional' => 'Telepon Profesional',
            'alamat_email' => 'Alamat Email',
            'alamat' => 'Alamat',
            'nomor_sip' => 'Nomor SIP',
            'peran' => 'Peran Akun',
            'kata_sandi' => 'Kata Sandi',
            'foto_profil' => 'Foto Profil',
            'nama_praktik' => 'Nama Praktik',
            'alamat_praktik' => 'Alamat Praktik',
            'jam_operasional' => 'Jam Operasional',
            'logo_ikon' => 'Ikon Logo',
            'logo_nama' => 'Nama Logo',
            'logo_subjudul' => 'Subjudul Logo',
            'alasan' => 'Alasan',
            'nomor_resep' => 'Nomor Resep',
            'nomor_surat' => 'Nomor Surat',
            'nomor_antrean' => 'Nomor Antrean',
            'kode_antrean' => 'Kode Antrean',
            'tanggal_kunjungan' => 'Tanggal Kunjungan',
            'item_diserahkan' => 'Item Diserahkan',
            'jumlah' => 'Jumlah Jenis Obat',
            'habis' => 'Obat Habis',
            'daftar' => 'Daftar Obat',
            'aksi' => 'Tindakan',
            'otomatis' => 'Dijalankan Sistem',
            default => Str::headline(str_replace('_', ' ', $kunci)),
        };
    }

    private function ringkasPerangkat(?string $ua): string
    {
        if ($ua === null || trim($ua) === '') {
            return 'Tidak tercatat';
        }

        $peramban = match (true) {
            str_contains($ua, 'Edg/') => 'Microsoft Edge',
            str_contains($ua, 'Chrome/') => 'Google Chrome',
            str_contains($ua, 'Firefox/') => 'Mozilla Firefox',
            str_contains($ua, 'Safari/') && ! str_contains($ua, 'Chrome/') => 'Safari',
            default => 'Browser Web',
        };

        $os = match (true) {
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Mac OS') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => '',
        };

        return $os !== '' ? "{$peramban} · {$os}" : $peramban;
    }
}
