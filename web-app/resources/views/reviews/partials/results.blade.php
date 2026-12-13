{{-- Bagian tabel + pagination. Dirender penuh saat load pertama, dan sendirian saat permintaan AJAX. --}}
<div class="card overflow-hidden">
    @if ($reviews->isEmpty())
        <x-ui.empty-state title="{{ array_filter($filters) ? 'Tidak ada ulasan yang cocok' : 'Belum ada data ulasan' }}">
            @if (array_filter($filters))
                Coba ubah kata kunci atau reset filter untuk melihat data lainnya.
            @else
                Impor file CSV atau Excel hasil pengumpulan ulasan, atau tambahkan ulasan secara manual.
            @endif
            <x-slot name="actions">
                @if (array_filter($filters))
                    <x-ui.button variant="secondary" :href="route('reviews.index')" data-live-link icon="reset">Reset Filter</x-ui.button>
                @else
                    <x-ui.button icon="upload" @click="$dispatch('open-import')">Impor Data</x-ui.button>
                @endif
            </x-slot>
        </x-ui.empty-state>
    @else
        <div class="thin-scroll overflow-x-auto">
            <table class="w-full min-w-[820px] text-left text-sm">
                <thead class="border-b border-line bg-surface-2 text-xs font-semibold uppercase tracking-wider text-muted">
                    <tr>
                        <th class="w-14 px-5 py-3.5">No</th>
                        <th class="px-3 py-3.5"><x-ui.sort-link column="reviewer_name" label="Pengulas" :sort="$sort" :dir="$dir" /></th>
                        <th class="w-32 px-3 py-3.5"><x-ui.sort-link column="rating" label="Rating" :sort="$sort" :dir="$dir" /></th>
                        <th class="px-3 py-3.5">Ulasan</th>
                        <th class="w-36 px-3 py-3.5"><x-ui.sort-link column="review_date" label="Tanggal" :sort="$sort" :dir="$dir" /></th>
                        <th class="w-32 px-3 py-3.5">Sentimen</th>
                        <th class="w-24 px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($reviews as $review)
                        <tr class="align-top transition hover:bg-surface-2/60">
                            <td class="px-5 py-4 text-muted">{{ $reviews->firstItem() + $loop->index }}</td>
                            <td class="px-3 py-4">
                                <p class="font-semibold text-ink">{{ $review->reviewer_name }}</p>
                                @if ($review->source === 'manual')
                                    <span class="mt-1 inline-block rounded bg-accent-50 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-accent-700 dark:bg-accent-500/15 dark:text-accent-300">Manual</span>
                                @endif
                            </td>
                            <td class="px-3 py-4">
                                <x-ui.rating :value="$review->rating" />
                            </td>
                            <td class="px-3 py-4">
                                <p class="line-clamp-3 max-w-xl whitespace-pre-line text-ink/90" title="{{ Str::limit($review->review_text, 400) }}">{{ $review->review_text }}</p>
                            </td>
                            <td class="whitespace-nowrap px-3 py-4 text-muted">
                                @if ($review->review_date)
                                    {{ $review->review_date->translatedFormat('d M Y') }}
                                    @if ($review->date_text)
                                        <span class="block text-xs text-muted/80" title="Perkiraan dari teks asli">≈ {{ $review->date_text }}</span>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-3 py-4"><x-ui.sentiment-badge :sentiment="$review->label?->sentiment" /></td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('reviews.edit', $review) }}" class="icon-btn" title="Ubah" aria-label="Ubah ulasan"><x-icon name="pencil" class="h-[18px] w-[18px]" /></a>
                                    <button type="button" class="icon-btn icon-btn-danger" title="Hapus" aria-label="Hapus ulasan"
                                            data-delete="{{ route('reviews.destroy', $review) }}" data-name="{{ $review->reviewer_name }}"><x-icon name="trash" class="h-[18px] w-[18px]" /></button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="flex flex-col gap-3 border-t border-line px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
        <x-ui.pagination :paginator="$reviews" class="flex-1" />
    </div>
</div>
