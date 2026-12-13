<?php

namespace Tests\Feature;

use App\Exports\ReportExport;
use App\Models\Aspect;
use App\Models\Label;
use App\Models\ModelTraining;
use App\Models\PreprocessedReview;
use App\Models\Review;
use App\Services\Aspect\AspectService;
use App\Services\Report\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private function review(string $text, string $sentiment, string $date, int $rating = 3): Review
    {
        static $n = 0;
        $n++;
        $review = Review::create(['reviewer_name' => "P$n", 'rating' => $rating, 'review_text' => "$text #$n", 'review_date' => $date]);
        PreprocessedReview::create(['review_id' => $review->id, 'case_folding' => $text, 'cleaning' => $text, 'normalization' => $text,
            'tokenizing' => [$text], 'stopword_removal' => $text, 'stemming' => $text]);
        Label::create(['review_id' => $review->id, 'sentiment' => $sentiment, 'source' => 'manual']);

        return $review;
    }

    /** 12 ulasan antrean (9 negatif = 75%) dan 12 ulasan dokter (1 negatif), tersebar pada dua bulan. */
    private function seedScenario(): void
    {
        Aspect::create(['name' => 'Antrean', 'keywords' => ['antri'], 'threshold' => 60, 'recommendation' => 'Perbaiki sistem antrean.']);
        Aspect::create(['name' => 'Dokter', 'keywords' => ['dokter'], 'threshold' => 60]);

        foreach (range(1, 12) as $i) {
            $this->review('antrian lama', $i <= 9 ? 'negative' : 'positive', $i <= 6 ? '2026-05-10' : '2026-06-20', $i <= 9 ? 1 : 5);
            $this->review('dokter ramah', $i === 1 ? 'negative' : 'positive', '2026-06-15', 5);
        }
        app(AspectService::class)->analyze();
    }

    public function test_build_summarizes_period_trend_and_recommendations(): void
    {
        $this->seedScenario();
        $report = app(ReportService::class)->build();

        $this->assertSame(24, $report['totals']['reviews']);
        $this->assertSame(['positive' => 14, 'neutral' => 0, 'negative' => 10], $report['sentiment']);
        $this->assertSame('Seluruh periode', $report['period']['label']);
        $this->assertSame('month', $report['trend']['granularity']);
        $this->assertSame(['2026-05', '2026-06'], array_column($report['trend']['rows'], 'key'));
        $this->assertSame(['positive' => 0, 'neutral' => 0, 'negative' => 6], collect($report['trend']['rows'][0])->only(['positive', 'neutral', 'negative'])->all());

        $this->assertCount(1, $report['recommendations']);
        $rec = $report['recommendations'][0];
        $this->assertSame(['Antrean', 75.0, 60, 'Perbaiki sistem antrean.'], [$rec['aspect'], $rec['pct'], $rec['threshold'], $rec['text']]);
        $this->assertCount(10, $report['top_negative']);
    }

    public function test_period_filter_limits_every_section(): void
    {
        $this->seedScenario();

        $june = app(ReportService::class)->build(Carbon::parse('2026-06-01'), Carbon::parse('2026-06-30')->endOfDay());

        $this->assertSame(18, $june['totals']['reviews']);
        $this->assertSame(['positive' => 14, 'neutral' => 0, 'negative' => 4], $june['sentiment']);
        $this->assertSame(['2026-06'], array_column($june['trend']['rows'], 'key'));
        $queue = $june['aspects']->firstWhere('aspect.name', 'Antrean');
        $this->assertSame(6, $queue->mentions, 'jumlah aspek ikut dibatasi periode');
        $this->assertSame([], $june['recommendations'], '3 dari 6 negatif = 50%, di bawah batas 60%');
        $this->assertSame('01 Jun 2026 – 30 Jun 2026', $june['period']['label']);

        $this->assertSame(0, app(ReportService::class)->build(Carbon::parse('2030-01-01'))['totals']['reviews']);
    }

    public function test_recommendation_requires_minimum_sample_and_inactive_aspects_are_skipped(): void
    {
        Aspect::create(['name' => 'Kecil', 'keywords' => ['kecil'], 'threshold' => 50]);
        Aspect::create(['name' => 'Mati', 'keywords' => ['mati'], 'threshold' => 10, 'is_active' => false]);
        foreach (range(1, 5) as $i) {
            $this->review('kecil sekali', 'negative', '2026-05-01');
            $this->review('mati lampu', 'negative', '2026-05-01');
        }
        app(AspectService::class)->analyze();

        $report = app(ReportService::class)->build();

        $this->assertSame([], $report['recommendations'], '5 ulasan < batas sampel minimum 10');
        $this->assertSame(['Kecil'], $report['aspects']->pluck('aspect.name')->all(), 'aspek nonaktif tidak dilaporkan');
    }

    public function test_trend_switches_to_years_for_long_periods(): void
    {
        foreach (range(0, 30) as $m) {
            $this->review('x', 'positive', Carbon::parse('2024-01-15')->addMonths($m)->toDateString());
        }

        $trend = app(ReportService::class)->build()['trend'];

        $this->assertSame('year', $trend['granularity']);
        $this->assertSame(['2024', '2025', '2026'], array_column($trend['rows'], 'key'));
    }

    public function test_trend_uses_years_when_dates_are_sparse_even_with_few_filled_months(): void
    {
        // Tanggal lama hanyalah perkiraan ("2 tahun lalu"): hanya 3 bulan terisi tetapi rentangnya 10 tahun.
        foreach (['2016-12-13', '2021-12-13', '2026-12-13'] as $date) {
            $this->review('x', 'positive', $date);
        }

        $trend = app(ReportService::class)->build()['trend'];

        $this->assertSame('year', $trend['granularity']);
        $this->assertSame(['2016', '2021', '2026'], array_column($trend['rows'], 'key'));
    }

    public function test_aspects_near_the_threshold_are_listed_as_watch_not_recommendations(): void
    {
        Aspect::create(['name' => 'Antrean', 'keywords' => ['antri'], 'threshold' => 60]);   // 55%: dalam 10 poin di bawah batas
        Aspect::create(['name' => 'Parkir', 'keywords' => ['parkir'], 'threshold' => 60]);   // 30%: jauh di bawah batas
        foreach (range(1, 20) as $i) {
            $this->review('antrian panjang', $i <= 11 ? 'negative' : 'positive', '2026-05-01');
            $this->review('parkir luas', $i <= 6 ? 'negative' : 'positive', '2026-05-01');
        }
        app(AspectService::class)->analyze();

        $report = app(ReportService::class)->build();

        $this->assertSame([], $report['recommendations']);
        $this->assertSame(['Antrean'], array_column($report['watch'], 'aspect'));
        $this->assertSame(55.0, $report['watch'][0]['pct']);

        $this->actingAs($this->admin())->get('/reports')->assertSee('Perlu dipantau')->assertSee('55,0% negatif dari batas 60%');
        $this->actingAs($this->admin())->get('/reports/pdf')->assertOk();
    }

    public function test_pdf_safe_strips_emoji_and_control_characters(): void
    {
        $this->assertSame('Bagus sekali ya', ReportService::pdfSafe("Bagus 😀 sekali\u{0007}\n\n  ya 🫶🏻"));
    }

    public function test_pages_render_for_both_roles_and_validate_period(): void
    {
        $this->seedScenario();
        ModelTraining::create(['model_key' => (string) \Str::uuid(), 'algorithm' => 'svm', 'train_ratio' => 80, 'ngram_max' => 1, 'balanced' => false, 'n_train' => 1, 'n_test' => 1, 'n_features' => 1,
            'accuracy' => 0.93, 'precision' => 0.9, 'recall' => 0.9, 'f1' => 0.9, 'macro_f1' => 0.69, 'confusion_matrix' => [[1]], 'report' => [], 'class_counts' => [], 'model_path' => 'x', 'is_active' => true]);

        foreach ([$this->admin(), $this->manager()] as $user) {
            $this->actingAs($user)->get('/reports')->assertOk()
                ->assertSee('Laporan Analisis Sentimen')->assertSee('Rekomendasi Perbaikan Layanan')->assertSee('Perbaiki sistem antrean.')
                ->assertSee('75,0% negatif')->assertSee('Unduh PDF')->assertSee('Contoh Ulasan Negatif Terbaru')->assertSee('F1 makro 69,0%');
        }

        $this->actingAs($this->admin())->get('/reports?from=2026-06-01&to=2026-06-30')->assertOk()->assertSee('Tidak ada aspek yang proporsi')->assertDontSee('Perbaiki sistem antrean.');
        $this->actingAs($this->admin())->get('/reports?from=2030-01-01')->assertSee('Tidak ada ulasan pada periode ini');
        $this->actingAs($this->admin())->get('/reports?from=2026-06-30&to=2026-06-01')->assertSessionHasErrors('to');
        $this->actingAs($this->admin())->get('/reports/pdf?from=bukan-tanggal')->assertSessionHasErrors('from');
    }

    public function test_pdf_download_contains_a_real_pdf_with_notes_and_emoji_safe(): void
    {
        $this->seedScenario();
        $this->review('dokter 😀 kurang ramah 🙏', 'negative', '2026-06-18');

        $response = $this->actingAs($this->manager())->get('/reports/pdf?notes='.urlencode("Prioritaskan antrean.\nTindak lanjut bulan depan."))->assertOk();

        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertStringContainsString('laporan-sentimen-', $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertGreaterThan(5000, strlen($response->getContent()));
    }

    /** Baca workbook hasil ekspor dari byte mentah. */
    private function load(\App\Exports\ReportExport $export): \PhpOffice\PhpSpreadsheet\Spreadsheet
    {
        $tmp = tempnam(sys_get_temp_dir(), 'rep').'.xlsx';
        file_put_contents($tmp, Excel::raw($export, ExcelFormat::XLSX));
        $book = IOFactory::load($tmp);
        unlink($tmp);

        return $book;
    }

    private function export(?string $notes = null, ?Carbon $from = null, ?Carbon $to = null, ?\Illuminate\Database\Eloquent\Builder $reviews = null): \App\Exports\ReportExport
    {
        $service = app(ReportService::class);

        return new ReportExport($service->build($from, $to), $reviews ?? $service->reviews($from, $to), $notes, 'Administrator', Carbon::parse('2026-12-14 09:30'));
    }

    public function test_excel_download_has_all_sheets_with_data(): void
    {
        $this->seedScenario();
        $response = $this->actingAs($this->admin())->get('/reports/excel?notes=Catatan+uji')->assertOk();
        $this->assertStringContainsString('.xlsx', $response->headers->get('content-disposition'));

        $book = $this->load($this->export('Catatan uji'));

        $this->assertSame(['Ringkasan', 'Per Aspek', 'Rekomendasi', 'Tren', 'Data Ulasan'], $book->getSheetNames());

        // Ringkasan: judul, identitas, catatan, dan kartu KPI (nilai berada tepat di bawah labelnya)
        $summary = $book->getSheetByName('Ringkasan')->toArray();
        $cells = collect($summary)->flatten()->filter(fn ($c) => $c !== null && $c !== '');
        $this->assertTrue($cells->contains('LAPORAN ANALISIS SENTIMEN ULASAN GOOGLE MAPS'));
        $this->assertTrue($cells->contains('Administrator'));
        $this->assertTrue($cells->contains('Catatan uji'));
        $this->assertTrue($cells->contains('14 Desember 2026, 09.30'));
        foreach (['TOTAL ULASAN' => 24, 'ULASAN BERLABEL' => 24, 'ASPEK MELEWATI BATAS' => 1] as $label => $expected) {
            foreach ($summary as $r => $row) {
                if (($col = array_search($label, $row, true)) !== false) {
                    $this->assertEquals($expected, $summary[$r + 1][$col], $label);
                }
            }
        }

        // Per Aspek: baris 1 spanduk, baris 3 judul, data mulai baris 4 (indeks 3)
        $aspects = $book->getSheetByName('Per Aspek')->toArray(null, true, false);
        $this->assertSame(['Aspek', 'Disebut', 'Positif', 'Netral', 'Negatif', '% Negatif', 'Batas (%)', 'Rating Rata-rata', 'Status'], $aspects[2]);
        $this->assertEquals(['Antrean', 12, 3, 0, 9, 75, 60], array_slice($aspects[3], 0, 7));
        $this->assertNotNull($aspects[3][3], 'nilai 0 tetap ditulis, bukan dikosongkan');
        $this->assertSame('Melewati batas', $aspects[3][8]);

        $recommendations = $book->getSheetByName('Rekomendasi')->toArray(null, true, false);
        $this->assertEquals([1, 'Antrean', 'Melewati batas', 75, 60, 9, 'Perbaiki sistem antrean.'], $recommendations[3]);

        $data = $book->getSheetByName('Data Ulasan')->toArray();
        $this->assertCount(27, $data, 'spanduk + jarak + judul + 24 ulasan');
        $this->assertSame('No', $data[2][0]);
        $this->assertContains('Antrean', array_column($data, 7));
    }

    public function test_excel_sheets_are_print_ready(): void
    {
        $this->seedScenario();
        $book = $this->load($this->export());

        $landscape = ['Per Aspek' => true, 'Rekomendasi' => true, 'Data Ulasan' => true, 'Ringkasan' => false, 'Tren' => false];
        foreach ($book->getAllSheets() as $ws) {
            $setup = $ws->getPageSetup();
            $this->assertSame(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4, $setup->getPaperSize(), $ws->getTitle());
            $this->assertSame($landscape[$ws->getTitle()] ? 'landscape' : 'portrait', $setup->getOrientation(), $ws->getTitle());
            $this->assertTrue($setup->getFitToPage(), $ws->getTitle());
            $this->assertSame([1, 0], [$setup->getFitToWidth(), $setup->getFitToHeight()], $ws->getTitle());
            $this->assertStringContainsString('&P dari &N', $ws->getHeaderFooter()->getOddFooter(), $ws->getTitle());

            if ($ws->getTitle() !== 'Ringkasan') {
                $this->assertSame([3, 3], $setup->getRowsToRepeatAtTop(), 'judul kolom diulang tiap halaman cetak');
                $this->assertSame('A4', $ws->getFreezePane());
            }
        }

        $properties = $book->getProperties();
        $this->assertSame(['Administrator', 'RSUD dr. Loekmono Hadi Kudus'], [$properties->getCreator(), $properties->getCompany()]);
    }

    public function test_period_filter_applies_to_the_excel_data_sheet(): void
    {
        $this->seedScenario();
        $from = Carbon::parse('2026-05-01');
        $to = Carbon::parse('2026-05-31')->endOfDay();

        $data = $this->load($this->export(null, $from, $to))->getSheetByName('Data Ulasan')->toArray();

        $this->assertCount(9, $data, 'spanduk + jarak + judul + 6 ulasan bulan Mei');
    }

    public function test_excel_without_recommendations_shows_an_explanatory_row(): void
    {
        $this->review('dokter ramah', 'positive', '2026-05-01');

        $sheet = $this->load($this->export())->getSheetByName('Rekomendasi')->toArray();

        $this->assertStringContainsString('Tidak ada aspek', $sheet[3][1]);
    }
}
