<?php

namespace App\Services\Report;

use App\Models\Label;
use App\Models\ModelTraining;
use App\Models\Review;
use App\Services\Aspect\AspectService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /** Aspek baru direkomendasikan bila minimal sebanyak ini ulasan berlabel menyebutnya (hindari kesimpulan dari sampel kecil). */
    public const MIN_SAMPLE = 10;

    /** Aspek yang persentase negatifnya sampai sekian poin di bawah batas dicatat sebagai "perlu dipantau". */
    public const WATCH_MARGIN = 10;

    /** Bila rentang tanggal ulasan (bukan jumlah bulan yang terisi) mencapai sekian bulan, tren dikelompokkan per tahun. */
    private const MAX_MONTHS = 24;

    public function __construct(private AspectService $aspects) {}

    /** Ulasan dalam periode (berdasarkan perkiraan tanggal ulasan). */
    public function reviews(?CarbonInterface $from, ?CarbonInterface $to): Builder
    {
        return Review::query()
            ->when($from, fn ($q) => $q->whereDate('review_date', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->whereDate('review_date', '<=', $to->toDateString()));
    }

    /** Ulasan terbaru yang ada di data, dipakai sebagai acuan "N bulan terakhir". */
    public function latestReviewDate(): Carbon
    {
        $max = Review::max('review_date');

        return $max ? Carbon::parse($max) : Carbon::today();
    }

    /**
     * @return array<string, mixed>
     */
    public function build(?CarbonInterface $from = null, ?CarbonInterface $to = null): array
    {
        $scope = fn ($q) => $q
            ->when($from, fn ($w) => $w->whereDate('r.review_date', '>=', $from->toDateString()))
            ->when($to, fn ($w) => $w->whereDate('r.review_date', '<=', $to->toDateString()));

        $totals = DB::table('reviews as r')->tap($scope)
            ->selectRaw('count(*) as total, avg(r.rating) as avg_rating, sum(case when r.review_date is null then 1 else 0 end) as undated')->first();

        $labeled = fn () => DB::table('labels as l')->join('reviews as r', 'r.id', '=', 'l.review_id')->tap($scope);

        $bySentiment = $labeled()->selectRaw('l.sentiment, count(*) as c')->groupBy('l.sentiment')->pluck('c', 'sentiment');
        $bySource = $labeled()->selectRaw('l.source, count(*) as c')->groupBy('l.source')->pluck('c', 'source');

        $sentiment = collect(array_keys(Label::SENTIMENTS))->mapWithKeys(fn ($s) => [$s => (int) ($bySentiment[$s] ?? 0)])->all();
        $labeledTotal = array_sum($sentiment);

        $aspects = $this->aspects->summary($from, $to)->filter(fn ($s) => $s->aspect->is_active)->values();
        $recommendations = $this->recommendations($aspects);
        $watch = $this->watch($aspects);

        return [
            'period' => ['from' => $from, 'to' => $to, 'label' => $this->periodLabel($from, $to)],
            'totals' => [
                'reviews' => (int) $totals->total,
                'labeled' => $labeledTotal,
                'avg_rating' => $totals->total ? round((float) $totals->avg_rating, 2) : null,
                'undated' => (int) $totals->undated,
            ],
            'sentiment' => $sentiment,
            'sources' => collect(array_keys(Label::SOURCES))->mapWithKeys(fn ($s) => [$s => (int) ($bySource[$s] ?? 0)])->all(),
            'trend' => $this->trend($labeled()),
            'aspects' => $aspects,
            'recommendations' => $recommendations,
            'watch' => $watch,
            'highlights' => $this->highlights($labeledTotal, $totals->total ? round((float) $totals->avg_rating, 2) : null, $sentiment, $aspects, $recommendations, $watch),
            'top_negative' => $this->topNegative($scope),
            'model' => ModelTraining::where('is_active', true)->first(),
        ];
    }

    /**
     * Kalimat sorotan otomatis untuk ringkasan eksekutif (dipakai di web, PDF, dan Excel).
     *
     * @param  array<string, int>  $sentiment
     * @param  list<array<string, mixed>>  $recommendations
     * @param  list<array<string, mixed>>  $watch
     * @return list<string>
     */
    private function highlights(int $labeled, ?float $avgRating, array $sentiment, $aspects, array $recommendations, array $watch): array
    {
        $fmt = fn (float $v) => number_format($v, 1, ',', '.');
        $join = fn (array $names) => count($names) > 1 ? implode(', ', array_slice($names, 0, -1)).' dan '.end($names) : ($names[0] ?? '');
        $lines = [];

        if ($labeled === 0) {
            return ['Belum ada ulasan berlabel pada periode ini, sehingga ringkasan sentimen dan rekomendasi belum dapat dibuat.'];
        }

        $pct = fn (string $k) => $fmt($sentiment[$k] / $labeled * 100);
        $lines[] = 'Dari '.number_format($labeled, 0, ',', '.').' ulasan berlabel, '.$pct('positive').'% bernada positif, '.$pct('neutral').'% netral, dan '.$pct('negative').'% negatif'
            .($avgRating !== null ? '; rata-rata rating '.number_format($avgRating, 2, ',', '.').' dari 5.' : '.');

        $eligible = $aspects->filter(fn ($s) => $s->labeled >= self::MIN_SAMPLE);
        if ($worst = $eligible->filter(fn ($s) => $s->negative > 0)->sortByDesc('pct_negative')->first()) {
            $lines[] = 'Aspek dengan proporsi ulasan negatif tertinggi adalah '.$worst->aspect->name.' ('.$fmt($worst->pct_negative).'% dari '.number_format($worst->labeled, 0, ',', '.').' ulasan berlabel yang menyebutnya).';
        }
        if ($best = $eligible->sortByDesc(fn ($s) => $s->positive / max(1, $s->labeled))->first()) {
            $lines[] = 'Aspek yang paling diapresiasi adalah '.$best->aspect->name.' ('.$fmt($best->positive / $best->labeled * 100).'% ulasan positif).';
        }

        $lines[] = match (true) {
            (bool) $recommendations => count($recommendations).' aspek melewati batas dan perlu mendapat perbaikan: '.$join(array_column($recommendations, 'aspect')).'.',
            (bool) $watch => 'Belum ada aspek yang melewati batas, tetapi '.$join(array_column($watch, 'aspect')).' perlu dipantau karena mendekati batas.',
            default => 'Tidak ada aspek yang melewati batas pada periode ini.',
        };

        return $lines;
    }

    /**
     * Aspek yang proporsi ulasan negatifnya melewati batas yang diatur admin.
     *
     * @return list<array{aspect: string, pct: float, threshold: int, negative: int, mentions: int, text: string}>
     */
    private function recommendations($aspects): array
    {
        return $aspects
            ->filter(fn ($s) => $s->labeled >= self::MIN_SAMPLE && $s->pct_negative !== null && $s->pct_negative >= $s->aspect->threshold)
            ->sortByDesc('pct_negative')
            ->map(fn ($s) => [
                'aspect' => $s->aspect->name,
                'pct' => $s->pct_negative,
                'threshold' => $s->aspect->threshold,
                'negative' => $s->negative,
                'mentions' => $s->mentions,
                'text' => $s->aspect->recommendation ?: 'Lakukan evaluasi dan perbaikan pada aspek '.mb_strtolower($s->aspect->name).'.',
            ])->values()->all();
    }

    /**
     * Aspek yang belum melewati batas tetapi sudah dekat (WATCH_MARGIN poin), agar temuan penting tidak hilang
     * hanya karena batasnya tidak terlampaui.
     *
     * @return list<array{aspect: string, pct: float, threshold: int, negative: int, mentions: int}>
     */
    private function watch($aspects): array
    {
        return $aspects
            ->filter(fn ($s) => $s->labeled >= self::MIN_SAMPLE && $s->pct_negative !== null
                && $s->pct_negative < $s->aspect->threshold && $s->pct_negative >= $s->aspect->threshold - self::WATCH_MARGIN)
            ->sortByDesc('pct_negative')
            ->map(fn ($s) => ['aspect' => $s->aspect->name, 'pct' => $s->pct_negative, 'threshold' => $s->aspect->threshold, 'negative' => $s->negative, 'mentions' => $s->mentions])
            ->values()->all();
    }

    /**
     * Tren sentimen per bulan (atau per tahun bila rentangnya panjang). Dikelompokkan di PHP agar
     * tidak bergantung pada fungsi tanggal milik database tertentu.
     *
     * @return array{granularity: string, rows: list<array{key: string, label: string, positive: int, neutral: int, negative: int}>}
     */
    private function trend($labeled): array
    {
        $rows = $labeled->whereNotNull('r.review_date')
            ->selectRaw('r.review_date as day, l.sentiment, count(*) as c')->groupBy('r.review_date', 'l.sentiment')->get();

        $months = $rows->map(fn ($r) => substr($r->day, 0, 7))->unique()->sort()->values();
        $span = $months->isEmpty() ? 0 : Carbon::createFromFormat('Y-m-d', $months->first().'-01')->diffInMonths(Carbon::createFromFormat('Y-m-d', $months->last().'-01'));
        $granularity = $span >= self::MAX_MONTHS ? 'year' : 'month';

        $grouped = [];
        foreach ($rows as $row) {
            $key = $granularity === 'year' ? substr($row->day, 0, 4) : substr($row->day, 0, 7);
            $grouped[$key] ??= ['positive' => 0, 'neutral' => 0, 'negative' => 0];
            $grouped[$key][$row->sentiment] += (int) $row->c;
        }
        ksort($grouped);

        return [
            'granularity' => $granularity,
            'rows' => collect($grouped)->map(fn ($counts, $key) => [
                'key' => (string) $key,
                'label' => $granularity === 'year' ? (string) $key : Carbon::createFromFormat('Y-m-d', $key.'-01')->translatedFormat('M Y'),
            ] + $counts)->values()->all(),
        ];
    }

    /** Beberapa ulasan negatif terbaru sebagai contoh keluhan. */
    private function topNegative(callable $scope, int $limit = 10)
    {
        return DB::table('reviews as r')->join('labels as l', 'l.review_id', '=', 'r.id')->tap($scope)
            ->where('l.sentiment', 'negative')
            ->orderByRaw('r.review_date is null')->orderByDesc('r.review_date')->orderByDesc('r.id')
            ->limit($limit)->get(['r.reviewer_name', 'r.rating', 'r.review_text', 'r.review_date']);
    }

    private function periodLabel(?CarbonInterface $from, ?CarbonInterface $to): string
    {
        return match (true) {
            $from && $to => $from->translatedFormat('d M Y').' – '.$to->translatedFormat('d M Y'),
            (bool) $from => 'Sejak '.$from->translatedFormat('d M Y'),
            (bool) $to => 'Sampai '.$to->translatedFormat('d M Y'),
            default => 'Seluruh periode',
        };
    }

    /** Hapus karakter di luar BMP (emoji) yang tidak bisa dirender oleh font PDF. */
    public static function pdfSafe(?string $text): string
    {
        return trim(preg_replace(['/[^\x{0000}-\x{FFFF}]/u', '/[\x{0000}-\x{0008}\x{000B}\x{000C}\x{000E}-\x{001F}]/u', '/\s+/u'], ['', '', ' '], (string) $text));
    }
}
