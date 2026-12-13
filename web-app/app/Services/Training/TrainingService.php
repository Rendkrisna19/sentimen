<?php

namespace App\Services\Training;

use App\Models\Label;
use App\Models\ModelTraining;
use App\Models\User;
use App\Services\Ml\MlClient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TrainingService
{
    public function __construct(private MlClient $ml) {}

    /** Ulasan yang siap dilatih: sudah berlabel dan hasil stemming-nya tidak kosong. */
    private function trainable()
    {
        return Label::query()
            ->join('preprocessed_reviews as p', 'p.review_id', '=', 'labels.review_id')
            ->where('p.stemming', '!=', '');
    }

    /**
     * @return array{total: int, counts: array<string, int>, ready: bool, issues: list<string>}
     */
    public function readiness(): array
    {
        $counts = $this->trainable()->selectRaw('labels.sentiment, count(*) as c')->groupBy('labels.sentiment')->pluck('c', 'sentiment');
        $counts = collect(array_keys(Label::SENTIMENTS))->mapWithKeys(fn ($s) => [$s => (int) ($counts[$s] ?? 0)])->all();

        $present = array_filter($counts);
        $issues = [];

        if (count($present) < 2) {
            $issues[] = 'Data berlabel harus memuat minimal dua kelas sentimen. Lakukan pelabelan terlebih dahulu.';
        }
        foreach ($present as $sentiment => $n) {
            if ($n < 5) {
                $issues[] = 'Kelas '.Label::SENTIMENTS[$sentiment]." hanya punya $n ulasan (minimal 5).";
            }
        }

        return ['total' => array_sum($counts), 'counts' => $counts, 'ready' => ! $issues, 'issues' => $issues];
    }

    /**
     * Latih satu atau dua model dengan pembagian data yang sama.
     *
     * @param  array{algorithm: string, ratio: int, ngram: int, balanced: bool}  $options
     * @return Collection<int, ModelTraining>
     *
     * @throws \App\Services\Ml\MlServiceException
     */
    public function train(array $options, User $by): Collection
    {
        $items = $this->trainable()
            ->orderBy('labels.review_id')
            ->get(['p.stemming as text', 'labels.sentiment as label'])
            ->map(fn ($r) => ['text' => $r->text, 'label' => $r->label])
            ->all();

        $algorithms = $options['algorithm'] === 'both' ? ['naive_bayes', 'svm'] : [$options['algorithm']];

        return collect($algorithms)->map(function (string $algorithm) use ($items, $options, $by) {
            $key = (string) Str::uuid();

            $result = $this->ml->train([
                'items' => $items,
                'algorithm' => $algorithm,
                'test_size' => round(1 - $options['ratio'] / 100, 2),
                'ngram_max' => $options['ngram'],
                'balanced' => $options['balanced'],
                'model_key' => $key,
            ]);

            $metrics = $result['metrics'];

            return DB::transaction(function () use ($algorithm, $options, $by, $key, $result, $metrics) {
                return ModelTraining::create([
                    'model_key' => $key,
                    'algorithm' => $algorithm,
                    'train_ratio' => $options['ratio'],
                    'ngram_max' => $options['ngram'],
                    'balanced' => $options['balanced'],
                    'n_train' => $result['n_train'],
                    'n_test' => $result['n_test'],
                    'n_features' => $result['n_features'],
                    'accuracy' => $metrics['accuracy'],
                    'precision' => $metrics['precision'],
                    'recall' => $metrics['recall'],
                    'f1' => $metrics['f1'],
                    'macro_f1' => $metrics['macro_f1'],
                    'confusion_matrix' => $result['confusion_matrix'],
                    'report' => $result['report'],
                    'class_counts' => $result['class_counts'],
                    'top_features' => $result['top_features'],
                    'model_path' => 'ml-service/models/'.$key.'.joblib',
                    'duration_seconds' => $result['seconds'],
                    // Model pertama otomatis aktif supaya modul prediksi langsung bisa dipakai.
                    'is_active' => ! ModelTraining::where('is_active', true)->exists(),
                    'trained_by' => $by->id,
                ]);
            });
        });
    }

    public function activate(ModelTraining $model): void
    {
        DB::transaction(function () use ($model) {
            ModelTraining::where('is_active', true)->update(['is_active' => false]);
            $model->update(['is_active' => true]);
        });
    }

    public function delete(ModelTraining $model): void
    {
        $wasActive = $model->is_active;
        $this->ml->deleteModel($model->model_key);
        $model->delete();

        // Jangan biarkan sistem tanpa model aktif selama masih ada riwayat: pakai yang terbaik (F1 makro).
        if ($wasActive && ($best = ModelTraining::orderByDesc('macro_f1')->first())) {
            $best->update(['is_active' => true]);
        }
    }
}
