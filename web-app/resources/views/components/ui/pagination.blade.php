@props(['paginator'])

@php
    /** @var \Illuminate\Pagination\LengthAwarePaginator $paginator */
    $current = $paginator->currentPage();
    $last = $paginator->lastPage();
    $window = collect(range(max(1, $current - 2), min($last, $current + 2)));
    $pages = collect([1, $last])->merge($window)->unique()->sort()->values();
    $btn = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg px-2.5 text-sm font-medium transition';
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-between gap-3 sm:flex-row']) }}>
    <p class="text-sm text-muted">
        @if ($paginator->total())
            Menampilkan <span class="font-semibold text-ink">{{ number_format($paginator->firstItem(), 0, ',', '.') }}–{{ number_format($paginator->lastItem(), 0, ',', '.') }}</span>
            dari <span class="font-semibold text-ink">{{ number_format($paginator->total(), 0, ',', '.') }}</span> data
        @else
            Tidak ada data
        @endif
    </p>

    @if ($last > 1)
        <nav class="flex items-center gap-1" aria-label="Navigasi halaman">
            @if ($paginator->onFirstPage())
                <span class="{{ $btn }} cursor-not-allowed text-muted/40" aria-hidden="true">‹</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" data-live-link class="{{ $btn }} text-muted hover:bg-surface-2 hover:text-ink" aria-label="Sebelumnya">‹</a>
            @endif

            @foreach ($pages as $i => $page)
                @if ($i > 0 && $page - $pages[$i - 1] > 1)
                    <span class="{{ $btn }} text-muted">…</span>
                @endif
                @if ($page === $current)
                    <span class="{{ $btn }} bg-brand-600 text-white shadow-brand" aria-current="page">{{ $page }}</span>
                @else
                    <a href="{{ $paginator->url($page) }}" data-live-link class="{{ $btn }} text-ink hover:bg-surface-2">{{ $page }}</a>
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" data-live-link class="{{ $btn }} text-muted hover:bg-surface-2 hover:text-ink" aria-label="Berikutnya">›</a>
            @else
                <span class="{{ $btn }} cursor-not-allowed text-muted/40" aria-hidden="true">›</span>
            @endif
        </nav>
    @endif
</div>
