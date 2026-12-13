<?php

namespace Tests\Feature;

use App\Models\Label;
use App\Models\ModelTraining;
use App\Models\PreprocessedReview;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TrainingTest extends TestCase
{
    use RefreshDatabase;

    /** Buat ulasan siap latih: berlabel dan sudah dipreprocessing. */
    private function seedTrainable(array $perClass = ['positive' => 6, 'neutral' => 6, 'negative' => 6]): void
    {
        static $n = 0;
        foreach ($perClass as $sentiment => $count) {
            for ($i = 0; $i < $count; $i++) {
                $n++;
                $review = Review::create(['reviewer_name' => "P$n", 'rating' => 3, 'review_text' => "ulasan $n"]);
                PreprocessedReview::create([
                    'review_id' => $review->id, 'case_folding' => 'x', 'cleaning' => 'x', 'normalization' => 'x',
                    'tokenizing' => ['x'], 'stopword_removal' => 'x', 'stemming' => "kata $sentiment $n",
                ]);
                Label::create(['review_id' => $review->id, 'sentiment' => $sentiment, 'source' => 'manual']);
            }
        }
    }

    private function fakeTrain(float $f1 = 0.9): void
    {
        Http::fake([
            '*/train' => Http::response([
                'metrics' => ['accuracy' => 0.91, 'precision' => 0.9, 'recall' => 0.91, 'f1' => $f1, 'macro_f1' => $f1 - 0.1],
                'confusion_matrix' => [[5, 1, 0], [0, 4, 2], [0, 1, 20]],
                'classes' => ['negative', 'neutral', 'positive'],
                'report' => [
                    'negative' => ['precision' => 1.0, 'recall' => 0.83, 'f1-score' => 0.91, 'support' => 6],
                    'neutral' => ['precision' => 0.67, 'recall' => 0.67, 'f1-score' => 0.67, 'support' => 6],
                    'positive' => ['precision' => 0.91, 'recall' => 0.95, 'f1-score' => 0.93, 'support' => 21],
                ],
                'n_train' => 72, 'n_test' => 18, 'class_counts' => ['negative' => 6, 'neutral' => 6, 'positive' => 6],
                'n_features' => 120, 'top_features' => ['negative' => ['buruk'], 'positive' => ['bagus']], 'seconds' => 0.4,
            ]),
            '*/models/*' => Http::response(['deleted' => true]),
        ]);
    }

    private function train(array $params = [])
    {
        return $this->post('/training', $params + ['algorithm' => 'naive_bayes', 'ratio' => 80, 'ngram' => 1]);
    }

    public function test_readiness_blocks_training_without_enough_labeled_data(): void
    {
        $this->fakeTrain();
        $this->seedTrainable(['positive' => 8, 'negative' => 3]);

        $this->actingAs($this->admin())->train()->assertSessionHasErrors('train');

        Http::assertNothingSent();
        $this->assertSame(0, ModelTraining::count());
    }

    public function test_training_both_algorithms_stores_history_and_activates_first(): void
    {
        $this->fakeTrain();
        $this->seedTrainable();

        $this->actingAs($this->admin())->train(['algorithm' => 'both', 'ratio' => 70, 'ngram' => 2, 'balanced' => 1])
            ->assertRedirect();

        $models = ModelTraining::orderBy('id')->get();
        $this->assertSame(['naive_bayes', 'svm'], $models->pluck('algorithm')->all());
        $this->assertSame([true, false], $models->pluck('is_active')->all());
        $this->assertSame(70, $models[0]->train_ratio);
        $this->assertTrue($models[0]->balanced);
        $this->assertSame([[5, 1, 0], [0, 4, 2], [0, 1, 20]], $models[0]->confusion_matrix);
        $this->assertSame('NB 70:30 · uni+bigram · seimbang', $models[0]->scenario());

        // Dua panggilan ke ML, dengan data dan pengaturan yang sama.
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/train')
            && $r['test_size'] === 0.3 && $r['ngram_max'] === 2 && $r['balanced'] === true
            && count($r['items']) === 18 && str_starts_with($r['items'][0]['text'], 'kata '));
    }

    public function test_validation_rejects_unknown_ratio(): void
    {
        $this->fakeTrain();
        $this->seedTrainable();

        $this->actingAs($this->admin())->train(['ratio' => 75])->assertSessionHasErrors('ratio');
        Http::assertNothingSent();
    }

    public function test_ml_error_message_is_shown_to_user(): void
    {
        $this->seedTrainable();
        Http::fake(['*/train' => Http::response(['detail' => 'Kelas dengan data paling sedikit hanya 2 ulasan.'], 422)]);

        $this->actingAs($this->admin())->train()
            ->assertSessionHasErrors(['train' => 'Kelas dengan data paling sedikit hanya 2 ulasan.']);
        $this->assertSame(0, ModelTraining::count());
    }

    public function test_pages_render_and_activate_switches_active_model(): void
    {
        $this->fakeTrain();
        $this->seedTrainable();
        $admin = $this->admin();
        $this->actingAs($admin)->train(['algorithm' => 'both']);
        [$first, $second] = ModelTraining::orderBy('id')->get();

        $this->actingAs($admin)->get('/training')->assertOk()->assertSee('Riwayat Pelatihan')->assertSee('Perbandingan Skenario')->assertSee('NB 80:20');
        $this->actingAs($admin)->get("/training/{$first->id}")->assertOk()->assertSee('Confusion Matrix')->assertSee('Performa per Kelas')->assertSee('buruk');

        $this->actingAs($admin)->post("/training/{$second->id}/activate")->assertRedirect();
        $this->assertSame([false, true], [$first->fresh()->is_active, $second->fresh()->is_active]);
    }

    public function test_deleting_active_model_promotes_best_remaining_and_removes_file(): void
    {
        $admin = $this->admin();
        $this->seedTrainable();
        $this->fakeTrain(0.7);
        $this->actingAs($admin)->train();
        $this->fakeTrain(0.95);
        $this->actingAs($admin)->train(['algorithm' => 'svm']);
        $this->fakeTrain(0.8);
        $this->actingAs($admin)->train(['algorithm' => 'svm']);

        [$active, $best, $other] = ModelTraining::orderBy('id')->get();
        $this->assertTrue($active->is_active);

        $this->actingAs($admin)->delete("/training/{$active->id}")->assertRedirect('/training');

        Http::assertSent(fn (Request $r) => $r->method() === 'DELETE' && str_ends_with($r->url(), "/models/{$active->model_key}"));
        $this->assertNull(ModelTraining::find($active->id));
        $this->assertTrue($best->fresh()->is_active, 'model dengan F1 makro tertinggi menjadi aktif');
        $this->assertFalse($other->fresh()->is_active);
    }

    public function test_management_cannot_access_labeling_or_training(): void
    {
        $manager = $this->manager();

        foreach (['/labeling', '/training'] as $url) {
            $this->actingAs($manager)->get($url)->assertForbidden();
        }
        $this->actingAs($manager)->postJson('/labeling/auto', ['method' => 'rating', 'scope' => 'pending', 'after_id' => 0])->assertForbidden();
        $this->actingAs($manager)->post('/training', ['algorithm' => 'svm', 'ratio' => 80, 'ngram' => 1])->assertForbidden();
    }
}
