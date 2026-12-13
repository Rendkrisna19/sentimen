<div class="card overflow-hidden">
    @if ($rows->isEmpty())
        <x-ui.empty-state icon="preprocess" title="{{ ($filters['q'] ?? null) ? 'Tidak ada hasil yang cocok' : 'Belum ada hasil preprocessing' }}">
            @if ($filters['q'] ?? null)
                Coba kata kunci lain atau reset pencarian.
            @else
                Tekan <strong>Proses Ulasan Baru</strong> pada panel di atas untuk memulai.
            @endif
        </x-ui.empty-state>
    @else
        <div class="thin-scroll overflow-x-auto">
            <table class="w-full min-w-[1700px] border-separate border-spacing-0 text-left text-sm">
                <thead class="text-xs font-semibold uppercase tracking-wider text-muted">
                    <tr>
                        <th class="w-14 border-b border-line bg-surface-2 px-5 py-3.5">No</th>
                        <th class="sticky left-0 z-10 w-[280px] min-w-[280px] border-b border-r border-line bg-surface-2 px-3 py-3.5">Ulasan Asli</th>
                        @foreach ($stages as $label)
                            <th class="min-w-[230px] border-b border-line bg-surface-2 px-3 py-3.5">
                                <span class="mr-1.5 inline-flex h-5 w-5 items-center justify-center rounded-full bg-brand-50 text-[11px] text-brand-700 dark:bg-brand-600/15 dark:text-brand-300">{{ $loop->iteration }}</span>{{ $label }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="group align-top">
                            <td class="border-b border-line px-5 py-4 text-muted group-last:border-0">{{ $rows->firstItem() + $loop->index }}</td>
                            <td class="sticky left-0 z-10 border-b border-r border-line bg-surface px-3 py-4 group-last:border-b-0">
                                <p class="line-clamp-4 whitespace-pre-line text-ink" title="{{ Str::limit($row->original, 500) }}">{{ $row->original }}</p>
                            </td>
                            @foreach ($stages as $key => $label)
                                @php
                                    $value = $row->{$key};
                                    $text = is_array($value) ? implode('  |  ', $value) : $value;
                                @endphp
                                <td class="border-b border-line px-3 py-4 group-last:border-b-0">
                                    <p @class([
                                        'line-clamp-4 break-words text-[13px] leading-relaxed',
                                        'text-ink/90' => $key !== 'stemming',
                                        'font-medium text-brand-700 dark:text-brand-300' => $key === 'stemming',
                                    ]) title="{{ Str::limit($text, 500) }}">{{ $text !== '' ? $text : '—' }}</p>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="border-t border-line px-5 py-4">
        <x-ui.pagination :paginator="$rows" />
    </div>
</div>
