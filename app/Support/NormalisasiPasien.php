<?php

namespace App\Support;

class NormalisasiPasien
{
    /**
     * Bersihkan NIK agar hanya berisi digit angka; kembalikan null bila kosong.
     */
    public static function nik(?string $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        $hanyaDigit = preg_replace('/\D+/', '', $nilai) ?? '';

        return $hanyaDigit !== '' ? $hanyaDigit : null;
    }

    /**
     * Normalisasi nomor telepon Indonesia: hapus non-digit dan ubah awalan 62 (+62) menjadi 0.
     */
    public static function telepon(?string $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        $hanyaDigit = preg_replace('/\D+/', '', $nilai) ?? '';

        if ($hanyaDigit === '') {
            return null;
        }

        if (str_starts_with($hanyaDigit, '62')) {
            $hanyaDigit = '0'.substr($hanyaDigit, 2);
        }

        return $hanyaDigit;
    }
}
