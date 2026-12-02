<?php

namespace App\Enums;

enum JenisAktivitas: string
{
    case Buat = 'buat';
    case Perbarui = 'perbarui';
    case Hapus = 'hapus';
    case Status = 'status';
    case Finalisasi = 'finalisasi';
    case Koreksi = 'koreksi';
    case Pembatalan = 'pembatalan';
    case Masuk = 'masuk';
    case Keluar = 'keluar';

    public function label(): string
    {
        return match ($this) {
            self::Buat => 'Tambah',
            self::Perbarui => 'Perbarui',
            self::Hapus => 'Hapus',
            self::Status => 'Perubahan Status',
            self::Finalisasi => 'Finalisasi',
            self::Koreksi => 'Koreksi',
            self::Pembatalan => 'Pembatalan',
            self::Masuk => 'Login',
            self::Keluar => 'Logout',
        };
    }

    public function kelasBadge(): string
    {
        return match ($this) {
            self::Buat => 'bg-emerald-50 text-emerald-700 ring-emerald-200/80',
            self::Perbarui, self::Koreksi => 'bg-blue-50 text-blue-700 ring-blue-200/80',
            self::Status, self::Finalisasi => 'bg-amber-50 text-amber-800 ring-amber-200/80',
            self::Hapus, self::Pembatalan => 'bg-rose-50 text-rose-700 ring-rose-200/80',
            self::Masuk, self::Keluar => 'bg-indigo-50 text-indigo-700 ring-indigo-200/80',
        };
    }

    public function warnaTitik(): string
    {
        return match ($this) {
            self::Buat => 'bg-emerald-500',
            self::Perbarui, self::Koreksi => 'bg-blue-500',
            self::Status, self::Finalisasi => 'bg-amber-500',
            self::Hapus, self::Pembatalan => 'bg-rose-500',
            self::Masuk, self::Keluar => 'bg-indigo-500',
        };
    }
}
