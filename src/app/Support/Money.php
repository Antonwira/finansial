<?php

namespace App\Support;

/**
 * Helper uang berbasis satuan sen (int) agar bebas dari error pembulatan float.
 *
 * Input yang diterima:
 *  - "125000" / "125000.50" (angka polos)
 *  - "125.000" / "1.000.000,50" (format Indonesia: titik ribuan, koma desimal)
 */
final class Money
{
    /** Konversi nilai (string/float/int) menjadi satuan sen. */
    public static function toCents(float|int|string|null $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        if (is_string($value) && ! is_numeric($value)) {
            // Format Indonesia: hapus titik ribuan, ubah koma desimal jadi titik
            $value = str_replace(['.', ' '], '', $value);
            $value = str_replace(',', '.', $value);
        }

        return (int) round(((float) $value) * 100);
    }

    /** Dari sen ke desimal string (untuk disimpan ke database). */
    public static function fromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /** Format tampilan Indonesia: 1.000.000,50 */
    public static function format(int $cents, bool $signed = false): string
    {
        $sign = $signed && $cents < 0 ? '-' : '';

        return $sign.number_format(abs($cents) / 100, 2, ',', '.');
    }
}