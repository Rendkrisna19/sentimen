<?php

namespace App\Http\Controllers;

use App\Http\Requests\Reviews\ImportReviewsRequest;
use App\Http\Requests\Reviews\ReviewRequest;
use App\Models\Label;
use App\Models\Review;
use App\Services\ReviewImport\ReviewImporter;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReviewController extends Controller
{
    private const SORTABLE = ['review_date', 'rating', 'reviewer_name', 'created_at'];

    private const PER_PAGE = [10, 15, 25, 50, 100];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'sentiment' => ['nullable', 'in:positive,neutral,negative,unlabeled'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'sort' => ['nullable', 'in:'.implode(',', self::SORTABLE)],
            'dir' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'in:'.implode(',', self::PER_PAGE)],
        ]);

        $sort = $filters['sort'] ?? 'review_date';
        $dir = $filters['dir'] ?? 'desc';

        $reviews = Review::query()
            ->select(['id', 'reviewer_name', 'reviewer_url', 'rating', 'review_text', 'review_date', 'date_text', 'is_edited', 'source'])
            ->with('label:id,review_id,sentiment,source')
            ->filter($filters)
            ->orderBy($sort, $dir)
            ->orderBy('id', $dir)
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString();

        $data = compact('reviews', 'filters', 'sort', 'dir') + ['perPageOptions' => self::PER_PAGE];

        // Permintaan AJAX dari tabel hanya butuh potongan hasil, bukan seluruh halaman.
        if ($request->header('X-Partial') === 'results') {
            return view('reviews.partials.results', $data);
        }

        return view('reviews.index', $data + ['stats' => $this->stats()]);
    }

    public function create(): View
    {
        return view('reviews.create', ['review' => new Review(['rating' => 5])]);
    }

    public function store(ReviewRequest $request): RedirectResponse
    {
        Review::create($request->validated() + ['source' => 'manual']);

        return redirect()->route('reviews.index')->with('toast', ['type' => 'success', 'message' => 'Ulasan berhasil ditambahkan.']);
    }

    public function edit(Review $review): View
    {
        return view('reviews.edit', compact('review'));
    }

    public function update(ReviewRequest $request, Review $review): RedirectResponse
    {
        $review->update($request->validated());

        return redirect()->route('reviews.index')->with('toast', ['type' => 'success', 'message' => 'Ulasan berhasil diperbarui.']);
    }

    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        return back()->with('toast', ['type' => 'success', 'message' => 'Ulasan berhasil dihapus.']);
    }

    public function destroyAll(): RedirectResponse
    {
        $count = Review::count();
        DB::transaction(fn () => Review::query()->delete());

        return redirect()->route('reviews.index')->with('toast', [
            'type' => 'success',
            'message' => number_format($count, 0, ',', '.').' ulasan berhasil dihapus.',
        ]);
    }

    public function import(ImportReviewsRequest $request, ReviewImporter $importer): RedirectResponse
    {
        $file = $request->file('file');

        try {
            $result = $importer->import(
                $file->getRealPath(),
                strtolower($file->getClientOriginalExtension()),
                CarbonImmutable::parse($request->validated('collected_at')),
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()], 'import');
        }

        return redirect()->route('reviews.index')
            ->with('import_result', $result->toArray() + ['file' => $file->getClientOriginalName()])
            ->with('toast', [
                'type' => $result->inserted > 0 ? 'success' : 'info',
                'message' => number_format($result->inserted, 0, ',', '.').' ulasan baru berhasil diimpor.',
            ]);
    }

    /**
     * Ringkasan untuk kartu statistik, dihitung dengan dua query agregat.
     */
    private function stats(): array
    {
        $agg = Review::query()
            ->selectRaw('COUNT(*) as total, AVG(rating) as avg_rating, MAX(created_at) as last_import')
            ->first();

        $labeled = Label::count();

        return [
            'total' => (int) $agg->total,
            'avg_rating' => $agg->avg_rating ? round((float) $agg->avg_rating, 2) : null,
            'unlabeled' => max(0, (int) $agg->total - $labeled),
            'last_import' => $agg->last_import ? CarbonImmutable::parse($agg->last_import) : null,
        ];
    }
}
