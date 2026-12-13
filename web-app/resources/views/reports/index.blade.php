@php
    $isAdmin = auth()->user()->hasRole('admin');
    $t = $report['totals'];
    $sentiment = $report['sentiment'];
    $labeled = $t['labeled'];
    $share = fn ($n) => $labeled ? round($n / $labeled * 100, 1) : 0;
    $fmt = fn ($v) => number_format($v, 1, ',', '.').'%';
    $bar = ['positive' => 'bg-positive', 'neutral' => 'bg-neutral', 'negative' => 'bg-negative'];
    $query = array_filter(['from' => $from, 'to' => $to]);
@endphp

<x-app-layout>
    <x-slot name="title">Laporan</x-slot>
    <x-slot name="subtitle">Ringkasan hasil analisis sentimen beserta rekomendasi perbaikan layanan.</x-slot>

    <div class="space-y-6">
        <x-ui.page-header title="Laporan Analisis Sentimen" description="Pilih periode, tinjau hasilnya, lalu unduh sebagai PDF atau Excel." />

        {{-- Periode --}}
        <form method="GET" action="{{ route('reports.index') }}" class="card p-4 sm:p-5">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-[1fr_1fr_auto_2fr]">
                <x-ui.field label="Dari tanggal" for="r-from" name="from"><x-ui.input id="r-from" name="from" type="date" :value="$from" :invalid="$errors->has('from')" /></x-ui.field>
                <x-ui.field label="Sampai tanggal" for="r-to" name="to"><x-ui.input id="r-to" name="to" type="date" :value="$to" :invalid="$errors->has('to')" /></x-ui.field>
                <div class="flex items-end"><x-ui.button type="submit" icon="search" class="w-full">Terapkan</x-ui.button></div>
                <div class="flex flex-wrap items-end gap-2">
                    @foreach ($presets as $p)
                        @php $active = ($p['query']['from'] ?? null) === $from && ($p['query']['to'] ?? null) === $to; @endphp
                        <a href="{{ route('reports.index', $p['query']) }}" @class(['inline-flex h-11 items-center rounded-xl px-3.5 text-sm font-semibold ring-1 transition', 'bg-brand-600 text-white ring-brand-600' => $active, 'bg-surface text-ink ring-line hover:bg-surface-2' => ! $active])>{{ $p['label'] }}</a>
                    @endforeach
                </div>
            </div>
            <p class="mt-3 text-[12.5px] text-muted">Periode: <strong class="text-ink">{{ $report['period']['label'] }}</strong>. Tanggal ulasan adalah perkiraan dari teks relatif Google Maps (mis. “3 bulan lalu”).</p>
        </form>

        @if ($t['reviews'] === 0)
            <section class="card"><x-ui.empty-state icon="report" title="Tidak ada ulasan pada periode ini">Ubah rentang tanggal atau pilih <a href="{{ route('reports.index') }}" class="font-semibold underline">Semua</a>.</x-ui.empty-state></section>
        @else
            {{-- Unduh --}}
            <form method="GET" class="card p-5 sm:p-6" x-data="{ notes: false }">
                @foreach ($query as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="card-title">Unduh Laporan</h3>
                        <p class="mt-0.5 text-sm text-muted">PDF berisi ringkasan, grafik, analisis aspek, dan rekomendasi. Excel memuat juga seluruh data ulasan.</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="text-sm font-semibold text-brand-600 hover:underline dark:text-brand-300" @click="notes = !notes" x-text="notes ? 'Sembunyikan catatan' : 'Tambah catatan'"></button>
                        <x-ui.button type="submit" variant="secondary" icon="file" formaction="{{ route('reports.excel') }}">Unduh Excel</x-ui.button>
                        <x-ui.button type="submit" icon="report" formaction="{{ route('reports.pdf') }}">Unduh PDF</x-ui.button>
                    </div>
                </div>
                <div x-cloak x-show="notes" class="mt-4">
                    <x-ui.field label="Catatan tambahan (opsional)" for="r-notes" name="notes" hint="Dicantumkan pada laporan PDF dan Excel, mis. kesimpulan atau tindak lanjut yang disepakati.">
                        <x-ui.textarea id="r-notes" name="notes" rows="3" maxlength="1000" :invalid="$errors->has('notes')">{{ old('notes') }}</x-ui.textarea>
                    </x-ui.field>
                </div>
            </form>

            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-ui.stat label="Total Ulasan" :value="number_format($t['reviews'], 0, ',', '.')" icon="reviews" />
                <x-ui.stat label="Sudah Berlabel" :value="number_format($labeled, 0, ',', '.')" icon="label" tone="accent" :hint="$t['reviews'] ? round($labeled / $t['reviews'] * 100).'% dari ulasan' : null" />
                <x-ui.stat label="Rata-rata Rating" :value="$t['avg_rating'] !== null ? number_format($t['avg_rating'], 2, ',', '.') : '—'" icon="star" tone="neutral" hint="dari skala 5" />
                <x-ui.stat label="Aspek Melewati Batas" :value="count($report['recommendations'])" icon="alert" tone="negative" :hint="count($report['recommendations']) ? 'perlu perbaikan' : 'tidak ada'" />
            </section>

            @if ($labeled > 0)
                <section class="card p-6">
                    <h3 class="card-title">Ringkasan Sentimen</h3>
                    <div class="mt-4 flex h-4 overflow-hidden rounded-full bg-surface-2">
                        @foreach ($sentiment as $key => $n)<div class="{{ $bar[$key] }}" style="width: {{ $share($n) }}%"></div>@endforeach
                    </div>
                    <dl class="mt-4 grid grid-cols-3 gap-3">
                        @foreach ($sentiment as $key => $n)
                            <div class="flex items-center gap-3">
                                <span class="h-3 w-3 rounded-full {{ $bar[$key] }}"></span>
                                <div><dt class="text-xs text-muted">{{ \App\Models\Label::SENTIMENTS[$key] }}</dt>
                                    <dd class="text-lg font-bold text-ink">{{ number_format($n, 0, ',', '.') }} <span class="text-sm font-medium text-muted">({{ $fmt($share($n)) }})</span></dd></div>
                            </div>
                        @endforeach
                    </dl>
                </section>

                <section class="card p-6">
                    <h3 class="card-title">Tren Sentimen {{ $report['trend']['granularity'] === 'year' ? 'per Tahun' : 'per Bulan' }}</h3>
                    @if ($report['trend']['rows'])
                        <div id="report-trend" class="mt-3"></div>
                        <script type="application/json" id="report-trend-data">@json($report['trend'])</script>
                    @else
                        <p class="mt-3 text-sm text-muted">Tidak ada ulasan berlabel yang memiliki tanggal pada periode ini.</p>
                    @endif
                </section>
            @else
                <p class="flex gap-3 rounded-xl bg-neutral-soft px-5 py-4 text-sm text-neutral-strong dark:bg-neutral/15 dark:text-neutral"><x-icon name="alert" class="mt-0.5 h-5 w-5 shrink-0" />
                    <span>Belum ada ulasan berlabel pada periode ini, sehingga ringkasan sentimen, tren, dan rekomendasi belum dapat dibuat.</span></p>
            @endif

            {{-- Aspek --}}
            @if ($report['aspects']->sum('mentions') > 0)
                <section class="card overflow-hidden">
                    <div class="border-b border-line px-6 py-4"><h3 class="card-title">Analisis per Aspek Layanan</h3></div>
                    <div class="thin-scroll overflow-x-auto">
                        <table class="w-full min-w-[820px] text-left text-sm">
                            <thead class="border-b border-line bg-surface-2 text-xs font-semibold uppercase tracking-wider text-muted">
                                <tr><th class="px-5 py-3.5">Aspek</th><th class="px-3 py-3.5 text-right">Disebut</th><th class="px-3 py-3.5 text-right">Positif</th><th class="px-3 py-3.5 text-right">Netral</th><th class="px-3 py-3.5 text-right">Negatif</th><th class="w-56 px-5 py-3.5">% Negatif</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($report['aspects'] as $s)
                                    @php $over = $s->pct_negative !== null && $s->labeled >= \App\Services\Report\ReportService::MIN_SAMPLE && $s->pct_negative >= $s->aspect->threshold; @endphp
                                    <tr class="transition hover:bg-surface-2/60">
                                        <td class="px-5 py-3.5 font-semibold text-ink">{{ $s->aspect->name }}</td>
                                        <td class="px-3 py-3.5 text-right tabular-nums">{{ number_format($s->mentions, 0, ',', '.') }}</td>
                                        <td class="px-3 py-3.5 text-right tabular-nums text-positive-strong dark:text-positive">{{ number_format($s->positive, 0, ',', '.') }}</td>
                                        <td class="px-3 py-3.5 text-right tabular-nums text-neutral-strong dark:text-neutral">{{ number_format($s->neutral, 0, ',', '.') }}</td>
                                        <td class="px-3 py-3.5 text-right tabular-nums text-negative-strong dark:text-negative">{{ number_format($s->negative, 0, ',', '.') }}</td>
                                        <td class="px-5 py-3.5">
                                            @if ($s->pct_negative !== null)
                                                <div class="flex items-center gap-2.5">
                                                    <div class="relative h-2.5 flex-1 overflow-hidden rounded-full bg-surface-2"><div class="h-full rounded-full {{ $over ? 'bg-negative' : 'bg-brand-400' }}" style="width: {{ min(100, $s->pct_negative) }}%"></div><span class="absolute inset-y-0 w-px bg-ink/40" style="left: {{ $s->aspect->threshold }}%"></span></div>
                                                    <span class="w-14 text-right text-[13px] font-semibold tabular-nums {{ $over ? 'text-negative-strong dark:text-negative' : 'text-ink' }}">{{ $fmt($s->pct_negative) }}</span>
                                                </div>
                                            @else<span class="text-muted">—</span>@endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            {{-- Rekomendasi --}}
            <section class="card p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="card-title">Rekomendasi Perbaikan Layanan</h3>
                    @if ($isAdmin)<a href="{{ route('aspects.index') }}" class="text-sm font-semibold text-brand-600 hover:underline dark:text-brand-300">Atur batas dan saran</a>@endif
                </div>
                @if ($report['recommendations'])
                    <ol class="mt-4 space-y-3">
                        @foreach ($report['recommendations'] as $i => $rec)
                            <li class="flex gap-4 rounded-xl bg-surface-2 p-4 ring-1 ring-line">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-negative text-sm font-bold text-white">{{ $i + 1 }}</span>
                                <div class="min-w-0">
                                    <p class="font-semibold text-ink">{{ $rec['aspect'] }}
                                        <span class="badge badge-negative ml-1.5">{{ $fmt($rec['pct']) }} negatif · batas {{ $rec['threshold'] }}%</span></p>
                                    <p class="mt-1 text-sm leading-relaxed text-ink/90">{{ $rec['text'] }}</p>
                                    <p class="mt-1 text-xs text-muted">{{ number_format($rec['negative'], 0, ',', '.') }} ulasan negatif dari {{ number_format($rec['mentions'], 0, ',', '.') }} yang menyebut aspek ini.</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <p class="mt-3 rounded-xl bg-positive-soft px-4 py-3 text-sm text-positive-strong dark:bg-positive/15 dark:text-positive">Tidak ada aspek yang proporsi ulasan negatifnya melewati batas pada periode ini.</p>
                @endif
                @if ($report['watch'])
                    <div class="mt-4 rounded-xl bg-neutral-soft px-4 py-3 dark:bg-neutral/15">
                        <p class="text-sm font-semibold text-neutral-strong dark:text-neutral">Perlu dipantau <span class="font-normal">(mendekati batas)</span></p>
                        <ul class="mt-1.5 space-y-1 text-sm text-ink/90">
                            @foreach ($report['watch'] as $w)
                                <li><strong>{{ $w['aspect'] }}</strong>: {{ $fmt($w['pct']) }} negatif dari batas {{ $w['threshold'] }}% ({{ number_format($w['negative'], 0, ',', '.') }} dari {{ number_format($w['mentions'], 0, ',', '.') }} ulasan)</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <p class="mt-3 text-[12.5px] text-muted">Rekomendasi muncul bila persentase ulasan negatif suatu aspek mencapai batasnya (minimal {{ \App\Services\Report\ReportService::MIN_SAMPLE }} ulasan berlabel agar tidak bias sampel kecil).</p>
            </section>

            {{-- Keluhan --}}
            @if ($report['top_negative']->isNotEmpty())
                <section class="card p-6">
                    <h3 class="card-title">Contoh Ulasan Negatif Terbaru</h3>
                    <ul class="mt-4 divide-y divide-line">
                        @foreach ($report['top_negative'] as $r)
                            <li class="py-4 first:pt-0 last:pb-0">
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1"><p class="text-[13px] font-semibold text-ink">{{ $r->reviewer_name }}</p><x-ui.rating :value="$r->rating" />
                                    @if ($r->review_date)<span class="text-xs text-muted">≈ {{ \Illuminate\Support\Carbon::parse($r->review_date)->translatedFormat('d M Y') }}</span>@endif</div>
                                <p class="mt-1 line-clamp-3 text-sm leading-relaxed text-ink/90">{{ $r->review_text }}</p>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section class="card p-6 text-sm text-muted">
                <h3 class="card-title">Dasar Analisis</h3>
                <ul class="mt-2 list-disc space-y-1 pl-5 leading-relaxed">
                    <li>Label sentimen: {{ collect($report['sources'])->filter()->map(fn ($n, $k) => \App\Models\Label::SOURCES[$k].' ('.number_format($n, 0, ',', '.').')')->implode(', ') }}.</li>
                    @if ($report['model'])<li>Model klasifikasi aktif: #{{ $report['model']->id }} · {{ $report['model']->scenario() }} — accuracy {{ $fmt($report['model']->accuracy * 100) }}, F1 makro {{ $fmt($report['model']->macro_f1 * 100) }}.</li>@endif
                    <li>Aspek ditentukan dari kata kunci; satu ulasan dapat menyebut lebih dari satu aspek.</li>
                </ul>
            </section>
        @endif
    </div>

    @if ($t['reviews'] > 0 && $labeled > 0 && $report['trend']['rows'])
        @push('scripts')@vite('resources/js/pages/reports.js')@endpush
    @endif
</x-app-layout>
