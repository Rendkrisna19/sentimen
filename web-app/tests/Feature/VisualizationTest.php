<?php

namespace Tests\Feature;

use App\Models\Label;
use App\Models\PreprocessedReview;
use App\Models\Review;
use App\Services\Visualization\VisualizationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisualizationTest extends TestCase
{
    use RefreshDatabase;

    private function labeled(string $sentiment, int $rating, string $tokens): void
    {
        static $n = 0;
        $n++;
        $review = Review::create(['reviewer_name' => "P$n", 'rating' => $rating, 'review_text' => "ulasan $n"]);
        PreprocessedReview::create([
            'review_id' => $review->id, 'case_folding' => 'x', 'cleaning' => 'x', 'normalization' => 'x',
            'tokenizing' => ['x'], 'stopword_removal' => $tokens, 'stemming' => 'x',
        ]);
        Label::create(['review_id' => $review->id, 'sentiment' => $sentiment, 'source' => 'manual']);
    }

    public function test_empty_state_differs_by_role(): void
    {
        $this->actingAs($this->admin())->get('/visualization')->assertOk()->assertSee('Belum ada data berlabel')->assertSee('Buka Pelabelan');
        $this->actingAs($this->manager())->get('/visualization')->assertOk()->assertSee('Belum ada data berlabel')->assertDontSee('Buka Pelabelan');
    }

    public function test_distribution_and_rating_matrix(): void
    {
        $this->labeled('positive', 5, 'ramah bagus');
        $this->labeled('positive', 4, 'ramah');
        $this->labeled('negative', 1, 'antrian lama');
        $this->labeled('neutral', 3, 'biasa saja');

        $viz = app(VisualizationService::class);

        $this->assertSame(['positive' => 2, 'neutral' => 1, 'negative' => 1], $viz->distribution());
        $matrix = $viz->byRating();
        $this->assertSame(['positive' => 1, 'neutral' => 0, 'negative' => 0], $matrix[5]);
        $this->assertSame(['positive' => 0, 'neutral' => 0, 'negative' => 1], $matrix[1]);
        $this->assertSame(['positive' => 0, 'neutral' => 0, 'negative' => 0], $matrix[2]);
    }

    public function test_terms_count_words_and_bigrams_per_sentiment(): void
    {
        $this->labeled('positive', 5, 'dokter ramah bagus');
        $this->labeled('positive', 5, 'dokter ramah');
        $this->labeled('positive', 5, 'dokter cepat ya');   // "ya" terlalu pendek, dibuang
        $this->labeled('negative', 1, 'antrian lama lama');

        $terms = app(VisualizationService::class)->terms();

        $this->assertSame(['dokter', 3], $terms['words']['positive'][0]);
        $this->assertContains(['ramah', 2], $terms['words']['positive']);
        $this->assertNotContains('ya', array_column($terms['words']['positive'], 0));
        $this->assertSame([['dokter ramah', 2]], $terms['bigrams']['positive'], 'bigram dihitung bila muncul minimal 2 kali');
        $this->assertSame(['lama', 2], $terms['words']['negative'][0]);
        $this->assertSame([], $terms['words']['neutral']);
    }

    public function test_terms_cache_refreshes_when_labels_change(): void
    {
        $this->labeled('positive', 5, 'ramah ramah');
        $viz = app(VisualizationService::class);
        $this->assertSame(['ramah', 2], $viz->terms()['words']['positive'][0]);

        $this->labeled('positive', 5, 'ramah');

        $this->assertSame(['ramah', 3], $viz->terms()['words']['positive'][0]);
    }

    public function test_page_renders_charts_payload_for_management(): void
    {
        $this->labeled('positive', 5, 'dokter ramah');
        $this->labeled('negative', 1, 'antrian lama');

        $this->actingAs($this->manager())->get('/visualization')
            ->assertOk()
            ->assertSee('Distribusi Sentimen')
            ->assertSee('Word Cloud Ulasan Negatif')
            ->assertSee('Kata dan Bigram Paling Sering')
            ->assertSee('id="viz-data"', false);
    }
}
