<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama_obat', 'kekuatan_obat', 'bentuk_sediaan', 'satuan_obat', 'stok', 'stok_minimum', 'status_aktif'])]
class Obat extends Model
{
    use HasFactory;

    protected $table = 'obat';

    protected $primaryKey = 'id_obat';

    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    protected function casts(): array
    {
        return [
            'stok' => 'integer',
            'stok_minimum' => 'integer',
            'status_aktif' => 'boolean',
        ];
    }

    public function rincianResep(): HasMany
    {
        return $this->hasMany(RincianResep::class, 'id_obat');
    }

    public function namaLengkap(): string
    {
        return collect([$this->nama_obat, $this->kekuatan_obat, $this->bentuk_sediaan])
            ->filter()
            ->implode(' ');
    }

    /**
     * Ekspresi SQL Single Source of Truth (SSOT) lintas database (MySQL & SQLite)
     * berbasis aturan ketat stok terhadap stok_minimum masing-masing obat:
     * - Habis        : stok <= 0
     * - Stok Menipis : stok > 0 AND stok <= COALESCE(stok_minimum, 0)
     * - Perlu Restock: stok <= COALESCE(stok_minimum, 0) (selalu = Habis + Stok Menipis)
     * - Tersedia     : stok > 0 AND stok > COALESCE(stok_minimum, 0)
     */
    private const SQL_STOK_HABIS = 'stok <= 0';

    private const SQL_STOK_MENIPIS = 'stok > 0 AND stok <= COALESCE(stok_minimum, 0)';

    private const SQL_PERLU_RESTOCK = 'stok <= COALESCE(stok_minimum, 0)';

    private const SQL_STOK_TERSEDIA = 'stok > 0 AND stok > COALESCE(stok_minimum, 0)';

    /**
     * @param  Builder<Obat>  $query
     * @return Builder<Obat>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_aktif', true);
    }

    /**
     * @param  Builder<Obat>  $query
     * @return Builder<Obat>
     */
    public function scopeHabis(Builder $query): Builder
    {
        return $query->whereRaw(self::SQL_STOK_HABIS);
    }

    /**
     * @param  Builder<Obat>  $query
     * @return Builder<Obat>
     */
    public function scopeStokHabis(Builder $query): Builder
    {
        return $this->scopeHabis($query);
    }

    /**
     * @param  Builder<Obat>  $query
     * @return Builder<Obat>
     */
    public function scopeStokMenipis(Builder $query): Builder
    {
        return $query->whereRaw(self::SQL_STOK_MENIPIS);
    }

    /**
     * @param  Builder<Obat>  $query
     * @return Builder<Obat>
     */
    public function scopePerluRestock(Builder $query): Builder
    {
        return $query->whereRaw(self::SQL_PERLU_RESTOCK);
    }

    /**
     * @param  Builder<Obat>  $query
     * @return Builder<Obat>
     */
    public function scopeTersedia(Builder $query): Builder
    {
        return $query->whereRaw(self::SQL_STOK_TERSEDIA);
    }

    /**
     * @param  Builder<Obat>  $query
     * @return Builder<Obat>
     */
    public function scopeStokTersedia(Builder $query): Builder
    {
        return $this->scopeTersedia($query);
    }

    /**
     * @param  Builder<Obat>  $query
     * @return Builder<Obat>
     */
    public function scopeUrutPrioritasRestock(Builder $query): Builder
    {
        return $query
            ->orderByRaw('CASE WHEN '.self::SQL_STOK_HABIS.' THEN 0 WHEN '.self::SQL_STOK_MENIPIS.' THEN 1 ELSE 2 END ASC')
            ->orderBy('stok')
            ->orderBy('nama_obat');
    }

    /**
     * Agregasi ringkasan status stok dalam satu query SQL ringan.
     * Secara bawaan, hitungan kategori peringatan (perlu_restock, habis, menipis, tersedia)
     * hanya mengevaluasi obat aktif agar 100% sinkron dengan badge sidebar dan notifikasi.
     *
     * @param  Builder<Obat>|null  $dasarQuery
     * @return array{semua: int, perlu_restock: int, habis: int, menipis: int, stok_menipis: int, tersedia: int}
     */
    public static function ringkasanStatusStok(?Builder $dasarQuery = null, bool $hanyaAktifUntukStatus = true): array
    {
        $query = $dasarQuery !== null ? clone $dasarQuery : static::query();
        $syaratAktif = $hanyaAktifUntukStatus ? 'status_aktif = 1 AND ' : '';

        $baris = $query->selectRaw(
            'COUNT(*) AS semua, '
            .'COALESCE(SUM(CASE WHEN '.$syaratAktif.self::SQL_PERLU_RESTOCK.' THEN 1 ELSE 0 END), 0) AS perlu_restock, '
            .'COALESCE(SUM(CASE WHEN '.$syaratAktif.self::SQL_STOK_HABIS.' THEN 1 ELSE 0 END), 0) AS habis, '
            .'COALESCE(SUM(CASE WHEN '.$syaratAktif.self::SQL_STOK_MENIPIS.' THEN 1 ELSE 0 END), 0) AS menipis, '
            .'COALESCE(SUM(CASE WHEN '.$syaratAktif.self::SQL_STOK_TERSEDIA.' THEN 1 ELSE 0 END), 0) AS tersedia'
        )->first();

        $menipis = (int) ($baris?->menipis ?? 0);

        return [
            'semua' => (int) ($baris?->semua ?? 0),
            'perlu_restock' => (int) ($baris?->perlu_restock ?? 0),
            'habis' => (int) ($baris?->habis ?? 0),
            'menipis' => $menipis,
            'stok_menipis' => $menipis,
            'tersedia' => (int) ($baris?->tersedia ?? 0),
        ];
    }

    public function batasStokMinimum(): int
    {
        return max(0, (int) ($this->stok_minimum ?? 0));
    }

    /**
     * Ambang batas kategori stok menipis (SSOT: identik dengan stok_minimum tanpa buffer tersembunyi).
     */
    public function batasStokMenipis(): int
    {
        return $this->batasStokMinimum();
    }

    public function mendekatiBatasMinimum(): bool
    {
        return false;
    }

    public function persenStokMinimum(): int
    {
        if ($this->stok <= 0) {
            return 0;
        }

        return (int) min(100, round(($this->stok / max(1, $this->batasStokMinimum())) * 100));
    }

    /**
     * Lebar progress bar proporsional terhadap stok_minimum.
     */
    public function persenBarStok(): int
    {
        if ($this->stok <= 0) {
            return 0;
        }

        $batas = max(1, $this->batasStokMinimum());

        return (int) min(100, max(5, round(($this->stok / $batas) * 100)));
    }

    public function statusStok(): string
    {
        if ($this->stok <= 0) {
            return 'habis';
        }

        if ($this->stok <= $this->batasStokMinimum()) {
            return 'menipis';
        }

        return 'tersedia';
    }

    /**
     * Paket informasi status stok tunggal untuk seluruh view (kode, label, badge, dan warna angka).
     *
     * @return array{kode: string, label: string, kelas_badge: string, kelas_angka: string}
     */
    public function infoStatusStok(): array
    {
        return match ($this->statusStok()) {
            'habis' => [
                'kode' => 'habis',
                'label' => 'Habis',
                'kelas_badge' => 'bg-rose-50 text-rose-700 ring-rose-200/80',
                'kelas_angka' => 'text-rose-600',
            ],
            'menipis' => [
                'kode' => 'menipis',
                'label' => 'Stok Menipis',
                'kelas_badge' => 'bg-amber-50 text-amber-800 ring-amber-200/80',
                'kelas_angka' => 'text-amber-700',
            ],
            default => [
                'kode' => 'tersedia',
                'label' => 'Tersedia',
                'kelas_badge' => 'bg-emerald-50 text-emerald-700 ring-emerald-200/80',
                'kelas_angka' => 'text-slate-900',
            ],
        };
    }

    public function labelStatusStok(): string
    {
        return $this->infoStatusStok()['label'];
    }

    public function kelasBadgeStok(): string
    {
        return $this->infoStatusStok()['kelas_badge'];
    }

    public function kelasAngkaStok(): string
    {
        return $this->infoStatusStok()['kelas_angka'];
    }
}
