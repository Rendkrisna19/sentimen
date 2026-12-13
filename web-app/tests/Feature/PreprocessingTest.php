<?php

namespace Tests\Feature;

use App\Models\PreprocessedReview;
use App\Models\Review;
use Database\Seeders\DictionarySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PreprocessingTest extends TestCase
{
    use RefreshDatabase;

    private function makeReviews(int $n): void
    {
        foreach (range(1, $n) as $i) {
            Review::create(['reviewer_name' => "P$i", 'rating' => 5, 'review_text' => "Pelayanan bagus nomor $i"]);
        }
    }

    /** Layanan ML palsu: mengembalikan hasil sederhana untuk setiap item. */
    private function fakeMl(): void
    {
        Http::fake(['*/preprocess' => fn (Request $request) => Http::response([
            'results' => collect($request['items'])->map(fn ($item) => [
                'id' => $item['id'],
                'case_folding' => strtolower($item['text']),
                'cleaning' => strtolower($item['text']),
                'normalization' => strtolower($item['text']),
                'tokenizing' => ['pelayanan', 'bagus'],
                'stopword_removal' => ['pelayanan', 'bagus'],
                'stemming' => ['layan', 'bagus'],
            ])->all(),
            'seconds' => 0.01,
        ])]);
    }

    public function test_run_processes_in_batches_and_skips_done_reviews(): void
    {
        $this->fakeMl();
        $this->makeReviews(5);
        $admin = $this->admin();

        $first = $this->actingAs($admin)->postJson('/preprocessing/run', ['after_id' => 0, 'reprocess' => false])->assertOk();
        $first->assertJson(['processed' => 5, 'remaining' => 0]);
        $this->assertSame(5, PreprocessedReview::count());
        $this->assertSame(['pelayanan', 'bagus'], PreprocessedReview::first()->tokenizing);

        // Tidak ada yang tersisa, jadi tidak ada panggilan baru ke layanan ML.
        $this->actingAs($admin)->postJson('/preprocessing/run', ['after_id' => 0, 'reprocess' => false])->assertJson(['processed' => 0]);
        Http::assertSentCount(1);

        // Proses ulang memperbarui baris yang ada, bukan menggandakannya.
        $this->actingAs($admin)->postJson('/preprocessing/run', ['after_id' => 0, 'reprocess' => true])->assertJson(['processed' => 5]);
        $this->assertSame(5, PreprocessedReview::count());
    }

    public function test_run_sends_dictionaries_and_keeps_negation_words(): void
    {
        $this->seed(DictionarySeeder::class);
        $this->fakeMl();
        $this->makeReviews(1);

        $this->actingAs($this->admin())->postJson('/preprocessing/run', ['after_id' => 0, 'reprocess' => false])->assertOk();

        Http::assertSent(function (Request $request) {
            $body = json_decode($request->body(), true);
            $stopwords = $body['stopwords'];

            return $body['normalization']['gak'] === 'tidak'
                && in_array('yang', $stopwords, true)
                && ! array_intersect(['tidak', 'belum', 'tanpa', 'kurang', 'bukan'], $stopwords);
        });
    }

    public function test_run_reports_when_ml_service_is_down(): void
    {
        Http::fake(fn () => throw new ConnectionException('refused'));
        $this->makeReviews(2);

        $this->actingAs($this->admin())->postJson('/preprocessing/run', ['after_id' => 0, 'reprocess' => false])
            ->assertStatus(503)
            ->assertJsonPath('message', fn ($m) => str_contains($m, 'run.bat'));
        $this->assertSame(0, PreprocessedReview::count());
    }

    public function test_status_endpoint(): void
    {
        $admin = $this->admin();

        Http::fake(['*/health' => Http::response(['status' => 'ok', 'version' => '0.2.0'])]);
        $this->actingAs($admin)->getJson('/preprocessing/status')->assertJson(['online' => true, 'version' => '0.2.0']);

        Http::fake(fn () => throw new ConnectionException('refused'));
        $this->actingAs($admin)->getJson('/preprocessing/status')->assertJson(['online' => false]);
    }

    public function test_preview_validates_and_returns_stages(): void
    {
        $this->fakeMl();
        $admin = $this->admin();

        $this->actingAs($admin)->postJson('/preprocessing/preview', ['text' => ''])->assertStatus(422)->assertJsonValidationErrors('text');
        $this->actingAs($admin)->postJson('/preprocessing/preview', ['text' => 'Pelayanan Bagus'])
            ->assertOk()->assertJsonPath('stemming', ['layan', 'bagus']);
        $this->assertSame(0, PreprocessedReview::count());
    }

    public function test_index_shows_results_and_supports_search_and_partial(): void
    {
        $this->fakeMl();
        $this->makeReviews(3);
        $admin = $this->admin();
        $this->actingAs($admin)->postJson('/preprocessing/run', ['after_id' => 0, 'reprocess' => false]);

        $this->actingAs($admin)->get('/preprocessing')->assertOk()->assertSee('Case Folding')->assertSee('Pelayanan bagus nomor 2')->assertSee('pelayanan  |  bagus', false)->assertSee('layan bagus');
        $this->actingAs($admin)->get('/preprocessing?q=nomor 3')->assertSee('nomor 3')->assertDontSee('nomor 2');
        $this->actingAs($admin)->get('/preprocessing', ['X-Partial' => 'results'])->assertOk()->assertDontSee('<html', false)->assertSee('Stemming');
    }

    public function test_deleting_reviews_removes_their_results_and_clear_works(): void
    {
        $this->fakeMl();
        $this->makeReviews(2);
        $admin = $this->admin();
        $this->actingAs($admin)->postJson('/preprocessing/run', ['after_id' => 0, 'reprocess' => false]);

        Review::first()->delete();
        $this->assertSame(1, PreprocessedReview::count());

        $this->actingAs($admin)->delete('/preprocessing')->assertRedirect('/preprocessing');
        $this->assertSame(0, PreprocessedReview::count());
        $this->assertSame(1, Review::count());
    }
}
