<div class="card overflow-hidden">
    @if ($reviews->isEmpty())
        <x-ui.empty-state icon="label" title="{{ array_filter($filters) ? 'Tidak ada ulasan yang cocok' : 'Belum ada data ulasan' }}">
            {{ array_filter($filters) ? 'Coba ubah filter atau reset pencarian.' : 'Impor data ulasan terlebih dahulu pada menu Data Ulasan.' }}
        </x-ui.empty-state>
    @else
        <div class="thin-scroll overflow-x-auto">
            <table class="w-full min-w-[920px] text-left text-sm">
                <thead class="border-b border-line bg-surface-2 text-xs font-semibold uppercase tracking-wider text-muted">
                    <tr>
                        <th class="w-14 px-5 py-3.5">No</th>
                        <th class="px-3 py-3.5">Ulasan</th>
                        <th class="w-28 px-3 py-3.5">Rating</th>
                        <th class="w-[260px] px-3 py-3.5">Label</th>
                        <th class="w-32 px-3 py-3.5">Sumber</th>
                        <th class="w-14 px-3 py-3.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($reviews as $review)
                        <tr class="align-top transition hover:bg-surface-2/60"
                            x-data="labelRow({ url: '{{ route('labeling.update', $review->id) }}', sentiment: @js($review->label_sentiment), source: @js($review->label_source), score: @js($review->label_score) })">
                            <td class="px-5 py-4 text-muted">{{ $reviews->firstItem() + $loop->index }}</td>
                            <td class="px-3 py-4">
                                <p class="text-[13px] font-semibold text-ink">{{ $review->reviewer_name }}</p>
                                <p class="mt-0.5 line-clamp-3 max-w-xl whitespace-pre-line text-ink/90" title="{{ Str::limit($review->review_text, 400) }}">{{ $review->review_text }}</p>
                            </td>
                            <td class="px-3 py-4"><x-ui.rating :value="$review->rating" /></td>
                            <td class="px-3 py-4">
                                <div class="inline-flex gap-1 rounded-xl bg-surface-2 p-1 ring-1 ring-line" role="group" aria-label="Pilih label">
                                    @foreach (['positive' => ['Positif', 'bg-positive'], 'neutral' => ['Netral', 'bg-neutral'], 'negative' => ['Negatif', 'bg-negative']] as $key => [$text, $bg])
                                        <button type="button" @click="set('{{ $key }}')" :disabled="busy"
                                                :class="sentiment === '{{ $key }}' ? '{{ $bg }} text-white shadow-sm' : 'text-muted hover:bg-surface hover:text-ink'"
                                                class="rounded-lg px-3 py-1.5 text-xs font-semibold transition disabled:opacity-60">{{ $text }}</button>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-3 py-4">
                                <span x-show="source" x-cloak class="badge whitespace-nowrap"
                                      :class="{ 'bg-brand-50 text-brand-700 dark:bg-brand-600/15 dark:text-brand-300': source === 'lexicon', 'bg-neutral-soft text-neutral-strong dark:bg-neutral/15 dark:text-neutral': source === 'rating', 'bg-accent-50 text-accent-700 dark:bg-accent-500/15 dark:text-accent-300': source === 'manual' }"
                                      :title="score !== null ? 'Skor leksikon: ' + score : ''"
                                      x-text="{ lexicon: 'Leksikon', rating: 'Rating', manual: 'Manual' }[source]"></span>
                                <span x-show="!source" x-cloak class="text-xs text-muted">Belum dilabel</span>
                            </td>
                            <td class="px-3 py-4">
                                <button type="button" x-show="source" x-cloak @click="clear()" :disabled="busy" class="icon-btn icon-btn-danger" title="Hapus label" aria-label="Hapus label"><x-icon name="x" class="h-4 w-4" /></button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="border-t border-line px-5 py-4">
        <x-ui.pagination :paginator="$reviews" />
    </div>
</div>
