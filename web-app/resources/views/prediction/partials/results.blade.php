<div class="card overflow-hidden">
    @if ($rows->isEmpty())
        <x-ui.empty-state icon="predict" title="Tidak ada hasil yang cocok">Ubah filter atau kata pencarian.</x-ui.empty-state>
    @else
        <div class="thin-scroll overflow-x-auto">
            <table class="w-full min-w-[860px] text-left text-sm">
                <thead class="border-b border-line bg-surface-2 text-xs font-semibold uppercase tracking-wider text-muted">
                    <tr>
                        <th class="w-14 px-5 py-3.5">No</th>
                        <th class="px-3 py-3.5">Ulasan</th>
                        <th class="w-40 px-3 py-3.5">Prediksi</th>
                        <th class="w-44 px-3 py-3.5">Keyakinan</th>
                        <th class="w-56 px-3 py-3.5">Probabilitas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($rows as $row)
                        <tr class="align-top transition hover:bg-surface-2/60">
                            <td class="px-5 py-4 text-muted">{{ $rows->firstItem() + $loop->index }}</td>
                            <td class="px-3 py-4"><p class="line-clamp-3 max-w-xl whitespace-pre-line text-ink/90" title="{{ Str::limit($row->text, 400) }}">{{ $row->text }}</p></td>
                            <td class="px-3 py-4">
                                @if ($row->sentiment)<x-ui.sentiment-badge :sentiment="$row->sentiment" />
                                @else<span class="badge whitespace-nowrap bg-surface-2 text-muted ring-1 ring-inset ring-line" title="Tidak ada kata bermakna setelah preprocessing">Tidak dapat diprediksi</span>@endif
                            </td>
                            <td class="px-3 py-4">
                                @if ($row->confidence !== null)
                                    <div class="flex items-center gap-2.5">
                                        <span class="h-2 flex-1 overflow-hidden rounded-full bg-surface-2"><span class="block h-full rounded-full bg-brand-500" style="width: {{ $row->confidence * 100 }}%"></span></span>
                                        <span class="w-12 text-right text-[13px] font-semibold tabular-nums text-ink">{{ number_format($row->confidence * 100, 1, ',', '.') }}%</span>
                                    </div>
                                @else<span class="text-muted">—</span>@endif
                            </td>
                            <td class="px-3 py-4 text-[13px] tabular-nums">
                                @if ($row->probabilities)
                                    <span class="text-positive-strong dark:text-positive" title="Positif">{{ number_format(($row->probabilities['positive'] ?? 0) * 100, 0) }}%</span>
                                    <span class="px-1 text-line">|</span><span class="text-neutral-strong dark:text-neutral" title="Netral">{{ number_format(($row->probabilities['neutral'] ?? 0) * 100, 0) }}%</span>
                                    <span class="px-1 text-line">|</span><span class="text-negative-strong dark:text-negative" title="Negatif">{{ number_format(($row->probabilities['negative'] ?? 0) * 100, 0) }}%</span>
                                @else<span class="text-muted">—</span>@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    <div class="border-t border-line px-5 py-4"><x-ui.pagination :paginator="$rows" /></div>
</div>
