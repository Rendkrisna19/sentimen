<?php

namespace App\Services\Aspect;

use App\Models\Aspect;
use App\Models\PreprocessedReview;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AspectService
{
    /**
     * Kelompokkan ulasan ke aspek berdasarkan kata kunci. Satu ulasan boleh masuk ke beberapa aspek.
     * Dicocokkan pada teks hasil normalisasi (tahap 3 preprocessing). Hasil lama untuk aspek aktif diganti.
     *
     * @return array{reviews: int, matched: int, links: int, seconds: float}
     */
    public function analyze(): array
    {
        $started = microtime(true);

        $patterns = Aspect::where('is_active', true)->get()
            ->mapWithKeys(fn (Aspect $a) => [$a->id => AspectMatcher::regex($a->keywords)])
            ->filter();

        $reviews = 0;
        $links = 0;
        $matched = [];

        DB::transaction(function () use ($patterns, &$reviews, &$links, &$matched) {
            DB::table('review_aspect')->whereIn('aspect_id', $patterns->keys())->delete();

            DB::table('preprocessed_reviews')->select('review_id', 'normalization')->orderBy('review_id')
                ->chunk(1000, function ($rows) use ($patterns, &$reviews, &$links, &$matched) {
                    $batch = [];
                    foreach ($rows as $row) {
                        $reviews++;
                        foreach ($patterns as $aspectId => $regex) {
                            if (preg_match($regex, $row->normalization) === 1) {
                                $batch[] = ['review_id' => $row->review_id, 'aspect_id' => $aspectId];
                                $matched[$row->review_id] = true;
                            }
                        }
                    }
                    if ($batch) {
                        DB::table('review_aspect')->insert($batch);
                        $links += count($batch);
                    }
                });

            Aspect::whereIn('id', $patterns->keys())->update(['analyzed_at' => now()]);
        });

        return ['reviews' => $reviews, 'matched' => count($matched), 'links' => $links, 'seconds' => round(microtime(true) - $started, 2)];
    }

    /**
     * Ringkasan sentimen per aspek, diurutkan dari yang paling bermasalah. Boleh dibatasi pada periode tertentu
     * (berdasarkan perkiraan tanggal ulasan).
     *
     * @return Collection<int, object{aspect: Aspect, mentions: int, positive: int, neutral: int, negative: int, unlabeled: int, avg_rating: ?float, labeled: int, pct_negative: ?float}>
     */
    public function summary(?CarbonInterface $from = null, ?CarbonInterface $to = null): Collection
    {
        $rows = DB::table('review_aspect as ra')
            ->join('reviews as r', 'r.id', '=', 'ra.review_id')
            ->leftJoin('labels as l', 'l.review_id', '=', 'r.id')
            ->when($from, fn ($q) => $q->whereDate('r.review_date', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->whereDate('r.review_date', '<=', $to->toDateString()))
            ->selectRaw("ra.aspect_id, count(*) as mentions,
                sum(case when l.sentiment = 'positive' then 1 else 0 end) as positive,
                sum(case when l.sentiment = 'neutral' then 1 else 0 end) as neutral,
                sum(case when l.sentiment = 'negative' then 1 else 0 end) as negative,
                sum(case when l.id is null then 1 else 0 end) as unlabeled,
                avg(r.rating) as avg_rating")
            ->groupBy('ra.aspect_id')
            ->get()->keyBy('aspect_id');

        return Aspect::orderBy('sort')->orderBy('id')->get()->map(function (Aspect $aspect) use ($rows) {
            $r = $rows->get($aspect->id);
            $labeled = $r ? (int) $r->positive + (int) $r->neutral + (int) $r->negative : 0;

            return (object) [
                'aspect' => $aspect,
                'mentions' => (int) ($r->mentions ?? 0),
                'positive' => (int) ($r->positive ?? 0),
                'neutral' => (int) ($r->neutral ?? 0),
                'negative' => (int) ($r->negative ?? 0),
                'unlabeled' => (int) ($r->unlabeled ?? 0),
                'avg_rating' => $r ? round((float) $r->avg_rating, 2) : null,
                'labeled' => $labeled,
                'pct_negative' => $labeled ? round((int) $r->negative / $labeled * 100, 1) : null,
            ];
        })->sortByDesc(fn ($s) => [$s->pct_negative ?? -1, $s->negative])->values();
    }

    /**
     * @return array{analyzed: int, matched: int, unmatched: int, stale: int}
     */
    public function stats(): array
    {
        $analyzed = PreprocessedReview::count();
        $matched = DB::table('review_aspect')->distinct()->count('review_id');

        return [
            'analyzed' => $analyzed,
            'matched' => $matched,
            'unmatched' => max(0, $analyzed - $matched),
            'stale' => Aspect::where('is_active', true)->whereNull('analyzed_at')->count(),
        ];
    }

    /** Aspek yang paling perlu perhatian: proporsi negatif tertinggi (minimal 10 ulasan berlabel agar tidak bias sampel kecil). */
    public function mostProblematic(Collection $summary): ?object
    {
        return $summary->filter(fn ($s) => $s->labeled >= 10 && $s->negative > 0)->sortByDesc('pct_negative')->first()
            ?? $summary->filter(fn ($s) => $s->negative > 0)->sortByDesc('negative')->first();
    }
}
