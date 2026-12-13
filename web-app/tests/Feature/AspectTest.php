<?php

namespace Tests\Feature;

use App\Models\Aspect;
use App\Models\Label;
use App\Models\PreprocessedReview;
use App\Models\Review;
use App\Services\Aspect\AspectMatcher;
use App\Services\Aspect\AspectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AspectTest extends TestCase
{
    use RefreshDatabase;

    private function review(string $text, int $rating = 3, ?string $sentiment = null, bool $preprocessed = true): Review
    {
        static $n = 0;
        $n++;
        $review = Review::create(['reviewer_name' => "P$n", 'rating' => $rating, 'review_text' => "$text #$n"]);

        if ($preprocessed) {
            PreprocessedReview::create([
                'review_id' => $review->id, 'case_folding' => $text, 'cleaning' => $text, 'normalization' => $text,
                'tokenizing' => explode(' ', $text), 'stopword_removal' => $text, 'stemming' => $text,
            ]);
        }
        if ($sentiment) {
            Label::create(['review_id' => $review->id, 'sentiment' => $sentiment, 'source' => 'manual']);
        }

        return $review;
    }

    private function aspect(string $name, array $keywords, array $extra = []): Aspect
    {
        return Aspect::create(['name' => $name, 'keywords' => $keywords] + $extra);
    }

    public function test_keyword_parsing_cleans_and_deduplicates(): void
    {
        $this->assertSame(
            ['dokter', 'waktu tunggu', 'ac'],
            AspectMatcher::parseKeywords("Dokter, waktu  tunggu!\nDOKTER; a ; ac"),
        );
    }

    public function test_matcher_uses_word_prefix_and_exact_short_words(): void
    {
        $match = fn (array $kw, string $text) => preg_match(AspectMatcher::regex($kw), $text) === 1;

        $this->assertTrue($match(['dokter'], 'dokternya ramah'));
        $this->assertTrue($match(['antri'], 'antrian panjang'));
        $this->assertTrue($match(['waktu tunggu'], 'waktu tunggu lama'));
        $this->assertFalse($match(['dokter'], 'ndokter'), 'kata kunci harus dimulai di awal kata');
        $this->assertTrue($match(['ac'], 'ac kamar dingin'));
        $this->assertFalse($match(['ac'], 'acara tahunan'), 'kata 1-2 huruf harus sama persis');
        $this->assertNull(AspectMatcher::regex([]));
    }

    public function test_highlight_marks_keywords_and_escapes_html(): void
    {
        $html = (string) AspectMatcher::highlight('<b>Dokternya</b> baik & ramah', ['dokter']);

        $this->assertStringContainsString('&lt;b&gt;<mark class="kw-mark">Dokternya</mark>&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertSame('a &lt; b', (string) AspectMatcher::highlight('a < b', []));
    }

    public function test_analyze_links_matching_reviews_only_and_is_repeatable(): void
    {
        $doctor = $this->aspect('Dokter', ['dokter']);
        $parking = $this->aspect('Parkir', ['parkir']);
        $off = $this->aspect('Nonaktif', ['bersih'], ['is_active' => false]);

        $both = $this->review('dokter ramah tapi parkir sempit');
        $only = $this->review('dokter sigap');
        $none = $this->review('pelayanan baik');
        $raw = $this->review('dokter tanpa preprocessing', preprocessed: false);
        $this->review('ruangan bersih');

        $result = app(AspectService::class)->analyze();

        $this->assertSame(['reviews' => 4, 'matched' => 2, 'links' => 3], collect($result)->only(['reviews', 'matched', 'links'])->all());
        $this->assertEqualsCanonicalizing([$both->id, $only->id], $doctor->reviews()->pluck('reviews.id')->all());
        $this->assertSame([$both->id], $parking->reviews()->pluck('reviews.id')->all());
        $this->assertSame(0, $off->reviews()->count(), 'aspek nonaktif dilewati');
        $this->assertCount(0, $none->aspects, 'ulasan tanpa kata kunci tidak masuk aspek mana pun');
        $this->assertSame(['Dokter', 'Parkir'], $both->aspects->pluck('name')->sort()->values()->all());
        $this->assertNotNull($doctor->fresh()->analyzed_at);
        $this->assertNull($off->fresh()->analyzed_at);

        // Dijalankan ulang menghasilkan jumlah yang sama (tidak menggandakan).
        app(AspectService::class)->analyze();
        $this->assertSame(3, \DB::table('review_aspect')->count());
    }

    public function test_summary_counts_sentiment_and_ranks_by_negative_share(): void
    {
        $queue = $this->aspect('Antrean', ['antri']);
        $nurse = $this->aspect('Perawat', ['perawat']);
        $this->aspect('Kosong', ['zzz']);

        $this->review('antrian lama', 1, 'negative');
        $this->review('antrian cepat', 4, 'positive');
        $this->review('antrian sepi', 3, 'negative');
        $this->review('perawat ramah', 5, 'positive');
        $this->review('perawat baik', 5, 'positive');
        $this->review('perawat belum dilabel', 5);

        $service = app(AspectService::class);
        $service->analyze();
        $summary = $service->summary();

        $first = $summary->first();
        $this->assertSame('Antrean', $first->aspect->name);
        $this->assertSame([3, 1, 0, 2, 0], [$first->mentions, $first->positive, $first->neutral, $first->negative, $first->unlabeled]);
        $this->assertSame(66.7, $first->pct_negative);
        $this->assertSame(2.67, $first->avg_rating);

        $nurseRow = $summary->firstWhere('aspect.id', $nurse->id);
        $this->assertSame([3, 2, 1, 0.0], [$nurseRow->mentions, $nurseRow->positive, $nurseRow->unlabeled, $nurseRow->pct_negative]);
        $this->assertNull($summary->firstWhere('aspect.name', 'Kosong')->pct_negative);
        $this->assertSame($queue->id, $service->mostProblematic($summary)?->aspect->id ?? null, 'minimal 10 ulasan tidak terpenuhi, jatuh ke jumlah negatif terbanyak');
        $this->assertSame(['analyzed' => 6, 'matched' => 6, 'unmatched' => 0, 'stale' => 0], $service->stats());
    }

    public function test_management_can_view_but_not_change_aspects(): void
    {
        $aspect = $this->aspect('Dokter', ['dokter']);
        $manager = $this->manager();

        $this->actingAs($manager)->get('/aspects')->assertOk()->assertDontSee('Tambah Aspek');
        $this->actingAs($manager)->get("/aspects/{$aspect->id}")->assertOk();
        $this->actingAs($manager)->get('/visualization')->assertOk();

        $this->actingAs($manager)->get('/aspects/create')->assertForbidden();
        $this->actingAs($manager)->post('/aspects', ['name' => 'X'])->assertForbidden();
        $this->actingAs($manager)->post('/aspects/run')->assertForbidden();
        $this->actingAs($manager)->get("/aspects/{$aspect->id}/edit")->assertForbidden();
        $this->actingAs($manager)->put("/aspects/{$aspect->id}", [])->assertForbidden();
        $this->actingAs($manager)->delete("/aspects/{$aspect->id}")->assertForbidden();
    }

    public function test_admin_crud_and_validation(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/aspects/create')->assertOk()->assertSee('Tambah Aspek');

        $this->actingAs($admin)->post('/aspects', [
            'name' => 'Farmasi', 'keywords' => "obat\nApotek, resep", 'threshold' => 55, 'is_active' => 1,
        ])->assertRedirect('/aspects');

        $aspect = Aspect::firstWhere('name', 'Farmasi');
        $this->assertSame(['obat', 'apotek', 'resep'], $aspect->keywords);
        $this->assertSame(55, $aspect->threshold);
        $this->assertNull($aspect->analyzed_at);

        $this->actingAs($admin)->post('/aspects', ['name' => 'Farmasi', 'keywords' => 'x y', 'threshold' => 60])->assertSessionHasErrors('name');
        $this->actingAs($admin)->post('/aspects', ['name' => 'Kosong', 'keywords' => ' , a ', 'threshold' => 60])->assertSessionHasErrors('keywords');
        $this->actingAs($admin)->post('/aspects', ['name' => 'Batas', 'keywords' => 'abc', 'threshold' => 150])->assertSessionHasErrors('threshold');

        $this->actingAs($admin)->get('/aspects');   // menghabiskan input lama yang tersisa dari request gagal di atas
        $this->actingAs($admin)->get("/aspects/{$aspect->id}/edit")->assertOk()->assertSee('apotek');

        $aspect->update(['analyzed_at' => now()]);
        $this->actingAs($admin)->put("/aspects/{$aspect->id}", ['name' => 'Farmasi', 'keywords' => 'obat, apotek, resep', 'threshold' => 40, 'is_active' => 1])->assertRedirect('/aspects');
        $this->assertNotNull($aspect->fresh()->analyzed_at, 'kata kunci tidak berubah, hasil tetap berlaku');
        $this->assertSame(40, $aspect->fresh()->threshold);

        $this->actingAs($admin)->put("/aspects/{$aspect->id}", ['name' => 'Farmasi', 'keywords' => 'obat, apotek', 'threshold' => 40, 'is_active' => 1]);
        $this->assertNull($aspect->fresh()->analyzed_at, 'kata kunci berubah, perlu dianalisis ulang');

        $review = $this->review('obat habis');
        $this->actingAs($admin)->get('/aspects')->assertSee('belum dianalisis');

        $aspect->reviews()->attach($review->id);
        $this->actingAs($admin)->delete("/aspects/{$aspect->id}")->assertRedirect('/aspects');
        $this->assertSame(0, \DB::table('review_aspect')->count());
        $this->assertNotNull(Review::find($review->id), 'data ulasan tidak ikut terhapus');
    }

    public function test_run_endpoint_and_empty_state(): void
    {
        $admin = $this->admin();
        $this->aspect('Dokter', ['dokter']);

        $this->actingAs($admin)->post('/aspects/run')->assertSessionHas('toast.type', 'info');
        $this->actingAs($admin)->get('/aspects')->assertSee('Belum ada data yang bisa dianalisis');

        $this->review('dokter ramah', 5, 'positive');
        $this->actingAs($admin)->post('/aspects/run')->assertRedirect('/aspects')->assertSessionHas('toast.type', 'success');
        $this->actingAs($admin)->get('/aspects')->assertSee('Ringkasan per Aspek')->assertSee('Dokter');
    }

    public function test_show_lists_matching_reviews_lowest_rating_first_with_filters(): void
    {
        $aspect = $this->aspect('Dokter', ['dokter']);
        $this->review('dokter ramah sekali', 5, 'positive');
        $this->review('dokter judes sekali', 1, 'negative');
        $this->review('parkir saja');
        app(AspectService::class)->analyze();
        $admin = $this->admin();

        $page = $this->actingAs($admin)->get("/aspects/{$aspect->id}")->assertOk()->assertSee('<mark class="kw-mark">dokter</mark>', false)->assertDontSee('parkir saja');
        $this->assertLessThan(strpos($page->getContent(), 'ramah sekali'), strpos($page->getContent(), 'judes sekali'));

        $this->actingAs($admin)->get("/aspects/{$aspect->id}?sentiment=negative")->assertSee('judes')->assertDontSee('ramah sekali');
        $this->actingAs($admin)->get("/aspects/{$aspect->id}?q=ramah")->assertSee('ramah sekali')->assertDontSee('judes');
        $this->actingAs($admin)->get("/aspects/{$aspect->id}", ['X-Partial' => 'results'])->assertOk()->assertDontSee('<html', false);
    }

    public function test_default_seeder_creates_eight_aspects_without_overwriting_edits(): void
    {
        $this->seed(\Database\Seeders\AspectSeeder::class);
        $this->assertSame(8, Aspect::count());

        Aspect::firstWhere('name', 'Parkir')->update(['keywords' => ['lahan']]);
        $this->seed(\Database\Seeders\AspectSeeder::class);

        $this->assertSame(8, Aspect::count());
        $this->assertSame(['lahan'], Aspect::firstWhere('name', 'Parkir')->keywords);
    }
}
