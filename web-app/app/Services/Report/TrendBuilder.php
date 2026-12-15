<?php

namespace App\Services\Report;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Menyusun tren sentimen per bulan (atau per tahun bila rentangnya panjang). Dipakai Laporan dan Dashboard.
 * Dikelompokkan di PHP agar tidak bergantung pada fungsi tanggal milik database tertentu.
 */
final class TrendBuilder
{
    /** Bila rentang tanggal ulasan (bukan jumlah bulan yang terisi) mencapai sekian bulan, tren dikelompokkan per tahun. */
    private const MAX_MONTHS = 24;

    /**
     * @param  Collection<int, object{day: string, sentiment: string, c: int|string}>  $rows  jumlah ulasan per tanggal dan sentimen
     * @return array{granularity: string, rows: list<array{key: string, label: string, positive: int, neutral: int, negative: int}>}
     */
    public static function fromRows(Collection $rows): array
    {
        $months = $rows->map(fn ($r) => substr($r->day, 0, 7))->unique()->sort()->values();
        $span = $months->isEmpty() ? 0 : Carbon::createFromFormat('Y-m-d', $months->first().'-01')->diffInMonths(Carbon::createFromFormat('Y-m-d', $months->last().'-01'));
        $granularity = $span >= self::MAX_MONTHS ? 'year' : 'month';

        $grouped = [];
        foreach ($rows as $row) {
            $key = $granularity === 'year' ? substr($row->day, 0, 4) : substr($row->day, 0, 7);
            $grouped[$key] ??= ['positive' => 0, 'neutral' => 0, 'negative' => 0];
            $grouped[$key][$row->sentiment] += (int) $row->c;
        }
        ksort($grouped);

        return [
            'granularity' => $granularity,
            'rows' => collect($grouped)->map(fn ($counts, $key) => [
                'key' => (string) $key,
                'label' => $granularity === 'year' ? (string) $key : Carbon::createFromFormat('Y-m-d', $key.'-01')->translatedFormat('M Y'),
            ] + $counts)->values()->all(),
        ];
    }
}
