<?php

namespace Tests\Feature;

use App\Models\ModelTraining;
use App\Models\Prediction;
use App\Models\PredictionBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PredictionTest extends TestCase
{
    use RefreshDatabase;

    private function activeModel(): ModelTraining
    {
        return ModelTraining::create([
            'model_key' => (string) \Str::uuid(), 'algorithm' => 'svm', 'train_ratio' => 80, 'ngram_max' => 1, 'balanced' => false,
            'n_train' => 80, 'n_test' => 20, 'n_features' => 50, 'accuracy' => 0.9, 'precision' => 0.9, 'recall' => 0.9, 'f1' => 0.9, 'macro_f1' => 0.7,
            'confusion_matrix' => [[1, 0, 0], [0, 1, 0], [0, 0, 1]], 'report' => [], 'class_counts' => [], 'model_path' => 'x', 'is_active' => true,
        ]);
    }

    /** ML palsu: "buruk" negatif, "xxx" tidak terbaca, selain itu positif. */
    private function fakeMl(): void
    {
        Http::fake(['*/predict' => fn (Request $request) => Http::response(['results' => collect($request['items'])->map(function ($item) {
            $text = strtolower($item['text']);
            if (str_contains($text, 'xxx')) {
                return ['id' => $item['id'], 'sentiment' => null, 'confidence' => null, 'probabilities' => null, 'tokens' => []];
            }
            $neg = str_contains($text, 'buruk');

            return [
                'id' => $item['id'], 'sentiment' => $neg ? 'negative' : 'positive', 'confidence' => 0.8,
                'probabilities' => ['negative' => $neg ? 0.8 : 0.1, 'neutral' => 0.1, 'positive' => $neg ? 0.1 : 0.8], 'tokens' => ['kata'],
            ];
        })->all()])]);
    }

    private function csv(string $content, string $name = 'ulasan.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    public function test_single_prediction_stores_history_and_sends_model_and_dictionaries(): void
    {
        $this->fakeMl();
        $model = $this->activeModel();
        $user = $this->manager();

        $response = $this->actingAs($user)->postJson('/prediction/single', ['text' => 'Pelayanan buruk sekali'])->assertOk()
            ->assertJsonPath('sentiment', 'negative')->assertJsonPath('confidence', 0.8)->assertJsonPath('tokens', ['kata']);

        $prediction = Prediction::first();
        $this->assertSame([$user->id, null, $model->id, 'negative'], [$prediction->user_id, $prediction->batch_id, $prediction->model_training_id, $prediction->sentiment]);
        $this->assertSame(0.8, $prediction->probabilities['negative']);
        $this->assertSame($prediction->id, $response->json('id'));

        Http::assertSent(function (Request $r) use ($model) {
            $body = json_decode($r->body(), true);

            return $body['model_key'] === $model->model_key && $body['items'][0]['text'] === 'Pelayanan buruk sekali'
                && array_key_exists('normalization', $body) && array_key_exists('stopwords', $body);
        });
    }

    public function test_single_prediction_validation_and_failures(): void
    {
        $user = $this->admin();

        // Tanpa model aktif
        $this->actingAs($user)->postJson('/prediction/single', ['text' => 'bagus'])->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'model aktif'));

        $this->activeModel();
        $this->actingAs($user)->postJson('/prediction/single', ['text' => ''])->assertStatus(422)->assertJsonValidationErrors('text');
        $this->actingAs($user)->postJson('/prediction/single', ['text' => str_repeat('a', 2001)])->assertStatus(422);

        Http::fake(fn () => throw new ConnectionException('refused'));
        $this->actingAs($user)->postJson('/prediction/single', ['text' => 'bagus'])->assertStatus(503)->assertJsonPath('message', fn ($m) => str_contains($m, 'run.bat'));
        $this->assertSame(0, Prediction::count());
    }

    public function test_bulk_prediction_creates_batch_with_counts(): void
    {
        $this->fakeMl();
        $this->activeModel();
        $user = $this->manager();

        $csv = "id,ulasan\n1,Pelayanan bagus\n2,Parkir buruk sekali\n3,xxx\n4,\n5,\"Dokter ramah, perawat baik\"\n";
        $response = $this->actingAs($user)->post('/prediction/bulk', ['file' => $this->csv($csv, 'data uji.csv')]);

        $batch = PredictionBatch::first();
        $response->assertRedirect("/prediction/batches/{$batch->id}");
        $this->assertSame(['data uji.csv', 4, 2, 0, 1, 1], [$batch->name, $batch->total, $batch->positive, $batch->neutral, $batch->negative, $batch->unpredictable]);
        $this->assertSame(4, $batch->predictions()->count());
        $this->assertSame('Dokter ramah, perawat baik', $batch->predictions()->orderByDesc('id')->first()->text);
        $this->assertSame($user->id, $batch->user_id);
    }

    public function test_bulk_accepts_headerless_single_column_and_rejects_bad_files(): void
    {
        $this->fakeMl();
        $this->activeModel();
        $user = $this->admin();

        $this->actingAs($user)->post('/prediction/bulk', ['file' => $this->csv("Pelayanan bagus\nParkir buruk\n")]);
        $this->assertSame(2, PredictionBatch::first()->total, 'baris pertama pada file tanpa judul ikut dihitung');

        $this->actingAs($user)->post('/prediction/bulk', ['file' => $this->csv("nama,nilai\nA,5\n")])->assertSessionHasErrors('file', errorBag: 'bulk');
        $this->actingAs($user)->post('/prediction/bulk', ['file' => $this->csv("ulasan\n\n\n")])->assertSessionHasErrors('file', errorBag: 'bulk');
        $this->actingAs($user)->post('/prediction/bulk', ['file' => UploadedFile::fake()->create('a.pdf', 10)])->assertSessionHasErrors('file', errorBag: 'bulk');
        $this->actingAs($user)->post('/prediction/bulk', ['file' => $this->csv("ulasan\n".implode("\n", array_fill(0, 5001, 'bagus')))])
            ->assertSessionHasErrors('file', errorBag: 'bulk');

        $this->assertSame(1, PredictionBatch::count());
    }

    public function test_bulk_without_model_or_with_ml_down_leaves_no_batch(): void
    {
        $user = $this->admin();
        $this->actingAs($user)->post('/prediction/bulk', ['file' => $this->csv("ulasan\nbagus\n")])->assertSessionHasErrors('file', errorBag: 'bulk');

        $this->activeModel();
        Http::fake(fn () => throw new ConnectionException('refused'));
        $this->actingAs($user)->post('/prediction/bulk', ['file' => $this->csv("ulasan\nbagus\n")])->assertSessionHasErrors('file', errorBag: 'bulk');

        $this->assertSame(0, PredictionBatch::count());
        $this->assertSame(0, Prediction::count());
    }

    public function test_batch_page_filters_and_authorization(): void
    {
        $this->fakeMl();
        $this->activeModel();
        $owner = $this->manager();
        $this->actingAs($owner)->post('/prediction/bulk', ['file' => $this->csv("ulasan\nPelayanan bagus\nParkir buruk\nxxx\n")]);
        $batch = PredictionBatch::first();

        $this->actingAs($owner)->get("/prediction/batches/{$batch->id}")->assertOk()->assertSee('Pelayanan bagus')->assertSee('Tidak dapat diprediksi');
        $this->actingAs($owner)->get("/prediction/batches/{$batch->id}?sentiment=negative")->assertSee('Parkir buruk')->assertDontSee('Pelayanan bagus');
        $this->actingAs($owner)->get("/prediction/batches/{$batch->id}?sentiment=unpredictable")->assertSee('xxx')->assertDontSee('Parkir buruk');
        $this->actingAs($owner)->get("/prediction/batches/{$batch->id}", ['X-Partial' => 'results'])->assertOk()->assertDontSee('<html', false);

        // Pengguna lain tidak boleh melihat, admin boleh.
        $this->actingAs(\App\Models\User::factory()->create()->assignRole('manajemen'))->get("/prediction/batches/{$batch->id}")->assertNotFound();
        $this->actingAs($this->admin())->get("/prediction/batches/{$batch->id}")->assertOk();
    }

    public function test_index_scopes_history_by_user_and_admin_sees_all(): void
    {
        $this->fakeMl();
        $this->activeModel();
        $a = $this->manager();
        $b = \App\Models\User::factory()->create()->assignRole('manajemen');
        $admin = $this->admin();

        $this->actingAs($a)->postJson('/prediction/single', ['text' => 'milik pengguna A']);
        $this->actingAs($b)->postJson('/prediction/single', ['text' => 'milik pengguna B']);
        $this->actingAs($a)->post('/prediction/bulk', ['file' => $this->csv("ulasan\nbagus\n", 'file-a.csv')]);
        $this->actingAs($b)->post('/prediction/bulk', ['file' => $this->csv("ulasan\nbagus\n", 'file-b.csv')]);

        $this->actingAs($a)->get('/prediction')->assertOk()->assertSee('milik pengguna A')->assertDontSee('milik pengguna B')->assertSee('file-a.csv')->assertDontSee('file-b.csv');
        $this->actingAs($admin)->get('/prediction')->assertSee('milik pengguna A', false)->assertSee('file-a.csv')->assertSee('file-b.csv');
    }

    public function test_download_csv_and_xlsx(): void
    {
        $this->fakeMl();
        $this->activeModel();
        $user = $this->manager();
        $this->actingAs($user)->post('/prediction/bulk', ['file' => $this->csv("ulasan\n\"Pelayanan bagus, ramah\"\nParkir buruk\n", 'Hasil Bulan Ini.csv')]);
        $batch = PredictionBatch::first();

        $csv = $this->actingAs($user)->get("/prediction/batches/{$batch->id}/download/csv")->assertOk();
        $this->assertStringContainsString('hasil-bulan-ini-hasil-prediksi.csv', $csv->headers->get('content-disposition'));
        $content = file_get_contents($csv->baseResponse->getFile()->getPathname());
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content, 'UTF-8 BOM agar terbaca benar di Excel');
        $this->assertStringContainsString('"No","Teks Ulasan","Prediksi"', $content);
        $this->assertStringContainsString('"Pelayanan bagus, ramah","Positif","80"', $content);
        $this->assertStringContainsString('Negatif', $content);

        $this->actingAs($user)->get("/prediction/batches/{$batch->id}/download/xlsx")->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->actingAs($user)->get("/prediction/batches/{$batch->id}/download/pdf")->assertNotFound();
        $this->actingAs(\App\Models\User::factory()->create()->assignRole('manajemen'))->get("/prediction/batches/{$batch->id}/download/csv")->assertNotFound();
    }

    public function test_delete_batch_and_clear_own_singles(): void
    {
        $this->fakeMl();
        $this->activeModel();
        $a = $this->manager();
        $b = \App\Models\User::factory()->create()->assignRole('manajemen');

        $this->actingAs($a)->postJson('/prediction/single', ['text' => 'A satu']);
        $this->actingAs($b)->postJson('/prediction/single', ['text' => 'B satu']);
        $this->actingAs($a)->post('/prediction/bulk', ['file' => $this->csv("ulasan\nbagus\n")]);
        $batch = PredictionBatch::first();

        $this->actingAs($b)->delete("/prediction/batches/{$batch->id}")->assertNotFound();
        $this->actingAs($a)->delete("/prediction/batches/{$batch->id}")->assertRedirect('/prediction');
        $this->assertSame(0, Prediction::whereNotNull('batch_id')->count(), 'baris batch ikut terhapus');

        $this->actingAs($a)->delete('/prediction/singles')->assertRedirect('/prediction');
        $this->assertSame(['B satu'], Prediction::pluck('text')->all());
    }

    public function test_prediction_page_states(): void
    {
        $this->actingAs($this->manager())->get('/prediction')->assertOk()->assertSee('Belum ada model aktif')->assertSee('Hubungi Admin')->assertDontSee('Latih dan aktifkan');
        $this->actingAs($this->admin())->get('/prediction')->assertSee('Latih dan aktifkan model');

        $this->activeModel();
        $this->actingAs($this->manager())->get('/prediction')->assertSee('Model aktif')->assertSee('Satu Kalimat')->assertSee('Banyak Ulasan');
    }
}
