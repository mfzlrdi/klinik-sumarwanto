<?php

namespace App\Models;

use App\Enums\JenisNotifikasi;
use App\Services\WebPushService;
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

    protected static function booted(): void
    {
        static::created(function (Notifikasi $notifikasi): void {
            $idPenerima = (int) $notifikasi->id_pengguna_penerima;
            if ($idPenerima <= 0) {
                return;
            }

            $payload = [
                'id_notifikasi' => $notifikasi->id_notifikasi,
                'judul' => $notifikasi->judul_notifikasi,
                'pesan' => $notifikasi->pesan_notifikasi,
                'url' => $notifikasi->tautan() ?? route('dashboard'),
                'jenis' => $notifikasi->jenis_notifikasi?->value ?? 'umum',
                'tag' => 'klinik-notif-'.$notifikasi->id_notifikasi,
                'ikon' => '/images/ikon-notifikasi.png',
                'badge' => '/images/ikon-notifikasi.png',
                'dikirim_pada' => ($notifikasi->dibuat_pada ?? now())->toIso8601String(),
            ];

            dispatch(static function () use ($idPenerima, $payload): void {
                app(WebPushService::class)->kirimKePengguna($idPenerima, $payload);
            })->afterResponse();
        });
    }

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
            'kunjungan_baru', 'status_antrean' => isset($data['id_kunjungan'])
                ? route('kunjungan.show', $data['id_kunjungan'])
                : route('kunjungan.index'),
            'resep_difinalisasi', 'tindak_lanjut_obat' => route('pemenuhan.index'),
            'penyerahan_obat' => isset($data['id_resep'])
                ? route('resep.show', $data['id_resep'])
                : route('pemenuhan.index'),
            'stok_obat_menipis' => route('obat.index', ['stok' => 'menipis']),
            default => route('dashboard'),
        };
    }
}
