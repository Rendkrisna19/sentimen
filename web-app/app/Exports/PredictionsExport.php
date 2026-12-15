<?php

namespace App\Exports;

use App\Exports\Support\CsvSafe;
use App\Exports\Support\UsesSafeValueBinder;
use App\Models\Label;
use App\Models\Prediction;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Hasil prediksi satu batch sebagai CSV atau Excel. */
class PredictionsExport implements FromQuery, WithColumnWidths, WithCustomCsvSettings, WithCustomValueBinder, WithHeadings, WithMapping, WithStyles
{
    use UsesSafeValueBinder;

    private int $number = 0;

    /** @param  bool  $csv  true bila diunduh sebagai CSV: sel berawalan = + - @ diberi apostrof (injeksi formula) */
    public function __construct(private int $batchId, private bool $csv = false) {}

    public function query(): Builder
    {
        return Prediction::query()->where('batch_id', $this->batchId)->orderBy('id');
    }

    public function headings(): array
    {
        return ['No', 'Teks Ulasan', 'Prediksi', 'Keyakinan (%)', 'Prob. Positif (%)', 'Prob. Netral (%)', 'Prob. Negatif (%)'];
    }

    /** @param  Prediction  $row */
    public function map($row): array
    {
        $p = $row->probabilities;
        $percent = fn ($v) => $v === null ? '' : round($v * 100, 1);

        return [
            ++$this->number,
            $this->csv ? CsvSafe::cell($row->text) : $row->text,
            $row->sentiment ? Label::SENTIMENTS[$row->sentiment] : 'Tidak dapat diprediksi',
            $percent($row->confidence),
            $percent($p['positive'] ?? null),
            $percent($p['neutral'] ?? null),
            $percent($p['negative'] ?? null),
        ];
    }

    public function columnWidths(): array
    {
        return ['A' => 7, 'B' => 90, 'C' => 22, 'D' => 14, 'E' => 17, 'F' => 16, 'G' => 17];
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    /** UTF-8 BOM agar Excel membaca karakter Indonesia dengan benar saat membuka CSV. */
    public function getCsvSettings(): array
    {
        return ['use_bom' => true];
    }
}
