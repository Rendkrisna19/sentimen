<?php

namespace Tests\Feature;

use App\Models\Label;
use App\Models\PreprocessedReview;
use App\Models\Review;
use App\Services\Labeling\LabelingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LabelingTest extends TestCase
{
    use RefreshDatabase;

    private function review(int $rating, string $text = 'ulasan', bool $preprocessed = false): Review
    {
        static $n = 0;
        $n++;
        $review = Review::create(['reviewer_name' => "P$n", 'rating' => $rating, 'review_text' => "$text $n"]);

        if ($preprocessed) {
            PreprocessedReview::create([
                'review_id' => $review->id, 'case_folding' => $text, 'cleaning' => $text, 'normalization' => $text,
                'tokenizing' => explode(' ', $text), 'stopword_removal' => $text, 'stemming' => $text,
            ]);
        }

        return $review;
    }

    private function auto(array $params)
    {
        return $this->actingAs($this->admin())->postJson('/labeling/auto', $params + ['after_id' => 0, 'scope' => 'pending']);
    }

    public function test_rating_method_maps_stars_to_sentiment(): void
    {
        $reviews = collect([5, 4, 3, 2, 1])->map(fn ($r) => $this->review($r));

        $this->auto(['method' => 'rating'])->assertOk()->assertJson(['processed' => 5, 'remaining' => 0]);

        $this->assertSame(
            ['positive', 'positive', 'neutral', 'negative', 'negative'],
            $reviews->map(fn ($r) => $r->fresh()->label->sentiment)->all(),
        );
        $this->assertSame(5, Label::where('source', 'rating')->count());
    }

    public function test_pending_scope_keeps_existing_labels_and_all_scope_keeps_manual(): void
    {
        $kept = $this->review(5);
        $manual = $this->review(5);
        $auto = $this->review(5);
        Label::create(['review_id' => $kept->id, 'sentiment' => 'negative', 'source' => 'lexicon', 'score' => -3]);
        Label::create(['review_id' => $manual->id, 'sentiment' => 'negative', 'source' => 'manual']);
        Label::create(['review_id' => $auto->id, 'sentiment' => 'negative', 'source' => 'lexicon', 'score' => -3]);

        $this->auto(['method' => 'rating', 'scope' => 'pending'])->assertJson(['processed' => 0]);
        $this->assertSame('negative', $kept->fresh()->label->sentiment);

        $this->auto(['method' => 'rating', 'scope' => 'all'])->assertJson(['processed' => 2]);
        $this->assertSame('positive', $kept->fresh()->label->sentiment);
        $this->assertSame('rating', $kept->fresh()->label->source);
        $this->assertNull($kept->fresh()->label->score);
        $this->assertSame('negative', $manual->fresh()->label->sentiment, 'label manual tidak boleh ditimpa');
        $this->assertSame('manual', $manual->fresh()->label->source);
    }

    public function test_lexicon_method_sends_tokens_and_stores_score(): void
    {
        $with = $this->review(5, 'ramah bagus', preprocessed: true);
        $without = $this->review(5, 'tanpa preprocessing');

        Http::fake(['*/label/lexicon' => fn (Request $request) => Http::response(['results' => collect($request['items'])->map(fn ($i) => [
            'id' => $i['id'], 'score' => 7, 'sentiment' => 'positive',
        ])->all()])]);

        $this->auto(['method' => 'lexicon'])->assertOk()->assertJson(['processed' => 1, 'remaining' => 0]);

        Http::assertSent(fn (Request $r) => $r['items'][0]['tokens'] === ['ramah', 'bagus']);
        $this->assertSame(['positive', 'lexicon', 7], [$with->label->sentiment, $with->label->source, $with->label->score]);
        $this->assertNull($without->fresh()->label, 'ulasan tanpa preprocessing dilewati');
    }

    public function test_lexicon_reports_when_ml_service_is_down(): void
    {
        $this->review(5, 'ramah', preprocessed: true);
        Http::fake(fn () => throw new ConnectionException('refused'));

        $this->auto(['method' => 'lexicon'])->assertStatus(503)->assertJsonPath('message', fn ($m) => str_contains($m, 'run.bat'));
        $this->assertSame(0, Label::count());
    }

    public function test_manual_label_update_and_delete(): void
    {
        $admin = $this->admin();
        $review = $this->review(5);
        Label::create(['review_id' => $review->id, 'sentiment' => 'positive', 'source' => 'rating']);

        $this->actingAs($admin)->patchJson("/labeling/{$review->id}", ['sentiment' => 'negative'])
            ->assertOk()->assertJson(['sentiment' => 'negative', 'source' => 'manual']);
        $this->assertSame($admin->id, $review->fresh()->label->labeled_by);

        $this->actingAs($admin)->patchJson("/labeling/{$review->id}", ['sentiment' => 'ceria'])->assertStatus(422);

        $this->actingAs($admin)->deleteJson("/labeling/{$review->id}")->assertOk();
        $this->assertNull($review->fresh()->label);

        // Memberi label manual pada ulasan yang belum berlabel.
        $this->actingAs($admin)->patchJson("/labeling/{$review->id}", ['sentiment' => 'neutral'])->assertOk();
        $this->assertSame('manual', $review->fresh()->label->source);
    }

    public function test_clear_auto_labels_keeps_manual(): void
    {
        $manual = $this->review(5);
        $auto = $this->review(5);
        Label::create(['review_id' => $manual->id, 'sentiment' => 'positive', 'source' => 'manual']);
        Label::create(['review_id' => $auto->id, 'sentiment' => 'positive', 'source' => 'rating']);

        $this->actingAs($this->admin())->delete('/labeling?scope=auto')->assertRedirect('/labeling');

        $this->assertSame(1, Label::count());
        $this->assertSame('manual', Label::first()->source);
    }

    public function test_index_filters_and_mismatch_detection(): void
    {
        $admin = $this->admin();
        $ok = $this->review(5, 'sesuai');
        $bad = $this->review(5, 'bintang lima tapi negatif');
        $none = $this->review(2, 'belum dilabel');
        Label::create(['review_id' => $ok->id, 'sentiment' => 'positive', 'source' => 'rating']);
        Label::create(['review_id' => $bad->id, 'sentiment' => 'negative', 'source' => 'lexicon', 'score' => -4]);

        $this->actingAs($admin)->get('/labeling?mismatch=1')->assertSee('bintang lima tapi negatif')->assertDontSee('sesuai 1')->assertDontSee('belum dilabel');
        $this->actingAs($admin)->get('/labeling?sentiment=unlabeled')->assertSee('belum dilabel')->assertDontSee('bintang lima tapi negatif');
        $this->actingAs($admin)->get('/labeling?source=lexicon')->assertSee('bintang lima tapi negatif')->assertDontSee('belum dilabel');
        $this->actingAs($admin)->get('/labeling', ['X-Partial' => 'results'])->assertOk()->assertDontSee('<html', false);
    }

    public function test_stats_report_distribution_and_agreement(): void
    {
        foreach ([[5, 'positive'], [5, 'positive'], [5, 'negative'], [1, 'negative']] as [$rating, $sentiment]) {
            Label::create(['review_id' => $this->review($rating)->id, 'sentiment' => $sentiment, 'source' => 'rating']);
        }
        $this->review(3);

        $stats = app(LabelingService::class)->stats();

        $this->assertSame(5, $stats['total']);
        $this->assertSame(4, $stats['labeled']);
        $this->assertSame(1, $stats['unlabeled']);
        $this->assertSame(['positive' => 2, 'neutral' => 0, 'negative' => 2], $stats['sentiment']);
        $this->assertSame(75.0, $stats['agreement']);
    }
}
