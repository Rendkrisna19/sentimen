<?php

namespace App\Services\Labeling;

use App\Models\Label;
use App\Models\Review;
use App\Models\User;
use App\Services\Ml\MlClient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class LabelingService
{
    public const BATCH_SIZE = 1000;

    public function __construct(private MlClient $ml) {}

    /**
     * Pelabelan otomatis satu batch.
     *
     * @param  'rating'|'lexicon'  $method
     * @param  'pending'|'all'  $scope  pending = hanya yang belum berlabel; all = timpa semua label non-manual
     * @return array{processed: int, last_id: int, remaining: int}
     */
    public function auto(string $method, string $scope, int $afterId): array
    {
        return $method === 'rating' ? $this->byRating($scope) : $this->byLexicon($scope, $afterId);
    }

    /** Label manual tidak pernah ditimpa pelabelan otomatis. */
    private function eligible(string $scope): Builder
    {
        return Review::query()->when(
            $scope === 'pending',
            fn (Builder $q) => $q->whereDoesntHave('label'),
            fn (Builder $q) => $q->whereDoesntHave('label', fn (Builder $l) => $l->where('source', 'manual')),
        );
    }

    /** Rating 4-5 positif, 3 netral, 1-2 negatif. Seluruh data diproses dalam satu permintaan. */
    private function byRating(string $scope): array
    {
        $processed = 0;
        $lastId = 0;

        $this->eligible($scope)->select(['id', 'rating'])->chunkById(self::BATCH_SIZE, function ($reviews) use (&$processed, &$lastId) {
            $this->save($reviews->map(fn ($r) => [
                'review_id' => $r->id,
                'sentiment' => $r->rating >= 4 ? 'positive' : ($r->rating === 3 ? 'neutral' : 'negative'),
                'source' => 'rating',
                'score' => null,
            ])->all());

            $processed += $reviews->count();
            $lastId = (int) $reviews->last()->id;
        });

        return ['processed' => $processed, 'last_id' => $lastId, 'remaining' => 0];
    }

    /** Leksikon InSet dijalankan di layanan ML terhadap kata hasil preprocessing (sebelum stemming). */
    private function byLexicon(string $scope, int $afterId): array
    {
        $batch = $this->eligible($scope)
            ->whereHas('preprocessed')
            ->with('preprocessed:review_id,stopword_removal')
            ->where('id', '>', $afterId)
            ->orderBy('id')
            ->limit(self::BATCH_SIZE)
            ->get(['id']);

        if ($batch->isEmpty()) {
            return ['processed' => 0, 'last_id' => $afterId, 'remaining' => 0];
        }

        $results = $this->ml->labelLexicon($batch->map(fn ($r) => [
            'id' => $r->id,
            'tokens' => preg_split('/\s+/', trim($r->preprocessed->stopword_removal), -1, PREG_SPLIT_NO_EMPTY),
        ])->all());

        $this->save($batch->map(fn ($r) => [
            'review_id' => $r->id,
            'sentiment' => $results[$r->id]['sentiment'],
            'source' => 'lexicon',
            'score' => $results[$r->id]['score'],
        ])->all());

        $lastId = (int) $batch->last()->id;

        return [
            'processed' => $batch->count(),
            'last_id' => $lastId,
            'remaining' => $this->eligible($scope)->whereHas('preprocessed')->where('id', '>', $lastId)->count(),
        ];
    }

    /** @param  list<array{review_id: int, sentiment: string, source: string, score: ?int}>  $rows */
    private function save(array $rows): void
    {
        $now = now();

        DB::table('labels')->upsert(
            array_map(fn ($r) => $r + ['labeled_by' => null, 'created_at' => $now, 'updated_at' => $now], $rows),
            ['review_id'],
            ['sentiment', 'source', 'score', 'labeled_by', 'updated_at'],
        );
    }

    public function setManual(Review $review, string $sentiment, User $by): Label
    {
        return Label::updateOrCreate(
            ['review_id' => $review->id],
            ['sentiment' => $sentiment, 'source' => 'manual', 'score' => null, 'labeled_by' => $by->id],
        );
    }

    /** @param  'auto'|'all'  $scope  auto = hapus label otomatis saja, manual tetap aman */
    public function clear(string $scope): int
    {
        return Label::query()->when($scope === 'auto', fn ($q) => $q->where('source', '!=', 'manual'))->delete();
    }

    /**
     * Ringkasan untuk kartu statistik halaman Pelabelan.
     *
     * @return array<string, mixed>
     */
    public function stats(): array
    {
        $total = Review::count();

        $bySentiment = Label::query()->selectRaw('sentiment, count(*) as c')->groupBy('sentiment')->pluck('c', 'sentiment');
        $bySource = Label::query()->selectRaw('source, count(*) as c')->groupBy('source')->pluck('c', 'source');
        $labeled = (int) $bySentiment->sum();

        $agreement = Label::query()
            ->join('reviews', 'reviews.id', '=', 'labels.review_id')
            ->selectRaw("sum(case when (reviews.rating >= 4 and labels.sentiment = 'positive')
                or (reviews.rating <= 2 and labels.sentiment = 'negative')
                or (reviews.rating = 3 and labels.sentiment = 'neutral') then 1 else 0 end) as agree")
            ->value('agree');

        return [
            'total' => $total,
            'labeled' => $labeled,
            'unlabeled' => max(0, $total - $labeled),
            'sentiment' => collect(array_keys(Label::SENTIMENTS))->mapWithKeys(fn ($s) => [$s => (int) ($bySentiment[$s] ?? 0)])->all(),
            'source' => collect(array_keys(Label::SOURCES))->mapWithKeys(fn ($s) => [$s => (int) ($bySource[$s] ?? 0)])->all(),
            'agreement' => $labeled ? round((int) $agreement / $labeled * 100, 1) : null,
            'unpreprocessed' => Review::whereDoesntHave('preprocessed')->count(),
        ];
    }
}
