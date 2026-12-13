<?php

namespace App\Http\Controllers;

use App\Models\Label;
use App\Models\Review;
use App\Services\Labeling\LabelingService;
use App\Services\Ml\MlServiceException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LabelingController extends Controller
{
    private const PER_PAGE = [10, 15, 25, 50];

    public function index(Request $request, LabelingService $labeling): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'sentiment' => ['nullable', Rule::in([...array_keys(Label::SENTIMENTS), 'unlabeled'])],
            'source' => ['nullable', Rule::in(array_keys(Label::SOURCES))],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'mismatch' => ['nullable', 'boolean'],
            'per_page' => ['nullable', Rule::in(self::PER_PAGE)],
        ]);

        $reviews = Review::query()
            ->leftJoin('labels', 'labels.review_id', '=', 'reviews.id')
            ->select('reviews.id', 'reviews.reviewer_name', 'reviews.rating', 'reviews.review_text', 'reviews.review_date',
                'labels.sentiment as label_sentiment', 'labels.source as label_source', 'labels.score as label_score')
            ->when($filters['q'] ?? null, fn (Builder $q, $term) => $q->where(fn ($w) => $w
                ->where('reviews.review_text', 'like', "%{$term}%")
                ->orWhere('reviews.reviewer_name', 'like', "%{$term}%")))
            ->when($filters['rating'] ?? null, fn (Builder $q, $r) => $q->where('reviews.rating', (int) $r))
            ->when($filters['sentiment'] ?? null, fn (Builder $q, $s) => $s === 'unlabeled'
                ? $q->whereNull('labels.id')
                : $q->where('labels.sentiment', $s))
            ->when($filters['source'] ?? null, fn (Builder $q, $s) => $q->where('labels.source', $s))
            ->when($filters['mismatch'] ?? false, fn (Builder $q) => $this->onlyMismatches($q))
            ->orderBy('reviews.id')
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString();

        $data = ['reviews' => $reviews, 'filters' => $filters];

        if ($request->header('X-Partial') === 'results') {
            return view('labeling.partials.results', $data);
        }

        return view('labeling.index', $data + ['stats' => $labeling->stats()]);
    }

    /** Label otomatis yang tidak sesuai dengan rating bintang: kandidat untuk diperiksa manual. */
    private function onlyMismatches(Builder $query): Builder
    {
        return $query->whereNotNull('labels.id')->where(fn ($w) => $w
            ->where(fn ($a) => $a->where('reviews.rating', '>=', 4)->where('labels.sentiment', '!=', 'positive'))
            ->orWhere(fn ($a) => $a->where('reviews.rating', '<=', 2)->where('labels.sentiment', '!=', 'negative'))
            ->orWhere(fn ($a) => $a->where('reviews.rating', 3)->where('labels.sentiment', '!=', 'neutral')));
    }

    /** Satu batch pelabelan otomatis; browser memanggil berulang sampai "remaining" = 0. */
    public function auto(Request $request, LabelingService $labeling): JsonResponse
    {
        $data = $request->validate([
            'method' => ['required', Rule::in(['rating', 'lexicon'])],
            'scope' => ['required', Rule::in(['pending', 'all'])],
            'after_id' => ['required', 'integer', 'min:0'],
        ]);

        try {
            return response()->json($labeling->auto($data['method'], $data['scope'], (int) $data['after_id']));
        } catch (MlServiceException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }
    }

    public function update(Request $request, Review $review, LabelingService $labeling): JsonResponse
    {
        $data = $request->validate(['sentiment' => ['required', Rule::in(array_keys(Label::SENTIMENTS))]]);

        $label = $labeling->setManual($review, $data['sentiment'], $request->user());

        return response()->json(['sentiment' => $label->sentiment, 'source' => $label->source]);
    }

    public function destroy(Review $review): JsonResponse
    {
        Label::where('review_id', $review->id)->delete();

        return response()->json(['deleted' => true]);
    }

    public function clear(Request $request, LabelingService $labeling): RedirectResponse
    {
        $scope = $request->validate(['scope' => ['required', Rule::in(['auto', 'all'])]])['scope'];
        $count = $labeling->clear($scope);

        return redirect()->route('labeling.index')->with('toast', [
            'type' => 'success',
            'message' => number_format($count, 0, ',', '.').($scope === 'auto' ? ' label otomatis dihapus (label manual tetap aman).' : ' label dihapus.'),
        ]);
    }
}
