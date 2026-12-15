<?php

namespace Tests\Feature;

use App\Exports\PredictionsExport;
use App\Exports\ReportExport;
use App\Models\Label;
use App\Models\Prediction;
use App\Models\PredictionBatch;
use App\Models\PreprocessedReview;
use App\Models\Review;
use App\Services\Report\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/**
 * Injeksi formula (CSV/Excel injection): teks ulasan ditulis orang lain, jadi sel yang diawali = + - @ tidak
 * boleh dijalankan sebagai rumus ketika laporan atau hasil prediksi dibuka di Excel.
 */
class ExportSafetyTest extends TestCase
{
    use RefreshDatabase;

    private const PAYLOADS = ['=HYPERLINK("http://jahat.test","klik")', '=1+1', '+SUM(1,1)', '-2+3', '@SUM(1,1)'];

    private function readXlsx(string $raw): \PhpOffice\PhpSpreadsheet\Spreadsheet
    {
        $tmp = tempnam(sys_get_temp_dir(), 'x').'.xlsx';
        file_put_contents($tmp, $raw);
        $book = IOFactory::load($tmp);
        unlink($tmp);

        return $book;
    }

    public function test_report_excel_never_turns_review_text_into_formulas(): void
    {
        foreach (self::PAYLOADS as $i => $payload) {
            $review = Review::create(['reviewer_name' => $payload, 'rating' => 1, 'review_text' => $payload, 'review_date' => '2026-05-01']);
            PreprocessedReview::create(['review_id' => $review->id, 'case_folding' => 'x', 'cleaning' => 'x', 'normalization' => 'x', 'tokenizing' => ['x'], 'stopword_removal' => 'x', 'stemming' => 'x']);
            Label::create(['review_id' => $review->id, 'sentiment' => 'negative', 'source' => 'manual']);
        }

        $service = app(ReportService::class);
        $book = $this->readXlsx(Excel::raw(new ReportExport($service->build(), $service->reviews(null, null), '=CATATAN()', '=Penyusun()'), ExcelFormat::XLSX));

        $formulas = [];
        foreach ($book->getAllSheets() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                foreach ($row->getCellIterator() as $cell) {
                    if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                        $formulas[] = $sheet->getTitle().'!'.$cell->getCoordinate().' '.$cell->getValue();
                    }
                }
            }
        }
        $this->assertSame([], $formulas, 'tidak boleh ada sel berformula pada laporan Excel');

        // Isinya tetap utuh (bukan dihapus), hanya diperlakukan sebagai teks.
        $texts = collect($book->getSheetByName('Data Ulasan')->toArray())->flatten()->filter()->all();
        $this->assertContains('=1+1', $texts);
        $this->assertContains('=HYPERLINK("http://jahat.test","klik")', $texts);
    }

    public function test_prediction_exports_neutralise_formulas_in_both_formats(): void
    {
        $user = $this->admin();
        $batch = PredictionBatch::create(['user_id' => $user->id, 'name' => 'uji.csv', 'total' => count(self::PAYLOADS)]);
        foreach (self::PAYLOADS as $payload) {
            Prediction::create(['user_id' => $user->id, 'batch_id' => $batch->id, 'text' => $payload, 'sentiment' => 'negative', 'confidence' => 0.9, 'probabilities' => ['negative' => 0.9, 'neutral' => 0.05, 'positive' => 0.05]]);
        }

        // XLSX: sel tetap bertipe teks dan isinya utuh.
        $book = $this->readXlsx(Excel::raw(new PredictionsExport($batch->id), ExcelFormat::XLSX));
        $sheet = $book->getActiveSheet();
        foreach (range(2, 1 + count(self::PAYLOADS)) as $row) {
            $this->assertNotSame(DataType::TYPE_FORMULA, $sheet->getCell("B{$row}")->getDataType(), "B{$row}");
        }
        $this->assertSame('=1+1', $sheet->getCell('B3')->getValue());

        // CSV: Excel menafsirkan = + - @ di awal sel, jadi diberi awalan apostrof.
        $csv = Excel::raw(new PredictionsExport($batch->id, csv: true), ExcelFormat::CSV);
        foreach (self::PAYLOADS as $payload) {
            $this->assertStringContainsString("'".str_replace('"', '""', $payload), $csv);
            $this->assertStringNotContainsString('"'.str_replace('"', '""', $payload).'"', $csv, 'nilai berbahaya tidak boleh ditulis apa adanya');
        }
    }

    public function test_download_route_uses_the_safe_format_for_csv(): void
    {
        $user = $this->manager();
        $batch = PredictionBatch::create(['user_id' => $user->id, 'name' => 'uji.csv', 'total' => 1]);
        Prediction::create(['user_id' => $user->id, 'batch_id' => $batch->id, 'text' => '=1+1', 'sentiment' => 'positive', 'confidence' => 0.8, 'probabilities' => ['positive' => 0.8, 'neutral' => 0.1, 'negative' => 0.1]]);

        $response = $this->actingAs($user)->get("/prediction/batches/{$batch->id}/download/csv")->assertOk();

        $this->assertStringContainsString("'=1+1", file_get_contents($response->baseResponse->getFile()->getPathname()));
    }
}
