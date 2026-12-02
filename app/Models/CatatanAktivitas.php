<?php

namespace App\Models;

use App\Enums\JenisAktivitas;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'id_pengguna',
    'jenis_aktivitas',
    'nama_entitas',
    'id_data_terkait',
    'deskripsi_aktivitas',
    'ringkasan_perubahan',
    'alamat_ip',
    'perangkat',
])]
class CatatanAktivitas extends Model
{
    protected $table = 'catatan_aktivitas';

    protected $primaryKey = 'id_log_aktivitas';

    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'jenis_aktivitas' => JenisAktivitas::class,
            'ringkasan_perubahan' => 'array',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna');
    }

    /**
     * Mencatat aktivitas penting untuk keperluan audit tanpa menyalin rahasia sensitif.
     * Parameter pengguna dapat bernilai null untuk aktivitas otomatis oleh sistem.
     *
     * @param  array<string, mixed>  $ringkasan
     */
    public static function catat(
        ?Pengguna $pengguna,
        JenisAktivitas $jenis,
        string $entitas,
        int $idData,
        array $ringkasan = [],
        ?string $deskripsi = null,
    ): self {
        $tanpaRequestHttp = app()->runningInConsole() && ! app()->runningUnitTests();
        $teksDeskripsi = $deskripsi ?? (is_string($ringkasan['deskripsi'] ?? null) ? $ringkasan['deskripsi'] : (is_string($ringkasan['subjek'] ?? null) ? $ringkasan['subjek'] : null));
        $userAgent = $tanpaRequestHttp ? null : (string) request()?->userAgent();

        return static::query()->create([
            'id_pengguna' => $pengguna?->id_pengguna,
            'jenis_aktivitas' => $jenis->value,
            'nama_entitas' => $entitas,
            'id_data_terkait' => $idData,
            'deskripsi_aktivitas' => $teksDeskripsi !== null && $teksDeskripsi !== '' ? Str::limit($teksDeskripsi, 250, '') : null,
            'ringkasan_perubahan' => $ringkasan,
            'alamat_ip' => $tanpaRequestHttp ? null : request()?->ip(),
            'perangkat' => $userAgent !== null && $userAgent !== '' ? Str::limit($userAgent, 250, '') : null,
        ]);
    }

    /**
     * Susun pasangan nilai sebelum dan sesudah hanya untuk atribut yang benar-benar berubah.
     *
     * @param  array<string, mixed>  $sebelum
     * @param  array<string, mixed>  $sesudah
     * @return array{sebelum: array<string, mixed>, sesudah: array<string, mixed>}
     */
    public static function diff(array $sebelum, array $sesudah): array
    {
        $lama = [];
        $baru = [];

        foreach ($sesudah as $kunci => $nilaiBaru) {
            $nilaiLama = $sebelum[$kunci] ?? null;

            if ($nilaiLama === $nilaiBaru) {
                continue;
            }

            $lama[$kunci] = $nilaiLama;
            $baru[$kunci] = $nilaiBaru;
        }

        return [
            'sebelum' => $lama,
            'sesudah' => $baru,
        ];
    }
}
