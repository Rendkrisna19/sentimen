<?php

namespace App\Services\Dashboard;

use App\Models\Label;
use App\Models\ModelTraining;
use App\Models\Review;
use App\Services\Report\ReportService;
use App\Services\Report\TrendBuilder;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Data dashboard dari database, dengan filter periode, rating, dan aspek layanan.
 * Semua bagian dashboard memakai filter yang sama sehingga angkanya selalu konsisten.
 */
class DashboardService
{
    private const SENTIMENTS = ['positive', 'neutral', 'negative'];

    public function __construct(private ReportService $reports) {}

    /**
     * @return array<string, mixed>
     */
    public function build(?CarbonInterface $from, ?CarbonInterface $to, ?int $rating, ?int $aspectId): array
    {
        // Batasan umum untuk query bertabel "reviews as r".
        $scope = fn ($q) => $q
            ->when($from, fn ($w) => $w->whereDate('r.review_date', '>=', $from->toDateString()))
            ->when($to, fn ($w) => $w->whereDate('r.review_date', '<=', $to->toDateString()))
            ->when($rating, fn ($w) => $w->where('r.rating', $rating))
            ->when($aspectId, fn ($w) => $w->whereExists(fn ($s) => $s->select(DB::raw(1))->from('review_aspect as ra')
                ->whereColumn('ra.review_id', 'r.id')->where('ra.aspect_id', $aspectId)));

        $totals = DB::table('reviews as r')->tap($scope)->selectRaw('count(*) as total, avg(r.rating) as avg_rating')->first();

        $labeled = fn () => DB::table('labels as l')->join('reviews as r', 'r.id', '=', 'l.review_id')->tap($scope);

        $counts = $labeled()->selectRaw('l.sentiment, count(*) as c')->groupBy('l.sentiment')->pluck('c', 'sentiment');
        $sentiment = collect(self::SENTIMENTS)->mapWithKeys(fn ($s) => [$s => (int) ($counts[$s] ?? 0)])->all();

        $byRating = [];
        foreach (range(1, 5) as $star) {
            $byRating[$star] = array_fill_keys(self::SENTIMENTS, 0);
        }
        foreach ($labeled()->selectRaw('r.rating, l.sentiment, count(*) as c')->groupBy('r.rating', 'l.sentiment')->get() as $row) {
            $byRating[(int) $row->rating][$row->sentiment] = (int) $row->c;
        }

        $trend = TrendBuilder::fromRows(
            $labeled()->whereNotNull('r.review_date')->selectRaw('r.review_date as day, l.sentiment, count(*) as c')->groupBy('r.review_date', 'l.sentiment')->get()
        );

        $labeledTotal = array_sum($sentiment);

        return [
            'total' => (int) $totals->total,
            'avg_rating' => $totals->total ? round((float) $totals->avg_rating, 2) : null,
            'labeled' => $labeledTotal,
            'sentiment' => $sentiment,
            'percent' => collect($sentiment)->map(fn ($n) => $labeledTotal ? round($n / $labeledTotal * 100, 1) : null)->all(),
            'by_rating' => $byRating,
            'trend' => $trend,
            'negatives' => $this->latestNegatives($from, $to, $rating, $aspectId),
            'model' => ModelTraining::where('is_active', true)->first() ?? ModelTraining::latest('id')->first(),
            'updated_at' => $this->lastUpdate(),
        ];
    }

    /** Ulasan negatif terbaru (berdasarkan perkiraan tanggal ulasan), lengkap dengan aspek yang disebutnya. */
    private function latestNegatives(?CarbonInterface $from, ?CarbonInterface $to, ?int $rating, ?int $aspectId)
    {
        return $this->reports->reviews($from, $to)
            ->whereHas('label', fn ($q) => $q->where('sentiment', 'negative'))
            ->when($rating, fn (Builder $q) => $q->where('rating', $rating))
            ->when($aspectId, fn (Builder $q) => $q->whereHas('aspects', fn ($a) => $a->where('aspects.id', $aspectId)))
            ->with('aspects:id,name')
            ->orderByRaw('review_date is null')->orderByDesc('review_date')->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'reviewer_name', 'rating', 'review_text', 'review_date']);
    }

    /** Waktu terakhir data ulasan atau label berubah. */
    private function lastUpdate(): ?Carbon
    {
        $latest = collect([Review::max('updated_at'), Label::max('updated_at')])->filter()->max();

        return $latest ? Carbon::parse($latest) : null;
    }
}
