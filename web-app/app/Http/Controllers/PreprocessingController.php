<?php

namespace App\Http\Controllers;

use App\Models\PreprocessedReview;
use App\Models\Review;
use App\Services\Dictionary\DictionaryService;
use App\Services\Ml\MlClient;
use App\Services\Ml\MlServiceException;
use App\Services\Preprocessing\PreprocessingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PreprocessingController extends Controller
{
    private const PER_PAGE = [10, 15, 25, 50];

    public function index(Request $request, DictionaryService $dictionary): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'in:'.implode(',', self::PER_PAGE)],
        ]);

        $rows = PreprocessedReview::query()
            ->join('reviews', 'reviews.id', '=', 'preprocessed_reviews.review_id')
            ->select('preprocessed_reviews.*', 'reviews.review_text as original', 'reviews.reviewer_name')
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('reviews.review_text', 'like', "%{$term}%")
                ->orWhere('preprocessed_reviews.stemming', 'like', "%{$term}%")))
            ->orderBy('preprocessed_reviews.review_id')
            ->paginate((int) ($filters['per_page'] ?? 10))
            ->withQueryString();

        $data = ['rows' => $rows, 'filters' => $filters, 'stages' => PreprocessingService::STAGES];

        if ($request->header('X-Partial') === 'results') {
            return view('preprocessing.partials.results', $data);
        }

        $total = Review::count();
        $done = PreprocessedReview::count();

        return view('preprocessing.index', $data + [
            'dictionaryStale' => $dictionary->isStale(),
            'stats' => [
                'total' => $total,
                'done' => $done,
                'pending' => max(0, $total - $done),
                'last_run' => PreprocessedReview::max('updated_at'),
            ],
        ]);
    }

    /** Status layanan ML, dipanggil lewat AJAX supaya halaman tidak menunggu bila layanan mati. */
    public function status(MlClient $ml): JsonResponse
    {
        return response()->json($ml->health());
    }

    /** Proses satu batch; browser memanggil berulang sampai "remaining" = 0. */
    public function run(Request $request, PreprocessingService $service): JsonResponse
    {
        $data = $request->validate([
            'after_id' => ['required', 'integer', 'min:0'],
            'reprocess' => ['required', 'boolean'],
        ]);

        try {
            return response()->json($service->processBatch((int) $data['after_id'], (bool) $data['reprocess']));
        } catch (MlServiceException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }
    }

    /** Pratinjau tahapan untuk satu kalimat, tanpa menyimpan apa pun. */
    public function preview(Request $request, PreprocessingService $service): JsonResponse
    {
        $data = $request->validate(['text' => ['required', 'string', 'max:2000']], [
            'text.required' => 'Tulis kalimat ulasan terlebih dahulu.',
            'text.max' => 'Teks maksimal 2000 karakter.',
        ]);

        try {
            return response()->json($service->preview($data['text']));
        } catch (MlServiceException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }
    }

    public function destroy(PreprocessingService $service): RedirectResponse
    {
        $count = $service->clear();

        return redirect()->route('preprocessing.index')->with('toast', [
            'type' => 'success',
            'message' => number_format($count, 0, ',', '.').' hasil preprocessing dihapus.',
        ]);
    }
}
