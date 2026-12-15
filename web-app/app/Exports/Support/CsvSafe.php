<?php

namespace App\Exports\Support;

/**
 * Pencegahan injeksi formula pada CSV: Excel menafsirkan sel yang diawali = + - @ (atau tab/CR) sebagai rumus.
 * Sel semacam itu diberi awalan apostrof sehingga ditampilkan sebagai teks biasa.
 */
final class CsvSafe
{
    public static function cell(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        return in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }
}
