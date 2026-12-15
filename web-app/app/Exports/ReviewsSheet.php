<?php

namespace App\Exports;

use App\Exports\Support\UsesSafeValueBinder;
use App\Exports\Support\Xl;
use App\Models\Label;
use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Conditional;

/** Seluruh ulasan pada periode, lengkap dengan label dan aspeknya. Baris 1 spanduk, baris 3 judul kolom, data mulai baris 4. */
class ReviewsSheet implements FromQuery, WithColumnWidths, WithCustomStartCell, WithCustomValueBinder, WithEvents, WithHeadings, WithMapping, WithStrictNullComparison, WithTitle
{
    use UsesSafeValueBinder;

    private int $number = 0;

    public function __construct(private Builder $reviews, private string $periodLabel = '') {}

    public function query(): Builder
    {
        return $this->reviews->with(['label:id,review_id,sentiment,source', 'aspects:id,name'])->orderBy('review_date')->orderBy('id');
    }

    public function startCell(): string
    {
        return 'A'.TableSheet::HEADER_ROW;
    }

    public function title(): string
    {
        return 'Data Ulasan';
    }

    public function headings(): array
    {
        return ['No', 'Pengulas', 'Rating', 'Tanggal (perkiraan)', 'Ulasan', 'Sentimen', 'Sumber Label', 'Aspek'];
    }

    /** @param  Review  $row */
    public function map($row): array
    {
        return [
            ++$this->number,
            $row->reviewer_name,
            $row->rating,
            $row->review_date?->format('Y-m-d'),
            $row->review_text,
            $row->label ? Label::SENTIMENTS[$row->label->sentiment] : 'Belum dilabel',
            $row->label ? Label::SOURCES[$row->label->source] : '',
            $row->aspects->pluck('name')->implode(', '),
        ];
    }

    public function columnWidths(): array
    {
        return ['A' => 7, 'B' => 24, 'C' => 9, 'D' => 20, 'E' => 90, 'F' => 15, 'G' => 20, 'H' => 36];
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event) {
            $ws = $event->sheet->getDelegate();
            $head = TableSheet::HEADER_ROW;
            $first = $head + 1;
            $end = $head + max(1, $this->reviews->toBase()->getCountForPagination());

            Xl::banner($ws, 1, 'A', 'H', Xl::BRAND, 'FFFFFF', 14, true, 30);
            $ws->setCellValue('A1', 'DATA ULASAN'.($this->periodLabel ? '  ·  '.$this->periodLabel : ''));
            $ws->getRowDimension(2)->setRowHeight(8);

            Xl::tableHeader($ws, "A{$head}:H{$head}");
            Xl::tableBody($ws, 'A', 'H', $first, $end, zebra: false);
            // Baris belang di semua kolom kecuali F (Sentimen), supaya warna sentimen tidak bentrok
            Xl::zebraRule($ws, "A{$first}:E{$end}", $first);
            Xl::zebraRule($ws, "G{$first}:H{$end}", $first);
            Xl::style($ws, "E{$first}:E{$end}", ['alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_TOP]]);
            Xl::style($ws, "H{$first}:H{$end}", ['alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_TOP]]);
            Xl::style($ws, "A{$first}:A{$end}", ['alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]]);
            Xl::style($ws, "C{$first}:C{$end}", ['alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]]);

            // Warna sentimen mengikuti isi sel (tetap benar bila pengguna mengurutkan atau mengubah)
            $rules = [];
            foreach (['Positif' => 'positive', 'Netral' => 'neutral', 'Negatif' => 'negative'] as $text => $tone) {
                [$soft, $strong] = Xl::TONES[$tone];
                $rule = new Conditional;
                $rule->setConditionType(Conditional::CONDITION_CELLIS)->setOperatorType(Conditional::OPERATOR_EQUAL)->addCondition('"'.$text.'"');
                $rule->getStyle()->getFill()->setFillType('solid')->getEndColor()->setRGB($soft);
                $rule->getStyle()->getFont()->setBold(true)->getColor()->setRGB($strong);
                $rules[] = $rule;
            }
            $ws->getStyle("F{$first}:F{$end}")->setConditionalStyles($rules);
            Xl::style($ws, "F{$first}:F{$end}", ['alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]]);

            $ws->freezePane('A'.$first);
            $ws->setAutoFilter("A{$head}:H{$end}");
            Xl::print($ws, true, $head, $this->periodLabel);
        }];
    }
}
