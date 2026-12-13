<div class="card overflow-hidden">
    @if ($rows->isEmpty())
        <x-ui.empty-state icon="dictionary" title="{{ $q !== '' ? 'Tidak ada kata yang cocok' : 'Kamus masih kosong' }}">
            {{ $q !== '' ? 'Coba kata kunci lain.' : 'Tambahkan kata menggunakan formulir di atas.' }}
        </x-ui.empty-state>
    @else
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line bg-surface-2 text-xs font-semibold uppercase tracking-wider text-muted">
                <tr>
                    <th class="w-14 px-5 py-3.5">No</th>
                    <th class="px-3 py-3.5">{{ $tab === 'stopwords' ? 'Stopword' : 'Kata tidak baku' }}</th>
                    @if ($tab === 'normalization')<th class="px-3 py-3.5">Diubah menjadi</th>@endif
                    <th class="w-40 px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($rows as $row)
                    <tr class="transition hover:bg-surface-2/60"
                        x-data="dictRow({ url: '{{ route('dictionary.update', [$tab, $row->id]) }}', word: @js($row->word), replacement: @js($row->replacement ?? null) })">
                        <td class="px-5 py-3 align-middle text-muted">{{ $rows->firstItem() + $loop->index }}</td>
                        <td class="px-3 py-3 align-middle">
                            <span x-show="!editing" class="font-semibold text-ink" x-text="word"></span>
                            <input x-cloak x-show="editing" x-model="form.word" @keydown.enter.prevent="save()" @keydown.escape="cancel()" type="text" class="w-full max-w-xs rounded-lg border-0 bg-surface px-3 py-1.5 text-sm text-ink shadow-sm ring-1 ring-line focus:ring-2 focus:ring-brand-500 dark:bg-surface-2">
                        </td>
                        @if ($tab === 'normalization')
                            <td class="px-3 py-3 align-middle">
                                <span x-show="!editing" class="text-ink" x-text="replacement"></span>
                                <input x-cloak x-show="editing" x-model="form.replacement" @keydown.enter.prevent="save()" @keydown.escape="cancel()" type="text" class="w-full max-w-xs rounded-lg border-0 bg-surface px-3 py-1.5 text-sm text-ink shadow-sm ring-1 ring-line focus:ring-2 focus:ring-brand-500 dark:bg-surface-2">
                            </td>
                        @endif
                        <td class="px-5 py-3 align-middle">
                            <div class="flex items-center justify-end gap-1">
                                <p x-cloak x-show="error" x-text="error" class="mr-2 max-w-[220px] text-right text-[12px] leading-tight text-negative-strong dark:text-negative"></p>
                                <template x-if="!editing">
                                    <div class="flex gap-1">
                                        <button type="button" class="icon-btn" title="Ubah" aria-label="Ubah" @click="start()"><x-icon name="pencil" class="h-[18px] w-[18px]" /></button>
                                        <button type="button" class="icon-btn icon-btn-danger" title="Hapus" aria-label="Hapus"
                                                data-delete="{{ route('dictionary.destroy', [$tab, $row->id]) }}" data-name="{{ $row->word }}"><x-icon name="trash" class="h-[18px] w-[18px]" /></button>
                                    </div>
                                </template>
                                <template x-if="editing">
                                    <div class="flex gap-1">
                                        <x-ui.button size="sm" @click="save()" x-bind:disabled="saving">Simpan</x-ui.button>
                                        <x-ui.button variant="secondary" size="sm" @click="cancel()">Batal</x-ui.button>
                                    </div>
                                </template>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="border-t border-line px-5 py-4"><x-ui.pagination :paginator="$rows" /></div>
</div>
