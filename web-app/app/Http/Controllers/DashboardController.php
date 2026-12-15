<?php

namespace App\Http\Controllers;

use App\Models\Aspect;
use App\Services\Dashboard\DashboardService;
use App\Services\Report\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const PERIODS = ['all' => 'Semua periode', '3' => '3 bulan terakhir', '6' => '6 bulan terakhir', '12' => '12 bulan terakhir', 'custom' => 'Rentang tanggal…'];

    public function index(Request $request, DashboardService $dashboard, ReportService $reports): View
    {
        $filters = $request->validate([
            'period' => ['nullable', Rule::in(array_keys(self::PERIODS))],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'aspect' => ['nullable', 'integer', Rule::exists('aspects', 'id')],
        ], [
            'to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        $period = $filters['period'] ?? 'all';
        [$from, $to] = $this->range($period, $filters, $reports);

        $report = $dashboard->build($from, $to, isset($filters['rating']) ? (int) $filters['rating'] : null, isset($filters['aspect']) ? (int) $filters['aspect'] : null);

        return view('dashboard', [
            'report' => $report,
            'periods' => self::PERIODS,
            'aspects' => Aspect::where('is_active', true)->orderBy('sort')->pluck('name', 'id')->all(),
            'filters' => [
                'period' => $period,
                'from' => $from?->toDateString(),
                'to' => $to?->toDateString(),
                'rating' => $filters['rating'] ?? '',
                'aspect' => $filters['aspect'] ?? '',
            ],
            'rangeLabel' => $this->rangeLabel($from, $to),
            'filtered' => $period !== 'all' || ! empty($filters['rating']) || ! empty($filters['aspect']),
            'payload' => [
                'distribution' => $report['sentiment'],
                'trend' => $report['trend'],
                'byRating' => $report['by_rating'],
            ],
        ]);
    }

    /**
     * "N bulan terakhir" dihitung dari tanggal ulasan terbaru di data (bukan dari hari ini), karena tanggal
     * ulasan hanyalah perkiraan dari teks relatif Google Maps terhadap tanggal pengambilan data.
     *
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    private function range(string $period, array $filters, ReportService $reports): array
    {
        if (in_array($period, ['3', '6', '12'], true)) {
            $latest = $reports->latestReviewDate();

            return [$latest->copy()->subMonths((int) $period)->addDay()->startOfDay(), $latest->copy()->endOfDay()];
        }

        if ($period === 'custom') {
            return [
                ! empty($filters['from']) ? Carbon::parse($filters['from'])->startOfDay() : null,
                ! empty($filters['to']) ? Carbon::parse($filters['to'])->endOfDay() : null,
            ];
        }

        return [null, null];
    }

    private function rangeLabel(?Carbon $from, ?Carbon $to): string
    {
        return match (true) {
            $from && $to => $from->translatedFormat('d M Y').' – '.$to->translatedFormat('d M Y'),
            (bool) $from => 'Sejak '.$from->translatedFormat('d M Y'),
            (bool) $to => 'Sampai '.$to->translatedFormat('d M Y'),
            default => 'Seluruh periode',
        };
    }
}
