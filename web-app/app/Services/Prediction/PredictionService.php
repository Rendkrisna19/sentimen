<?php

namespace App\Services\Prediction;

use App\Models\ModelTraining;
use App\Models\Prediction;
use App\Models\PredictionBatch;
use App\Models\User;
use App\Services\Ml\MlClient;
use App\Services\Preprocessing\PreprocessingService;
use Illuminate\Support\Facades\DB;

class PredictionService
{
    public const CHUNK = 1000;

    public const MAX_TEXT = 3000;

    public function __construct(private MlClient $ml, private PreprocessingService $preprocessing) {}

    public function activeModel(): ?ModelTraining
    {
        return ModelTraining::where('is_active', true)->first();
    }

    /**
     * Klasifikasikan banyak teks dengan model terpilih. Hasil berurutan sama dengan $texts.
     *
     * @param  list<string>  $texts
     * @return list<array{sentiment: ?string, confidence: ?float, probabilities: ?array<string, float>, tokens: list<string>}>
     *
     * @throws \App\Services\Ml\MlServiceException
     */
    public function classify(array $texts, ModelTraining $model): array
    {
        [$normalization, $stopwords] = $this->preprocessing->dictionaries();
        $results = [];

        foreach (array_chunk($texts, self::CHUNK, true) as $chunk) {
            $items = [];
            foreach ($chunk as $index => $text) {
                $items[] = ['id' => $index, 'text' => $text];
            }

            foreach ($this->ml->predict($items, $model->model_key, $normalization, $stopwords) as $row) {
                $results[(int) $row['id']] = $row;
            }
        }

        ksort($results);

        return array_values($results);
    }

    /**
     * Prediksi satu kalimat dan simpan ke riwayat pengguna.
     *
     * @return array{prediction: Prediction, tokens: list<string>}
     */
    public function single(string $text, ModelTraining $model, User $user): array
    {
        $result = $this->classify([$text], $model)[0];

        $prediction = Prediction::create([
            'user_id' => $user->id,
            'model_training_id' => $model->id,
            'text' => $text,
            'sentiment' => $result['sentiment'],
            'confidence' => $result['confidence'],
            'probabilities' => $result['probabilities'],
        ]);

        return ['prediction' => $prediction, 'tokens' => $result['tokens']];
    }

    /**
     * Prediksi massal dari daftar teks; hasil disimpan sebagai satu batch.
     *
     * @param  list<string>  $texts
     */
    public function bulk(array $texts, string $name, ModelTraining $model, User $user): PredictionBatch
    {
        $results = $this->classify($texts, $model);   // dijalankan sebelum transaksi: bisa gagal bila layanan ML mati

        return DB::transaction(function () use ($texts, $results, $name, $model, $user) {
            $batch = PredictionBatch::create(['user_id' => $user->id, 'model_training_id' => $model->id, 'name' => $name]);

            $now = now();
            $counts = ['positive' => 0, 'neutral' => 0, 'negative' => 0, 'unpredictable' => 0];
            $rows = [];

            foreach ($texts as $i => $text) {
                $r = $results[$i];
                $counts[$r['sentiment'] ?? 'unpredictable']++;

                $rows[] = [
                    'user_id' => $user->id,
                    'batch_id' => $batch->id,
                    'model_training_id' => $model->id,
                    'text' => $text,
                    'sentiment' => $r['sentiment'],
                    'confidence' => $r['confidence'],
                    'probabilities' => $r['probabilities'] ? json_encode($r['probabilities']) : null,
                    'created_at' => $now,
                ];
            }

            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table('predictions')->insert($chunk);
            }

            $batch->update(['total' => count($texts)] + $counts);

            return $batch;
        });
    }
}
