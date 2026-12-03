<?php

namespace App\Models;

use Database\Factories\PenggunaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable(['nama_lengkap', 'alamat_email', 'foto_profil', 'kata_sandi', 'status_aktif', 'token_ingatan', 'terakhir_masuk_pada', 'terakhir_aktif_pada'])]
#[Hidden(['kata_sandi', 'token_ingatan'])]
class Pengguna extends Authenticatable
{
    /** @use HasFactory<PenggunaFactory> */
    use HasFactory, Notifiable;

    protected $table = 'pengguna';

    protected $primaryKey = 'id_pengguna';

    protected $authPasswordName = 'kata_sandi';

    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    public function getRememberTokenName(): string
    {
        return 'token_ingatan';
    }

    protected function casts(): array
    {
        return [
            'kata_sandi' => 'hashed',
            'status_aktif' => 'boolean',
            'terakhir_masuk_pada' => 'datetime',
            'terakhir_aktif_pada' => 'datetime',
        ];
    }

    /**
     * Inisial nama untuk avatar cadangan saat foto tidak tersedia.
     */
    public function inisial(): string
    {
        return collect(preg_split('/\s+/', trim($this->nama_lengkap)))
            ->filter()
            ->take(2)
            ->map(fn (string $bagian): string => mb_strtoupper(mb_substr($bagian, 0, 1)))
            ->implode('');
    }

    public function peran(): BelongsToMany
    {
        return $this->belongsToMany(Peran::class, 'pengguna_peran', 'id_pengguna', 'id_peran');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'id_pengguna_penerima');
    }

    public function langgananPush(): HasMany
    {
        return $this->hasMany(LanggananPush::class, 'id_pengguna', 'id_pengguna');
    }

    public function dokter(): HasOne
    {
        return $this->hasOne(Dokter::class, 'id_pengguna');
    }

    public function notifikasiTerbaru(): HasMany
    {
        return $this->notifikasi()->latest('dibuat_pada');
    }

    public function jumlahNotifikasiBelumDibaca(): int
    {
        return $this->notifikasi()->whereNull('dibaca_pada')->count();
    }

    public function memilikiPeran(string ...$peran): bool
    {
        return $this->peran->contains(fn (Peran $item): bool => in_array($item->nama_peran, $peran, true));
    }

    public function namaPeran(): string
    {
        return $this->peran
            ->pluck('nama_peran')
            ->map(fn (string $nama): string => ucfirst($nama))
            ->implode(' · ');
    }

    public function urlFotoProfil(): ?string
    {
        if (! $this->foto_profil) {
            return null;
        }

        if (! Storage::disk('public')->exists($this->foto_profil)) {
            return null;
        }

        return Storage::disk('public')->url($this->foto_profil);
    }
}
