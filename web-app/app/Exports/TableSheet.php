<?php

namespace App\Exports;

use App\Exports\Support\UsesSafeValueBinder;
use App\Exports\Support\Xl;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Sheet tabel dengan spanduk judul, judul kolom berwarna, baris belang, dan pengaturan cetak.
 * Baris 1 = spanduk, baris 2 = jarak, baris 3 = judul kolom, data mulai baris 4.
 */
class TableSheet implements FromArray, WithColumnWidths, WithCustomValueBinder, WithEvents, WithStrictNullComparison, WithTitle
{
    use UsesSafeValueBinder;

    public const HEADER_ROW = 3;

    /**
     * @param  list<string>  $headings
     * @param  list<array<int, mixed>>  $rows
     * @param  array<string, float>  $widths  lebar per huruf kolom
     * @param  array<string, string>  $formats  kode format angka per huruf kolom
     * @param  list<string>  $rightAligned  huruf kolom yang rata kanan
     * @param  (callable(Worksheet, int, int): void)|null  $decorate  gaya tambahan; menerima sheet, baris data pertama, baris data terakhir
     */
    public function __construct(
        private string $title,
        private string $banner,
        private array $headings,
        private array $rows,
        private array $widths,
        private array $formats = [],
        private array $rightAligned = [],
        private string $periodLabel = '',
        private $decorate = null,
        private bool $landscape = true,
    ) {}

    public function title(): string
    {
        return $this->title;
    }

    public function array(): array
    {
        // Baris pemisah memakai [null]: array kosong dibuang oleh maatwebsite/excel dan menggeser nomor baris.
        return [[$this->banner], [null], $this->headings, ...$this->rows];
    }

    public function columnWidths(): array
    {
        return $this->widths;
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event) {
            $ws = $event->sheet->getDelegate();
            $last = Xl::col(count($this->headings));
            $head = self::HEADER_ROW;
            $first = $head + 1;
            $end = $head + count($this->rows);

            Xl::banner($ws, 1, 'A', $last, Xl::BRAND, 'FFFFFF', 14, true, 30);
            $ws->getRowDimension(2)->setRowHeight(8);
            Xl::tableHeader($ws, "A{$head}:{$last}{$head}");
            Xl::tableBody($ws, 'A', $last, $first, $end);

            foreach ($this->formats as $col => $format) {
                Xl::style($ws, "{$col}{$first}:{$col}{$end}", ['numberFormat' => ['formatCode' => $format]]);
            }
            foreach ($this->rightAligned as $col) {
                Xl::style($ws, "{$col}{$head}:{$col}{$end}", ['alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'indent' => 1]]);
            }
            if ($this->decorate) {
                ($this->decorate)($ws, $first, $end);
            }

            $ws->freezePane('A'.$first);
            $ws->setAutoFilter("A{$head}:{$last}".max($head, $end));
            Xl::print($ws, $this->landscape, $head, $this->periodLabel);
        }];
    }
}
