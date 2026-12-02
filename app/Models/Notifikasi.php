<?php

namespace App\Models;

use App\Enums\JenisNotifikasi;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['id_pengguna_penerima', 'jenis_notifikasi', 'judul_notifikasi', 'pesan_notifikasi', 'data_tambahan', 'dibaca_pada'])]
class Notifikasi extends Model
{
    use HasUuids;

    protected $table = 'notifikasi';

    protected $primaryKey = 'id_notifikasi';

    public $incrementing = false;

    protected $keyType = 'string';

    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'jenis_notifikasi' => JenisNotifikasi::class,
            'data_tambahan' => 'array',
            'dibaca_pada' => 'datetime',
        ];
    }

    public function penerima(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna_penerima');
    }

    public function tandaiDibaca(): void
    {
        if ($this->dibaca_pada === null) {
            $this->forceFill(['dibaca_pada' => now()])->save();
        }
    }

    /**
     * Tautan tujuan internal sesuai jenis notifikasi dan data referensi.
     * Hak akses tetap diperiksa saat halaman tujuan dibuka.
     */
    public function tautan(): ?string
    {
        $data = $this->data_tambahan ?? [];

        return match ($this->jenis_notifikasi?->value) {
            'kunjungan_baru', 'status_antrean' => isset($data['id_kunjungan']) ? route('kunjungan.show', $data['id_kunjungan']) : null,
            'resep_difinalisasi', 'tindak_lanjut_obat' => route('pemenuhan.index'),
            'penyerahan_obat' => isset($data['id_resep']) ? route('resep.show', $data['id_resep']) : null,
            'stok_obat_menipis' => route('obat.index'),
            default => null,
        };
    }
}
