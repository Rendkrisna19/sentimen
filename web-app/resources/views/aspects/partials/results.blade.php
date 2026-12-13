<div class="card overflow-hidden">
    @if ($reviews->isEmpty())
        <x-ui.empty-state icon="reviews" title="Tidak ada ulasan yang cocok">Ubah filter atau kata pencarian.</x-ui.empty-state>
    @else
        <ul class="divide-y divide-line">
            @foreach ($reviews as $review)
                <li class="flex flex-col gap-3 px-6 py-5 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <p class="text-[13px] font-semibold text-ink">{{ $review->reviewer_name }}</p>
                            <x-ui.rating :value="$review->rating" />
                        </div>
                        <p class="mt-1.5 line-clamp-4 max-w-3xl whitespace-pre-line text-sm leading-relaxed text-ink/90">{{ \App\Services\Aspect\AspectMatcher::highlight($review->review_text, $aspect->keywords) }}</p>
                    </div>
                    <div class="shrink-0"><x-ui.sentiment-badge :sentiment="$review->label_sentiment" /></div>
                </li>
            @endforeach
        </ul>
    @endif
    <div class="border-t border-line px-5 py-4"><x-ui.pagination :paginator="$reviews" /></div>
</div>
