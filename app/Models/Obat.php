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
     * Ekspresi SQL lintas database yang setara secara matematis dengan:
     * stok <= CEIL(COALESCE(stok_minimum, 10) * 1.2) untuk bilangan bulat non-negatif.
     */
    private const SQL_STOK_DALAM_BUFFER = '(stok * 5) <= ((COALESCE(stok_minimum, 10) * 6) + 4)';

    private const SQL_STOK_DI_ATAS_BUFFER = '(stok * 5) > ((COALESCE(stok_minimum, 10) * 6) + 4)';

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
    public function scopeStokHabis(Builder $query): Builder
    {
        return $query->where('stok', '<=', 0);
    }

    /**
     * @param  Builder<Obat>  $query
     * @return Builder<Obat>
     */
    public function scopeStokMenipis(Builder $query): Builder
    {
        return $query
            ->where('stok', '>', 0)
            ->whereRaw(self::SQL_STOK_DALAM_BUFFER);
    }

    /**
     * @param  Builder<Obat>  $query
     * @return Builder<Obat>
     */
    public function scopePerluRestock(Builder $query): Builder
    {
        return $query->whereRaw(self::SQL_STOK_DALAM_BUFFER);
    }

    /**
     * @param  Builder<Obat>  $query
     * @return Builder<Obat>
     */
    public function scopeStokTersedia(Builder $query): Builder
    {
        return $query
            ->where('stok', '>', 0)
            ->whereRaw(self::SQL_STOK_DI_ATAS_BUFFER);
    }

    /**
     * @param  Builder<Obat>  $query
     * @return Builder<Obat>
     */
    public function scopeUrutPrioritasRestock(Builder $query): Builder
    {
        return $query
            ->orderByRaw('CASE WHEN stok <= 0 THEN 0 WHEN '.self::SQL_STOK_DALAM_BUFFER.' THEN 1 ELSE 2 END ASC')
            ->orderBy('stok')
            ->orderBy('nama_obat');
    }

    public function batasStokMinimum(): int
    {
        return max(0, (int) ($this->stok_minimum ?? 10));
    }

    /**
     * Ambang batas zona buffer (+20%) untuk kategori stok menipis: CEIL(stok_minimum * 1.2).
     */
    public function batasStokMenipis(): int
    {
        return intdiv(($this->batasStokMinimum() * 6) + 4, 5);
    }

    public function mendekatiBatasMinimum(): bool
    {
        return $this->stok > $this->batasStokMinimum()
            && $this->stok <= $this->batasStokMenipis();
    }

    public function persenStokMinimum(): int
    {
        if ($this->stok <= 0) {
            return 0;
        }

        return (int) min(100, round(($this->stok / max(1, $this->batasStokMinimum())) * 100));
    }

    /**
     * Lebar progress bar proporsional terhadap batas buffer (tidak menampilkan 100% penuh saat menipis).
     */
    public function persenBarStok(): int
    {
        if ($this->stok <= 0) {
            return 0;
        }

        $batas = max(1, $this->batasStokMenipis());

        return (int) min(90, max(5, round(($this->stok / $batas) * 90)));
    }

    public function statusStok(): string
    {
        if ($this->stok <= 0) {
            return 'habis';
        }

        if ($this->stok <= $this->batasStokMenipis()) {
            return 'menipis';
        }

        return 'tersedia';
    }

    public function labelStatusStok(): string
    {
        return match ($this->statusStok()) {
            'habis' => 'Habis',
            'menipis' => 'Stok Menipis',
            default => 'Tersedia',
        };
    }

    public function kelasBadgeStok(): string
    {
        return match ($this->statusStok()) {
            'habis' => 'bg-rose-50 text-rose-700 ring-rose-200/80',
            'menipis' => 'bg-amber-50 text-amber-800 ring-amber-200/80',
            default => 'bg-emerald-50 text-emerald-700 ring-emerald-200/80',
        };
    }
}
