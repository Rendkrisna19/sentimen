@php
    $isAdmin = auth()->user()->hasRole('admin');
    $pct = fn ($v) => $v === null ? '—' : number_format($v, 1, ',', '.').'%';
@endphp

<x-app-layout>
    <x-slot name="title">Analisis Aspek</x-slot>
    <x-slot name="subtitle">Mengelompokkan ulasan ke aspek layanan rumah sakit menggunakan daftar kata kunci.</x-slot>

    <div class="space-y-6" x-data>
        <x-ui.page-header title="Analisis Sentimen per Aspek" description="Ketahui aspek layanan mana yang paling banyak mendapat sentimen negatif.">
            <x-slot name="actions">
                @if ($isAdmin)
                    <x-ui.button variant="secondary" :href="route('aspects.create')" icon="plus">Tambah Aspek</x-ui.button>
                    <form method="POST" action="{{ route('aspects.run') }}" x-data="{ busy: false }" @submit="busy = true">@csrf
                        <x-ui.button type="submit" icon="refresh" x-bind:disabled="busy"><span x-text="busy ? 'Menganalisis…' : 'Jalankan Analisis'"></span></x-ui.button>
                    </form>
                @endif
            </x-slot>
        </x-ui.page-header>

        @if ($stats['analyzed'] === 0)
            <section class="card"><x-ui.empty-state icon="aspect" title="Belum ada data yang bisa dianalisis">
                Analisis aspek memakai hasil preprocessing{{ $isAdmin ? '. Jalankan Preprocessing terlebih dahulu.' : '. Hubungi Admin untuk menyiapkan data.' }}
                @if ($isAdmin)
                    <x-slot name="actions"><x-ui.button :href="route('preprocessing.index')" icon="preprocess">Buka Preprocessing</x-ui.button></x-slot>
                @endif
            </x-ui.empty-state></section>
        @else
            @if ($stats['stale'] > 0)
                <p class="flex gap-2 rounded-xl bg-neutral-soft px-4 py-3 text-sm text-neutral-strong dark:bg-neutral/15 dark:text-neutral">
                    <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>{{ $stats['stale'] }} aspek belum dianalisis atau kata kuncinya berubah. {{ $isAdmin ? 'Tekan Jalankan Analisis agar hasilnya diperbarui.' : 'Hasil di bawah mungkin belum terbaru.' }}</span>
                </p>
            @endif

            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-ui.stat label="Ulasan Dianalisis" :value="number_format($stats['analyzed'], 0, ',', '.')" icon="reviews" />
                <x-ui.stat label="Menyebut Aspek" :value="number_format($stats['matched'], 0, ',', '.')" icon="aspect" tone="accent"
                    :hint="round($stats['matched'] / $stats['analyzed'] * 100).'% dari ulasan'" />
                <x-ui.stat label="Tanpa Aspek" :value="number_format($stats['unmatched'], 0, ',', '.')" icon="alert" tone="neutral" hint="belum cocok kata kunci mana pun" />
                <x-ui.stat label="Paling Bermasalah" :value="$worst ? $worst->aspect->name : '—'" icon="trend-up" tone="negative"
                    :hint="$worst ? $pct($worst->pct_negative).' negatif · '.number_format($worst->negative, 0, ',', '.').' ulasan' : 'belum ada label negatif'" />
            </section>

            @if ($chart->isNotEmpty())
                <section class="card p-6">
                    <h3 class="card-title">Komposisi Sentimen per Aspek</h3>
                    <p class="mt-1 text-sm text-muted">Persentase ulasan positif, netral, dan negatif pada setiap aspek. Satu ulasan dapat menyebut lebih dari satu aspek.</p>
                    <div id="aspect-chart" class="mt-3"></div>
                    <script type="application/json" id="aspect-chart-data">@json($chart)</script>
                </section>
            @endif

            <section class="card overflow-hidden">
                <div class="border-b border-line px-6 py-4"><h3 class="card-title">Ringkasan per Aspek</h3></div>
                <div class="thin-scroll overflow-x-auto">
                    <table class="w-full min-w-[980px] text-left text-sm">
                        <thead class="border-b border-line bg-surface-2 text-xs font-semibold uppercase tracking-wider text-muted">
                            <tr>
                                <th class="px-5 py-3.5">Aspek</th>
                                <th class="px-3 py-3.5 text-right">Disebut</th>
                                <th class="px-3 py-3.5 text-right">Positif</th>
                                <th class="px-3 py-3.5 text-right">Netral</th>
                                <th class="px-3 py-3.5 text-right">Negatif</th>
                                <th class="w-52 px-3 py-3.5">% Negatif</th>
                                <th class="px-3 py-3.5 text-right">Rating</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($summary as $s)
                                @php
                                    $over = $s->pct_negative !== null && $s->pct_negative >= $s->aspect->threshold;
                                    $keywords = $s->aspect->keywords;
                                @endphp
                                <tr class="align-middle transition hover:bg-surface-2/60 {{ $s->aspect->is_active ? '' : 'opacity-60' }}">
                                    <td class="px-5 py-4">
                                        <a href="{{ route('aspects.show', $s->aspect) }}" class="font-semibold text-ink hover:text-brand-600 dark:hover:text-brand-300">{{ $s->aspect->name }}</a>
                                        @unless ($s->aspect->is_active)<span class="badge ml-1 bg-surface-2 text-muted ring-1 ring-inset ring-line">Nonaktif</span>@endunless
                                        <div class="mt-1.5 flex max-w-sm flex-wrap gap-1">
                                            @foreach (array_slice($keywords, 0, 6) as $kw)
                                                <span class="rounded bg-surface-2 px-1.5 py-0.5 text-[11px] text-muted ring-1 ring-line">{{ $kw }}</span>
                                            @endforeach
                                            @if (count($keywords) > 6)<span class="px-1 py-0.5 text-[11px] text-muted">+{{ count($keywords) - 6 }}</span>@endif
                                        </div>
                                    </td>
                                    <td class="px-3 py-4 text-right font-semibold tabular-nums text-ink">{{ number_format($s->mentions, 0, ',', '.') }}</td>
                                    <td class="px-3 py-4 text-right tabular-nums text-positive-strong dark:text-positive">{{ number_format($s->positive, 0, ',', '.') }}</td>
                                    <td class="px-3 py-4 text-right tabular-nums text-neutral-strong dark:text-neutral">{{ number_format($s->neutral, 0, ',', '.') }}</td>
                                    <td class="px-3 py-4 text-right tabular-nums text-negative-strong dark:text-negative">{{ number_format($s->negative, 0, ',', '.') }}</td>
                                    <td class="px-3 py-4">
                                        @if ($s->pct_negative !== null)
                                            <div class="flex items-center gap-2.5">
                                                <div class="relative h-2.5 flex-1 overflow-hidden rounded-full bg-surface-2">
                                                    <div class="h-full rounded-full {{ $over ? 'bg-negative' : 'bg-brand-400' }}" style="width: {{ min(100, $s->pct_negative) }}%"></div>
                                                    <span class="absolute inset-y-0 w-px bg-ink/40" style="left: {{ $s->aspect->threshold }}%" title="Batas {{ $s->aspect->threshold }}%"></span>
                                                </div>
                                                <span class="w-14 text-right text-[13px] font-semibold tabular-nums {{ $over ? 'text-negative-strong dark:text-negative' : 'text-ink' }}">{{ $pct($s->pct_negative) }}</span>
                                            </div>
                                            @if ($over)<p class="mt-1 text-[11px] font-medium text-negative-strong dark:text-negative">Melewati batas {{ $s->aspect->threshold }}%</p>@endif
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-4 text-right tabular-nums text-muted">{{ $s->avg_rating !== null ? number_format($s->avg_rating, 2, ',', '.') : '—' }}</td>
                                    <td class="px-5 py-4">
                                        <div class="flex justify-end gap-1">
                                            <x-ui.button variant="secondary" size="sm" :href="route('aspects.show', $s->aspect)">Lihat Ulasan</x-ui.button>
                                            @if ($isAdmin)
                                                <a href="{{ route('aspects.edit', $s->aspect) }}" class="icon-btn" title="Ubah" aria-label="Ubah aspek"><x-icon name="pencil" class="h-[18px] w-[18px]" /></a>
                                                <button type="button" class="icon-btn icon-btn-danger" title="Hapus" aria-label="Hapus aspek"
                                                        @click="$dispatch('confirm', { action: '{{ route('aspects.destroy', $s->aspect) }}', title: 'Hapus aspek {{ e(addslashes($s->aspect->name)) }}?', message: 'Aspek beserta hasil pengelompokannya dihapus. Data ulasan tidak terpengaruh.' })"><x-icon name="trash" class="h-[18px] w-[18px]" /></button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="border-t border-line px-6 py-3 text-[12.5px] text-muted">Garis tipis pada bar menandai batas persentase negatif tiap aspek (dipakai untuk rekomendasi pada laporan). Persentase dihitung dari ulasan yang sudah berlabel.</p>
            </section>
        @endif
    </div>

    @if ($stats['analyzed'] > 0 && $chart->isNotEmpty())
        @push('scripts')@vite('resources/js/pages/aspects.js')@endpush
    @endif

    <x-ui.confirm-modal />
    <x-ui.toast />
</x-app-layout>
