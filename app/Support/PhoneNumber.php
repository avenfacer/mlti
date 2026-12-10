<?php

namespace App\Support;

class PhoneNumber
{
    /**
     * Normalisasi nomor WhatsApp Indonesia ke format internasional tanpa "+" (62812...).
     * Mengembalikan null bila kosong atau tidak valid.
     */
    public static function normalize(?string $number): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $number);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        $length = strlen($digits);

        return $length >= 10 && $length <= 15 ? $digits : null;
    }
}
