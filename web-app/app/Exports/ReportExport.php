<?php

namespace App\Exports;

use App\Exports\Support\Xl;
use App\Services\Report\ReportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Events\BeforeWriting;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Laporan sentimen sebagai workbook Excel siap cetak: Ringkasan, Per Aspek, Rekomendasi, Tren, dan Data Ulasan.
 */
class ReportExport implements Export, WithEvents, WithMultipleSheets
{
    private Carbon $now;

    /** @param  array<string, mixed>  $report  hasil ReportService::build() */
    public function __construct(private array $report, private Builder $reviews, private ?string $notes = null, private string $author = 'SentiCare', ?Carbon $now = null)
    {
        $this->now = $now ?? now();
    }

    public function registerEvents(): array
    {
        return [BeforeWriting::class => function (BeforeWriting $event) {
            $event->getDelegate()->getDelegate()->getProperties()
                ->setCreator($this->author)
                ->setCompany('RSUD dr. Loekmono Hadi Kudus')
                ->setTitle('Laporan Analisis Sentimen Ulasan Google Maps')
                ->setSubject($this->report['period']['label'])
                ->setDescription('Dibuat otomatis oleh sistem SentiCare');
        }];
    }

    public function sheets(): array
    {
        $r = $this->report;
        $period = $r['period']['label'];
        $over = array_column($r['recommendations'], 'aspect');
        $watch = array_column($r['watch'], 'aspect');

        return [
            new SummarySheet($r, $this->notes, $this->author, $this->now),
            $this->aspectSheet($r, $period, $over, $watch),
            $this->recommendationSheet($r, $period),
            $this->trendSheet($r, $period),
            new ReviewsSheet($this->reviews, $period),
        ];
    }

    private function aspectSheet(array $r, string $period, array $over, array $watch): TableSheet
    {
        $status = function ($s) use ($over, $watch): string {
            return match (true) {
                in_array($s->aspect->name, $over, true) => 'Melewati batas',
                in_array($s->aspect->name, $watch, true) => 'Perlu dipantau',
                $s->labeled < ReportService::MIN_SAMPLE => 'Sampel kecil',
                default => 'Aman',
            };
        };
        $tone = ['Melewati batas' => 'negative', 'Perlu dipantau' => 'neutral', 'Aman' => 'positive', 'Sampel kecil' => 'muted'];
        $statuses = $r['aspects']->map($status)->all();

        return new TableSheet(
            'Per Aspek',
            'ANALISIS PER ASPEK LAYANAN  ·  '.$period,
            ['Aspek', 'Disebut', 'Positif', 'Netral', 'Negatif', '% Negatif', 'Batas (%)', 'Rating Rata-rata', 'Status'],
            $r['aspects']->values()->map(fn ($s, $i) => [
                $s->aspect->name, $s->mentions, $s->positive, $s->neutral, $s->negative, $s->pct_negative, $s->aspect->threshold, $s->avg_rating, $statuses[$i],
            ])->all(),
            ['A' => 30, 'B' => 11, 'C' => 11, 'D' => 11, 'E' => 11, 'F' => 12, 'G' => 11, 'H' => 15, 'I' => 18],
            ['B' => '#,##0', 'C' => '#,##0', 'D' => '#,##0', 'E' => '#,##0', 'F' => '0.0"%"', 'G' => '0"%"', 'H' => '0.00'],
            ['B', 'C', 'D', 'E', 'F', 'G', 'H'],
            $period,
            function (Worksheet $ws, int $first, int $end) use ($statuses, $tone) {
                foreach ($statuses as $i => $text) {
                    $row = $first + $i;
                    [$soft, $strong] = Xl::TONES[$tone[$text]];
                    Xl::style($ws, "I{$row}", ['fill' => Xl::fill($soft), 'font' => ['bold' => true, 'color' => ['rgb' => $strong]], 'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]]);
                    if ($text === 'Melewati batas') {
                        Xl::style($ws, "F{$row}", ['font' => ['bold' => true, 'color' => ['rgb' => $strong]]]);
                    }
                }
                Xl::style($ws, "A{$first}:A{$end}", ['font' => ['bold' => true]]);
            },
        );
    }

    private function recommendationSheet(array $r, string $period): TableSheet
    {
        $rows = [];
        foreach ($r['recommendations'] as $i => $x) {
            $rows[] = [$i + 1, $x['aspect'], 'Melewati batas', $x['pct'], $x['threshold'], $x['negative'], $x['text']];
        }
        foreach ($r['watch'] as $x) {
            $rows[] = [count($rows) + 1, $x['aspect'], 'Perlu dipantau', $x['pct'], $x['threshold'], $x['negative'], 'Pantau perkembangannya pada periode berikutnya.'];
        }
        $empty = ! $rows;
        $rows = $rows ?: [['—', 'Tidak ada aspek yang melewati batas atau perlu dipantau pada periode ini.', '', null, null, null, '']];

        return new TableSheet(
            'Rekomendasi',
            'REKOMENDASI PERBAIKAN LAYANAN  ·  '.$period,
            ['No', 'Aspek', 'Status', '% Negatif', 'Batas (%)', 'Ulasan Negatif', 'Saran Perbaikan'],
            $rows,
            ['A' => 6, 'B' => 30, 'C' => 18, 'D' => 12, 'E' => 11, 'F' => 15, 'G' => 95],
            ['D' => '0.0"%"', 'E' => '0"%"', 'F' => '#,##0'],
            ['D', 'E', 'F'],
            $period,
            function (Worksheet $ws, int $first, int $end) use ($rows, $empty) {
                Xl::style($ws, "G{$first}:G{$end}", ['alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_TOP]]);
                Xl::style($ws, "B{$first}:B{$end}", ['font' => ['bold' => true], 'alignment' => ['wrapText' => true]]);
                Xl::style($ws, "A{$first}:A{$end}", ['alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]]);
                if ($empty) {
                    $ws->mergeCells("B{$first}:G{$first}");

                    return;
                }
                foreach ($rows as $i => $row) {
                    [$soft, $strong] = Xl::TONES[$row[2] === 'Melewati batas' ? 'negative' : 'neutral'];
                    Xl::style($ws, 'C'.($first + $i), ['fill' => Xl::fill($soft), 'font' => ['bold' => true, 'color' => ['rgb' => $strong]], 'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]]);
                }
            },
        );
    }

    private function trendSheet(array $r, string $period): TableSheet
    {
        $year = $r['trend']['granularity'] === 'year';

        return new TableSheet(
            'Tren',
            'TREN SENTIMEN '.($year ? 'PER TAHUN' : 'PER BULAN').'  ·  '.$period,
            [$year ? 'Tahun' : 'Bulan', 'Positif', 'Netral', 'Negatif', 'Total', '% Negatif'],
            collect($r['trend']['rows'])->map(function ($x) {
                $total = $x['positive'] + $x['neutral'] + $x['negative'];

                return [$x['label'], $x['positive'], $x['neutral'], $x['negative'], $total, $total ? round($x['negative'] / $total * 100, 1) : null];
            })->all(),
            ['A' => 18, 'B' => 13, 'C' => 13, 'D' => 13, 'E' => 13, 'F' => 14],
            ['B' => '#,##0', 'C' => '#,##0', 'D' => '#,##0', 'E' => '#,##0', 'F' => '0.0"%"'],
            ['B', 'C', 'D', 'E', 'F'],
            $period,
            fn (Worksheet $ws, int $first, int $end) => Xl::style($ws, "A{$first}:A{$end}", ['font' => ['bold' => true]]),
            false,
        );
    }
}
