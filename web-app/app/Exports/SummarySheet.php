<?php

namespace App\Exports;

use App\Exports\Support\UsesSafeValueBinder;
use App\Exports\Support\Xl;
use App\Models\Label;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Sheet "Ringkasan": lembar muka laporan (spanduk, identitas, kartu KPI, sorotan, komposisi sentimen).
 * Isi sel disusun di sini, gaya diterapkan setelah sheet terbentuk lewat daftar operasi ($ops).
 */
class SummarySheet implements FromArray, WithColumnWidths, WithCustomValueBinder, WithEvents, WithStrictNullComparison, WithTitle
{
    use UsesSafeValueBinder;

    private const LAST = 'I';          // kolom B..I dipakai; A hanya margin

    private const CHARS = 118;         // perkiraan karakter per baris pada lebar gabungan B:I

    /** @var list<array<int, mixed>> */
    private array $rows = [];

    /** @var list<callable(Worksheet): void> */
    private array $ops = [];

    private string $periodLabel;

    public function __construct(array $report, private ?string $notes, string $author, Carbon $now)
    {
        $this->periodLabel = $report['period']['label'];
        $this->build($report, $author, $now);
    }

    public function title(): string
    {
        return 'Ringkasan';
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function columnWidths(): array
    {
        return ['A' => 2.5, 'B' => 17, 'C' => 17, 'D' => 17, 'E' => 17, 'F' => 17, 'G' => 17, 'H' => 17, 'I' => 17];
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event) {
            $ws = $event->sheet->getDelegate();
            foreach ($this->ops as $op) {
                $op($ws);
            }
            Xl::print($ws, false, null, $this->periodLabel);
        }];
    }

    /**
     * Tambah baris (sel pertama = kolom A) dan kembalikan nomor barisnya. Baris kosong harus [null]:
     * maatwebsite/excel membuang array kosong sehingga nomor baris berikutnya bergeser.
     */
    private function row(array $cells = [], ?float $height = null): int
    {
        $this->rows[] = $cells ?: [null];
        $number = count($this->rows);

        if ($height !== null) {
            $this->ops[] = fn (Worksheet $ws) => $ws->getRowDimension($number)->setRowHeight($height);
        }

        return $number;
    }

    private function op(callable $op): void
    {
        $this->ops[] = $op;
    }

    private function section(string $title): void
    {
        $r = $this->row(['', $title], 22);
        $this->op(function (Worksheet $ws) use ($r) {
            $ws->mergeCells("B{$r}:".self::LAST.$r);
            Xl::style($ws, "B{$r}:".self::LAST.$r, [
                'font' => ['name' => 'Calibri', 'size' => 11, 'bold' => true, 'color' => ['rgb' => Xl::BRAND_DARK]],
                'alignment' => ['vertical' => Alignment::VERTICAL_BOTTOM],
                'borders' => ['bottom' => Xl::border(Xl::BRAND, Border::BORDER_MEDIUM)],
            ]);
        });
    }

    private function spacer(float $height = 10): void
    {
        $this->row([], $height);
    }

    private function build(array $report, string $author, Carbon $now): void
    {
        $t = $report['totals'];
        $labeled = $t['labeled'];
        $pct = fn (int $n) => $labeled ? $n / $labeled : 0;

        $this->spacer(6);

        // Spanduk judul
        $r = $this->row(['', 'LAPORAN ANALISIS SENTIMEN ULASAN GOOGLE MAPS'], 38);
        $this->op(fn (Worksheet $ws) => Xl::banner($ws, $r, 'B', self::LAST, Xl::BRAND, 'FFFFFF', 17, true, 38));
        $r = $this->row(['', 'RSUD dr. Loekmono Hadi Kudus  ·  Evaluasi layanan berdasarkan ulasan pasien'], 24);
        $this->op(fn (Worksheet $ws) => Xl::banner($ws, $r, 'B', self::LAST, Xl::BRAND_DARK, 'DCE6FE', 11, false, 24));
        $this->spacer(8);

        // Identitas
        foreach ([
            ['Periode', $report['period']['label']],
            ['Tanggal dibuat', $now->translatedFormat('d F Y, H.i')],
            ['Disusun oleh', $author],
            ['Cakupan data', number_format($t['reviews'], 0, ',', '.').' ulasan, '.number_format($labeled, 0, ',', '.').' berlabel'],
        ] as [$label, $value]) {
            $r = $this->row(['', $label, $value], 20);
            $this->op(function (Worksheet $ws) use ($r) {
                $ws->mergeCells("C{$r}:".self::LAST.$r);
                Xl::style($ws, "B{$r}", ['font' => ['name' => 'Calibri', 'size' => 10, 'color' => ['rgb' => Xl::MUTED]], 'fill' => Xl::fill(Xl::SOFT), 'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1]]);
                Xl::style($ws, "C{$r}:".self::LAST.$r, ['font' => ['name' => 'Calibri', 'size' => 10, 'bold' => true, 'color' => ['rgb' => Xl::NAVY]], 'fill' => Xl::fill(Xl::SOFT), 'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_LEFT, 'indent' => 1]]);
                Xl::style($ws, "B{$r}:".self::LAST.$r, ['borders' => ['bottom' => Xl::border()]]);
            });
        }
        $this->spacer();

        // Kartu KPI
        $this->section('RINGKASAN');
        $over = count($report['recommendations']);
        $cards = [
            ['TOTAL ULASAN', $t['reviews'], '#,##0', Xl::BRAND, Xl::NAVY],
            ['ULASAN BERLABEL', $labeled, '#,##0', '16A68D', Xl::NAVY],
            ['RATA-RATA RATING', $t['avg_rating'], '0.00" / 5"', Xl::NEUTRAL, Xl::NAVY],
            ['ASPEK MELEWATI BATAS', $over, '0', Xl::NEGATIVE, $over ? 'C9431A' : Xl::NAVY],
        ];
        $labelRow = $this->row(['', $cards[0][0], '', $cards[1][0], '', $cards[2][0], '', $cards[3][0]], 20);
        $valueRow = $this->row(['', $cards[0][1], '', $cards[1][1], '', $cards[2][1], '', $cards[3][1]], 36);
        $this->op(function (Worksheet $ws) use ($cards, $labelRow, $valueRow) {
            foreach ($cards as $i => [, , $format, $accent, $ink]) {
                $c1 = Xl::col(2 + $i * 2);
                $c2 = Xl::col(3 + $i * 2);
                $ws->mergeCells("{$c1}{$labelRow}:{$c2}{$labelRow}");
                $ws->mergeCells("{$c1}{$valueRow}:{$c2}{$valueRow}");
                Xl::style($ws, "{$c1}{$labelRow}:{$c2}{$labelRow}", [
                    'font' => ['name' => 'Calibri', 'size' => 8.5, 'bold' => true, 'color' => ['rgb' => Xl::MUTED]],
                    'fill' => Xl::fill(Xl::SOFT),
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_LEFT, 'indent' => 1],
                    'borders' => ['top' => Xl::border($accent, Border::BORDER_THICK), 'left' => Xl::border(), 'right' => Xl::border()],
                ]);
                Xl::style($ws, "{$c1}{$valueRow}:{$c2}{$valueRow}", [
                    'font' => ['name' => 'Calibri', 'size' => 22, 'bold' => true, 'color' => ['rgb' => $ink]],
                    'fill' => Xl::fill(Xl::SOFT),
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_LEFT, 'indent' => 1],
                    'borders' => ['bottom' => Xl::border(), 'left' => Xl::border(), 'right' => Xl::border()],
                    'numberFormat' => ['formatCode' => $format],
                ]);
            }
        });
        $this->spacer();

        // Sorotan
        $this->section('SOROTAN');
        foreach ($report['highlights'] as $line) {
            $text = '•  '.$line;
            $r = $this->row(['', $text], Xl::wrappedHeight($text, self::CHARS));
            $this->op(function (Worksheet $ws) use ($r) {
                $ws->mergeCells("B{$r}:".self::LAST.$r);
                Xl::style($ws, "B{$r}:".self::LAST.$r, [
                    'font' => ['name' => 'Calibri', 'size' => 10.5, 'color' => ['rgb' => Xl::NAVY]],
                    'fill' => Xl::fill(Xl::HIGHLIGHT),
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true, 'indent' => 1],
                ]);
                Xl::style($ws, "B{$r}", ['borders' => ['left' => Xl::border(Xl::BRAND, Border::BORDER_THICK)]]);
            });
        }
        $this->spacer();

        // Komposisi sentimen
        $this->section('KOMPOSISI SENTIMEN');
        $head = $this->row(['', 'Sentimen', 'Jumlah', 'Persentase', 'Proporsi'], 24);
        $this->op(function (Worksheet $ws) use ($head) {
            $ws->mergeCells("E{$head}:".self::LAST.$head);
            Xl::tableHeader($ws, "B{$head}:".self::LAST.$head);
        });
        $first = $head + 1;
        $last = $first + 2;
        $this->op(fn (Worksheet $ws) => Xl::tableBody($ws, 'B', self::LAST, $first, $last));
        foreach ($report['sentiment'] as $key => $n) {
            $bar = str_repeat('█', (int) round($pct($n) * 40));
            $r = $this->row(['', Label::SENTIMENTS[$key], $n, $pct($n), $bar], 22);
            $this->op(function (Worksheet $ws) use ($r, $key) {
                $ws->mergeCells("E{$r}:".self::LAST.$r);
                [$soft] = Xl::TONES[$key];
                Xl::style($ws, "B{$r}", ['fill' => Xl::fill($soft), 'font' => ['bold' => true], 'borders' => ['left' => Xl::border(match ($key) { 'positive' => Xl::POSITIVE, 'neutral' => Xl::NEUTRAL, default => Xl::NEGATIVE }, Border::BORDER_THICK)]]);
                Xl::style($ws, "C{$r}", ['numberFormat' => ['formatCode' => '#,##0'], 'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT]]);
                Xl::style($ws, "D{$r}", ['numberFormat' => ['formatCode' => '0.0%'], 'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT]]);
                Xl::style($ws, "E{$r}", ['font' => ['color' => ['rgb' => match ($key) { 'positive' => Xl::POSITIVE, 'neutral' => Xl::NEUTRAL, default => Xl::NEGATIVE }], 'size' => 11]]);
            });
        }
        $total = $this->row(['', 'Total berlabel', $labeled, $labeled ? 1 : 0], 22);
        $this->op(function (Worksheet $ws) use ($first, $total) {
            Xl::style($ws, "C{$first}:C{$total}", ['numberFormat' => ['formatCode' => '#,##0'], 'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT]]);
            Xl::style($ws, "D{$first}:D{$total}", ['numberFormat' => ['formatCode' => '0.0%'], 'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT]]);
            Xl::style($ws, "B{$total}:".self::LAST.$total, ['font' => ['bold' => true, 'name' => 'Calibri', 'size' => 10], 'borders' => ['top' => Xl::border(Xl::BRAND_DARK, Border::BORDER_MEDIUM)]]);
        });
        $this->spacer();

        // Dasar analisis
        $this->section('DASAR ANALISIS');
        $sources = collect($report['sources'])->filter()->map(fn ($n, $k) => Label::SOURCES[$k].' ('.number_format($n, 0, ',', '.').')')->implode(', ');
        $basis = [['Sumber label', $sources ?: '-']];
        if ($m = $report['model']) {
            $basis[] = ['Model aktif', '#'.$m->id.'  '.$m->scenario()];
            $basis[] = ['Kinerja model', 'Accuracy '.number_format($m->accuracy * 100, 1, ',', '.').'%  ·  F1-score makro '.number_format($m->macro_f1 * 100, 1, ',', '.').'%'];
        }
        $basis[] = ['Rekomendasi', 'Muncul bila persentase negatif aspek mencapai batasnya, dengan minimal 10 ulasan berlabel'];
        foreach ($basis as [$label, $value]) {
            $r = $this->row(['', $label, $value], 20);
            $this->op(function (Worksheet $ws) use ($r) {
                $ws->mergeCells("C{$r}:".self::LAST.$r);
                Xl::style($ws, "B{$r}", ['font' => ['name' => 'Calibri', 'size' => 10, 'color' => ['rgb' => Xl::MUTED]], 'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1]]);
                Xl::style($ws, "C{$r}:".self::LAST.$r, ['font' => ['name' => 'Calibri', 'size' => 10, 'color' => ['rgb' => Xl::NAVY]], 'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_LEFT, 'indent' => 1]]);
                Xl::style($ws, "B{$r}:".self::LAST.$r, ['borders' => ['bottom' => Xl::border()]]);
            });
        }

        if ($this->notes) {
            $this->spacer();
            $this->section('CATATAN');
            $r = $this->row(['', $this->notes], Xl::wrappedHeight($this->notes, self::CHARS, 15, 10));
            $this->op(function (Worksheet $ws) use ($r) {
                $ws->mergeCells("B{$r}:".self::LAST.$r);
                Xl::style($ws, "B{$r}:".self::LAST.$r, [
                    'font' => ['name' => 'Calibri', 'size' => 10.5, 'color' => ['rgb' => Xl::NAVY]],
                    'fill' => Xl::fill(Xl::SOFT),
                    'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true, 'indent' => 1],
                ]);
            });
        }

        $this->spacer();
        $foot = 'Catatan: tanggal ulasan adalah perkiraan dari teks relatif Google Maps (mis. "3 bulan lalu") terhadap tanggal pengambilan data.';
        $r = $this->row(['', $foot], Xl::wrappedHeight($foot, self::CHARS + 10, 12, 4));
        $this->op(function (Worksheet $ws) use ($r) {
            $ws->mergeCells("B{$r}:".self::LAST.$r);
            Xl::style($ws, "B{$r}", ['font' => ['name' => 'Calibri', 'size' => 8.5, 'italic' => true, 'color' => ['rgb' => Xl::MUTED]], 'alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_TOP]]);
        });
    }
}
