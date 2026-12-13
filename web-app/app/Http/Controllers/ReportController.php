<?php

namespace App\Http\Controllers;

use App\Exports\ReportExport;
use App\Services\Report\PdfReport;
use App\Services\Report\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(Request $request): View
    {
        [$from, $to] = $this->period($request);

        return view('reports.index', [
            'report' => $this->reports->build($from, $to),
            'from' => $from?->toDateString(),
            'to' => $to?->toDateString(),
            'presets' => $this->presets(),
        ]);
    }

    public function pdf(Request $request): Response
    {
        [$from, $to] = $this->period($request);

        $pdf = app(PdfReport::class)->make([
            'report' => $this->reports->build($from, $to),
            'notes' => $this->notes($request),
            'author' => $request->user()->name,
            'generatedAt' => now(),
        ]);

        return $pdf->download($this->filename('pdf'));
    }

    public function excel(Request $request): BinaryFileResponse
    {
        [$from, $to] = $this->period($request);

        return Excel::download(
            new ReportExport($this->reports->build($from, $to), $this->reports->reviews($from, $to), $this->notes($request), $request->user()->name),
            $this->filename('xlsx'),
        );
    }

    /** @return array{0: ?Carbon, 1: ?Carbon} */
    private function period(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ], [
            'from.date' => 'Tanggal awal tidak valid.',
            'to.date' => 'Tanggal akhir tidak valid.',
            'to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        return [
            ! empty($data['from']) ? Carbon::parse($data['from'])->startOfDay() : null,
            ! empty($data['to']) ? Carbon::parse($data['to'])->endOfDay() : null,
        ];
    }

    private function notes(Request $request): ?string
    {
        $notes = $request->validate(['notes' => ['nullable', 'string', 'max:1000']], ['notes.max' => 'Catatan maksimal 1000 karakter.'])['notes'] ?? null;

        return $notes !== null && trim($notes) !== '' ? trim($notes) : null;
    }

    /** Pilihan cepat "N bulan terakhir", dihitung dari tanggal ulasan terbaru di data. */
    private function presets(): array
    {
        $latest = $this->reports->latestReviewDate();

        return collect([3, 6, 12])->map(fn (int $months) => [
            'label' => $months.' bulan terakhir',
            'query' => ['from' => $latest->copy()->subMonths($months)->addDay()->toDateString(), 'to' => $latest->toDateString()],
        ])->push(['label' => 'Semua', 'query' => []])->all();
    }

    private function filename(string $extension): string
    {
        return 'laporan-sentimen-'.now()->format('Ymd-His').'.'.$extension;
    }
}
