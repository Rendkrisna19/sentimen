<?php

namespace App\Http\Controllers;

use App\Http\Requests\AspectRequest;
use App\Models\Aspect;
use App\Models\Label;
use App\Models\Review;
use App\Services\Aspect\AspectService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AspectController extends Controller
{
    public function index(AspectService $service): View
    {
        $summary = $service->summary();

        return view('aspects.index', [
            'summary' => $summary,
            'stats' => $service->stats(),
            'worst' => $service->mostProblematic($summary),
            'chart' => $summary->filter(fn ($s) => $s->mentions > 0 && $s->aspect->is_active)->map(fn ($s) => [
                'name' => $s->aspect->name, 'positive' => $s->positive, 'neutral' => $s->neutral, 'negative' => $s->negative,
            ])->values(),
        ]);
    }

    public function show(Request $request, Aspect $aspect, AspectService $service): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'sentiment' => ['nullable', Rule::in([...array_keys(Label::SENTIMENTS), 'unlabeled'])],
        ]);

        $reviews = Review::query()
            ->join('review_aspect as ra', 'ra.review_id', '=', 'reviews.id')
            ->leftJoin('labels as l', 'l.review_id', '=', 'reviews.id')
            ->where('ra.aspect_id', $aspect->id)
            ->select('reviews.id', 'reviews.reviewer_name', 'reviews.rating', 'reviews.review_text', 'l.sentiment as label_sentiment')
            ->when($filters['q'] ?? null, fn (Builder $q, $term) => $q->where('reviews.review_text', 'like', "%{$term}%"))
            ->when($filters['sentiment'] ?? null, fn (Builder $q, $s) => $s === 'unlabeled' ? $q->whereNull('l.id') : $q->where('l.sentiment', $s))
            ->orderBy('reviews.rating')->orderBy('reviews.id')   // keluhan (bintang rendah) tampil lebih dulu
            ->paginate(10)->withQueryString();

        $data = ['aspect' => $aspect, 'reviews' => $reviews, 'filters' => $filters];

        if ($request->header('X-Partial') === 'results') {
            return view('aspects.partials.results', $data);
        }

        return view('aspects.show', $data + ['row' => $service->summary()->firstWhere('aspect.id', $aspect->id)]);
    }

    public function create(): View
    {
        return view('aspects.create', ['aspect' => new Aspect(['threshold' => 60, 'is_active' => true, 'keywords' => []])]);
    }

    public function store(AspectRequest $request): RedirectResponse
    {
        Aspect::create($request->aspectData() + ['sort' => (int) Aspect::max('sort') + 1]);

        return redirect()->route('aspects.index')->with('toast', ['type' => 'success', 'message' => 'Aspek ditambahkan. Jalankan analisis agar ulasan dikelompokkan.']);
    }

    public function edit(Aspect $aspect): View
    {
        return view('aspects.edit', compact('aspect'));
    }

    public function update(AspectRequest $request, Aspect $aspect): RedirectResponse
    {
        $data = $request->aspectData();
        $changed = $data['keywords'] !== $aspect->keywords || ($data['is_active'] && ! $aspect->is_active);

        // Kata kunci berubah: hasil lama tidak berlaku lagi sampai analisis dijalankan ulang.
        $aspect->update($data + ($changed ? ['analyzed_at' => null] : []));

        return redirect()->route('aspects.index')->with('toast', [
            'type' => 'success',
            'message' => $changed ? 'Aspek diperbarui. Jalankan analisis ulang agar hasilnya mengikuti kata kunci baru.' : 'Aspek diperbarui.',
        ]);
    }

    public function destroy(Aspect $aspect): RedirectResponse
    {
        $aspect->delete();

        return redirect()->route('aspects.index')->with('toast', ['type' => 'success', 'message' => 'Aspek dihapus.']);
    }

    public function run(AspectService $service): RedirectResponse
    {
        $result = $service->analyze();

        if ($result['reviews'] === 0) {
            return back()->with('toast', ['type' => 'info', 'message' => 'Belum ada ulasan yang dipreprocessing. Jalankan Preprocessing terlebih dahulu.']);
        }

        return redirect()->route('aspects.index')->with('toast', [
            'type' => 'success',
            'message' => number_format($result['matched'], 0, ',', '.').' dari '.number_format($result['reviews'], 0, ',', '.').' ulasan terkelompok ke aspek ('.$result['seconds'].' detik).',
        ]);
    }
}
