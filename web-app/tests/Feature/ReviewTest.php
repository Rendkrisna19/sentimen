<?php

namespace Tests\Feature;

use App\Models\Label;
use App\Models\Review;
use App\Services\ReviewImport\GoogleMapsCsvParser;
use App\Services\ReviewImport\RelativeDateParser;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private function makeReview(array $attrs = []): Review
    {
        static $n = 0;
        $n++;

        return Review::create($attrs + [
            'reviewer_name' => "Pengulas $n",
            'rating' => 5,
            'review_text' => "Pelayanan sangat baik nomor $n",
            'review_date' => '2026-06-01',
        ]);
    }

    public function test_guest_cannot_open_reviews(): void
    {
        $this->get('/reviews')->assertRedirect('/login');
    }

    public function test_index_lists_reviews_and_filters(): void
    {
        $this->makeReview(['review_text' => 'Antrean lama sekali', 'rating' => 1]);
        $this->makeReview(['review_text' => 'Dokter ramah', 'rating' => 5]);

        $user = $this->admin();

        $this->actingAs($user)->get('/reviews')->assertOk()->assertSee('Antrean lama sekali')->assertSee('Dokter ramah');

        $this->actingAs($user)->get('/reviews?rating=1')->assertSee('Antrean lama sekali')->assertDontSee('Dokter ramah');
        $this->actingAs($user)->get('/reviews?q=ramah')->assertSee('Dokter ramah')->assertDontSee('Antrean lama sekali');
    }

    public function test_sentiment_filter_uses_labels(): void
    {
        $neg = $this->makeReview(['review_text' => 'Buruk sekali']);
        $this->makeReview(['review_text' => 'Belum diberi label']);
        Label::create(['review_id' => $neg->id, 'sentiment' => 'negative', 'source' => 'manual']);

        $user = $this->admin();

        $this->actingAs($user)->get('/reviews?sentiment=negative')->assertSee('Buruk sekali')->assertDontSee('Belum diberi label');
        $this->actingAs($user)->get('/reviews?sentiment=unlabeled')->assertSee('Belum diberi label')->assertDontSee('Buruk sekali');
    }

    public function test_partial_request_returns_only_results(): void
    {
        $this->makeReview(['review_text' => 'Ulasan sebagian']);

        $response = $this->actingAs($this->admin())->get('/reviews', ['X-Partial' => 'results']);

        $response->assertOk()->assertSee('Ulasan sebagian')->assertDontSee('<html', false)->assertDontSee('Impor Data Ulasan');
    }

    public function test_create_and_edit_pages_render(): void
    {
        $user = $this->admin();
        $review = $this->makeReview(['reviewer_name' => 'Pengulas Edit']);

        $this->actingAs($user)->get('/reviews/create')->assertOk()->assertSee('Tambah Ulasan')->assertSee('Simpan Ulasan');
        $this->actingAs($user)->get("/reviews/{$review->id}/edit")->assertOk()->assertSee('Pengulas Edit')->assertSee('Simpan Perubahan');
    }

    public function test_store_update_destroy(): void
    {
        $user = $this->admin();

        $this->actingAs($user)->post('/reviews', [
            'reviewer_name' => 'Budi', 'rating' => 4, 'review_text' => 'Perawat sigap dan ramah.', 'review_date' => '2026-05-01',
        ])->assertRedirect('/reviews');

        $review = Review::firstWhere('reviewer_name', 'Budi');
        $this->assertSame('manual', $review->source);

        $this->actingAs($user)->put("/reviews/{$review->id}", [
            'reviewer_name' => 'Budi', 'rating' => 2, 'review_text' => 'Perawat sigap dan ramah.',
        ])->assertRedirect('/reviews');
        $this->assertSame(2, $review->fresh()->rating);

        $this->actingAs($user)->delete("/reviews/{$review->id}")->assertRedirect();
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    public function test_store_rejects_duplicate_and_invalid_rating(): void
    {
        $user = $this->admin();
        $payload = ['reviewer_name' => 'Siti', 'rating' => 5, 'review_text' => 'Pelayanan cepat dan baik'];

        $this->actingAs($user)->post('/reviews', $payload)->assertRedirect('/reviews');
        // Beda huruf besar dan spasi tetap dianggap duplikat.
        $this->actingAs($user)->post('/reviews', ['reviewer_name' => ' SITI ', 'review_text' => 'pelayanan  cepat dan baik'] + $payload)
            ->assertSessionHasErrors('review_text');
        $this->actingAs($user)->post('/reviews', ['rating' => 9] + $payload)->assertSessionHasErrors('rating');

        $this->assertSame(1, Review::count());
    }

    public function test_import_scraper_csv_handles_wrapped_and_multiline_records(): void
    {
        $csv = "page,name,link,thumbnail,rating,date,snippet,images,local_guide\r\n"
            .'"1,Ani,https://www.google.com/maps/contrib/1?hl=id,https://x/y.jpg,5.0,3 bulan lalu,""Pelayanan bagus, perawat ramah"",""[\'https://a/b\']"",True"'."\r\n"
            .'2,Dedi,https://www.google.com/maps/contrib/2?hl=id,https://x/z.jpg,1.0,Diedit setahun lalu,Antrean lama sekali,[],'."\r\n"
            .'"1,Eka,https://www.google.com/maps/contrib/3?hl=id,https://x/e.jpg,4.0,sebulan lalu,""1. Dokter ramah'."\r\n\r\n"
            .'2. Ruangan bersih"",,"'."\r\n";

        $file = UploadedFile::fake()->createWithContent('data.csv', $csv);

        $this->actingAs($this->admin())
            ->post('/reviews/import', ['file' => $file, 'collected_at' => '2026-12-13'])
            ->assertRedirect('/reviews')
            ->assertSessionHas('import_result', fn ($r) => $r['inserted'] === 3 && $r['duplicates'] === 0);

        $ani = Review::firstWhere('reviewer_name', 'Ani');
        $this->assertSame('Pelayanan bagus, perawat ramah', $ani->review_text);
        $this->assertTrue($ani->is_local_guide);
        $this->assertSame(1, $ani->image_count);
        $this->assertSame('2026-09-13', $ani->review_date->toDateString());

        $dedi = Review::firstWhere('reviewer_name', 'Dedi');
        $this->assertTrue($dedi->is_edited);
        $this->assertSame('2025-12-13', $dedi->review_date->toDateString());

        $this->assertSame("1. Dokter ramah\n\n2. Ruangan bersih", Review::firstWhere('reviewer_name', 'Eka')->review_text);
    }

    public function test_import_skips_duplicates_on_second_run(): void
    {
        $user = $this->admin();
        $csv = "ulasan,rating,nama\nPelayanan baik,5,Rudi\nPelayanan baik,5,Rudi\nAntre lama,2,Tono\nkosong,9,Zed\n";
        $send = fn () => $this->actingAs($user)->post('/reviews/import', [
            'file' => UploadedFile::fake()->createWithContent('data.csv', $csv), 'collected_at' => '2026-12-13',
        ]);

        $send()->assertSessionHas('import_result', fn ($r) => $r['inserted'] === 2 && $r['duplicates'] === 1 && $r['invalid'] === 1);
        $send()->assertSessionHas('import_result', fn ($r) => $r['inserted'] === 0 && $r['duplicates'] === 3);
    }

    public function test_import_validates_file(): void
    {
        $this->actingAs($this->admin())
            ->post('/reviews/import', ['file' => UploadedFile::fake()->create('a.pdf', 10), 'collected_at' => '2026-12-13'])
            ->assertSessionHasErrors('file', errorBag: 'import');
    }

    public function test_relative_date_parser(): void
    {
        $p = new RelativeDateParser(CarbonImmutable::parse('2026-12-13'));

        $this->assertSame('2026-11-13', $p->parse('sebulan lalu')['date']->toDateString());
        $this->assertSame('2026-09-13', $p->parse('3 bulan lalu')['date']->toDateString());
        $this->assertSame('2025-12-13', $p->parse('setahun lalu')['date']->toDateString());
        $this->assertSame('2026-12-09', $p->parse('4 hari lalu')['date']->toDateString());
        $this->assertSame('2026-11-22', $p->parse('3 minggu lalu')['date']->toDateString());
        $this->assertTrue($p->parse('Diedit 2 tahun lalu')['edited']);
        $this->assertNull($p->parse('')['date']);
        $this->assertNull($p->parse('entah')['date']);
    }

    public function test_scraper_header_detection(): void
    {
        $this->assertTrue(GoogleMapsCsvParser::looksLikeScraperExport("page,name,link,thumbnail,rating,date,snippet\r\n"));
        $this->assertFalse(GoogleMapsCsvParser::looksLikeScraperExport("ulasan,rating\n"));
    }
}
