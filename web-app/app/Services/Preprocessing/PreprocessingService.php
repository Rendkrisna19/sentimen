<?php

namespace App\Services\Preprocessing;

use App\Models\NormalizationEntry;
use App\Models\PreprocessedReview;
use App\Models\Review;
use App\Models\Stopword;
use App\Services\Ml\MlClient;
use Illuminate\Support\Facades\DB;

class PreprocessingService
{
    public const BATCH_SIZE = 400;

    /** Urutan dan label tahapan, dipakai tabel hasil dan panel "Coba Teks". */
    public const STAGES = [
        'case_folding' => 'Case Folding',
        'cleaning' => 'Cleaning',
        'normalization' => 'Normalisasi',
        'tokenizing' => 'Tokenizing',
        'stopword_removal' => 'Stopword Removal',
        'stemming' => 'Stemming',
    ];

    public function __construct(private MlClient $ml) {}

    /**
     * Proses satu batch ulasan, mulai dari id setelah $afterId.
     *
     * @return array{processed: int, last_id: int, remaining: int, seconds: float}
     */
    public function processBatch(int $afterId, bool $reprocess, int $limit = self::BATCH_SIZE): array
    {
        $started = microtime(true);

        $pending = fn () => Review::query()
            ->when(! $reprocess, fn ($q) => $q->whereDoesntHave('preprocessed'));

        $reviews = $pending()->where('id', '>', $afterId)->orderBy('id')->limit($limit)->get(['id', 'review_text']);

        if ($reviews->isEmpty()) {
            return ['processed' => 0, 'last_id' => $afterId, 'remaining' => 0, 'seconds' => 0.0];
        }

        $results = $this->ml->preprocess(
            $reviews->map(fn ($r) => ['id' => $r->id, 'text' => $r->review_text])->all(),
            ...$this->dictionaries(),
        );

        $now = now();
        $rows = array_map(fn (array $r) => [
            'review_id' => $r['id'],
            'case_folding' => $r['case_folding'],
            'cleaning' => $r['cleaning'],
            'normalization' => $r['normalization'],
            'tokenizing' => json_encode($r['tokenizing'], JSON_UNESCAPED_UNICODE),
            'stopword_removal' => implode(' ', $r['stopword_removal']),
            'stemming' => implode(' ', $r['stemming']),
            'created_at' => $now,
            'updated_at' => $now,
        ], $results);

        DB::table('preprocessed_reviews')->upsert(
            $rows,
            ['review_id'],
            ['case_folding', 'cleaning', 'normalization', 'tokenizing', 'stopword_removal', 'stemming', 'updated_at'],
        );

        $lastId = (int) $reviews->last()->id;

        return [
            'processed' => count($rows),
            'last_id' => $lastId,
            'remaining' => $pending()->where('id', '>', $lastId)->count(),
            'seconds' => round(microtime(true) - $started, 2),
        ];
    }

    /**
     * Pratinjau satu teks tanpa disimpan.
     *
     * @return array<string, mixed>
     */
    public function preview(string $text): array
    {
        return $this->ml->preprocess([['id' => 0, 'text' => $text]], ...$this->dictionaries())[0];
    }

    /**
     * @return array{0: array<string, string>, 1: list<string>}
     */
    public function dictionaries(): array
    {
        return [
            NormalizationEntry::pluck('replacement', 'word')->all(),
            Stopword::pluck('word')->all(),
        ];
    }

    public function clear(): int
    {
        $count = PreprocessedReview::count();
        PreprocessedReview::query()->delete();

        return $count;
    }
}
