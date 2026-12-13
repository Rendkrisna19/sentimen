<?php

namespace App\Services\ReviewImport;

use Carbon\CarbonImmutable;

/**
 * Mengubah tanggal relatif dari Google Maps ("3 bulan lalu", "Diedit setahun lalu")
 * menjadi perkiraan tanggal, dihitung mundur dari tanggal pengambilan data.
 * Tanggal absolut (2026-05-01, 01/05/2026) juga diterima apa adanya.
 */
class RelativeDateParser
{
    private const UNITS = [
        'menit' => 'minutes',
        'jam' => 'hours',
        'hari' => 'days',
        'minggu' => 'weeks',
        'bulan' => 'months',
        'tahun' => 'years',
    ];

    public function __construct(private CarbonImmutable $reference) {}

    /**
     * @return array{date: ?CarbonImmutable, edited: bool}
     */
    public function parse(?string $text): array
    {
        $text = mb_strtolower(trim((string) $text));
        $edited = str_starts_with($text, 'diedit');
        $text = trim(preg_replace('/^diedit\s*/u', '', $text));

        if ($text === '') {
            return ['date' => null, 'edited' => $edited];
        }

        // "sebulan lalu", "setahun lalu", "seminggu lalu", "sehari lalu"
        if (preg_match('/^se(menit|jam|hari|minggu|bulan|tahun)\b/u', $text, $m)) {
            return ['date' => $this->reference->sub(self::UNITS[$m[1]], 1), 'edited' => $edited];
        }

        if (preg_match('/^(\d+)\s*(menit|jam|hari|minggu|bulan|tahun)\b/u', $text, $m)) {
            return ['date' => $this->reference->sub(self::UNITS[$m[2]], (int) $m[1]), 'edited' => $edited];
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y-m-d H:i:s', 'd/m/Y H:i'] as $format) {
            try {
                $date = CarbonImmutable::createFromFormat('!'.$format, $text);
                if ($date !== false) {
                    return ['date' => $date, 'edited' => $edited];
                }
            } catch (\Throwable) {
                // coba format berikutnya
            }
        }

        return ['date' => null, 'edited' => $edited];
    }
}
