<?php

namespace App\Services\Visualization;

use App\Models\Label;
use App\Models\PreprocessedReview;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class VisualizationService
{
    private const SENTIMENTS = ['positive', 'neutral', 'negative'];

    /** @return array<string, int> */
    public function distribution(): array
    {
        $counts = Label::query()->selectRaw('sentiment, count(*) as c')->groupBy('sentiment')->pluck('c', 'sentiment');

        return collect(self::SENTIMENTS)->mapWithKeys(fn ($s) => [$s => (int) ($counts[$s] ?? 0)])->all();
    }

    /**
     * Jumlah ulasan berlabel pada setiap bintang 1-5.
     *
     * @return array<int, array{positive: int, neutral: int, negative: int}>
     */
    public function byRating(): array
    {
        $rows = DB::table('labels as l')->join('reviews as r', 'r.id', '=', 'l.review_id')
            ->selectRaw('r.rating, l.sentiment, count(*) as c')->groupBy('r.rating', 'l.sentiment')->get();

        $matrix = [];
        foreach (range(1, 5) as $rating) {
            $matrix[$rating] = array_fill_keys(self::SENTIMENTS, 0);
        }
        foreach ($rows as $row) {
            $matrix[(int) $row->rating][$row->sentiment] = (int) $row->c;
        }

        return $matrix;
    }

    /**
     * Kata dan bigram paling sering per sentimen (dari hasil stopword removal, sebelum stemming
     * supaya kata tetap terbaca). Hasil di-cache dan otomatis diperbarui saat label atau
     * preprocessing berubah.
     *
     * @return array{words: array<string, list<array{0: string, 1: int}>>, bigrams: array<string, list<array{0: string, 1: int}>>}
     */
    public function terms(int $wordLimit = 60, int $bigramLimit = 30): array
    {
        $signature = md5(implode('|', [
            Label::count(), Label::max('updated_at'), PreprocessedReview::count(), PreprocessedReview::max('updated_at'), $wordLimit, $bigramLimit,
        ]));

        return Cache::remember("viz.terms.$signature", 3600, function () use ($wordLimit, $bigramLimit) {
            $words = $bigrams = array_fill_keys(self::SENTIMENTS, []);

            DB::table('preprocessed_reviews as p')->join('labels as l', 'l.review_id', '=', 'p.review_id')
                ->select('p.id', 'l.sentiment', 'p.stopword_removal')->orderBy('p.id')
                ->chunk(1000, function ($rows) use (&$words, &$bigrams) {
                    foreach ($rows as $row) {
                        $tokens = array_values(array_filter(
                            preg_split('/\s+/', $row->stopword_removal, -1, PREG_SPLIT_NO_EMPTY),
                            fn ($t) => mb_strlen($t) >= 3,
                        ));

                        foreach ($tokens as $i => $token) {
                            $words[$row->sentiment][$token] = ($words[$row->sentiment][$token] ?? 0) + 1;
                            if (isset($tokens[$i + 1])) {
                                $pair = $token.' '.$tokens[$i + 1];
                                $bigrams[$row->sentiment][$pair] = ($bigrams[$row->sentiment][$pair] ?? 0) + 1;
                            }
                        }
                    }
                });

            $top = function (array $counts, int $limit, int $min) {
                arsort($counts);

                return collect($counts)->filter(fn ($n) => $n >= $min)->take($limit)
                    ->map(fn ($n, $term) => [(string) $term, $n])->values()->all();
            };

            return [
                'words' => array_map(fn ($c) => $top($c, $wordLimit, 1), $words),
                'bigrams' => array_map(fn ($c) => $top($c, $bigramLimit, 2), $bigrams),
            ];
        });
    }
}
