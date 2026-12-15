@php
    $isAdmin = auth()->user()->hasRole('admin');
    $pct = fn ($v) => $v === null ? '—' : number_format($v, 1, ',', '.').'%';
    $int = fn ($v) => number_format($v, 0, ',', '.');
    $s = $report['sentiment'];
    $total = $report['total'];
    $labeled = $report['labeled'];
    $model = $report['model'];
    $dot = ['positive' => 'bg-positive', 'neutral' => 'bg-neutral', 'negative' => 'bg-negative'];
    $names = \App\Models\Label::SENTIMENTS;
    $granularity = $report['trend']['granularity'] === 'year' ? 'Tahun' : 'Bulan';
@endphp

<x-app-layout>
    <x-slot name="title">Dashboard Analisis Sentimen</x-slot>
    <x-slot name="subtitle">Ringkasan sentimen ulasan Google Maps terhadap layanan RSUD dr. Loekmono Hadi Kudus.</x-slot>

    {{-- Filter: setiap perubahan langsung diterapkan (lihat resources/js/pages/dashboard.js) --}}
    <form id="dash-filters" method="GET" action="{{ route('dashboard') }}"
          x-data="dashboardFilters({ period: @js($filters['period']) })" @change="onChange($event)">
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.field label="Periode" for="f-period">
                <x-ui.select id="f-period" name="period" :selected="$filters['period']" :options="$periods" />
            </x-ui.field>
            <x-ui.field label="Rating" for="f-rating">
                <x-ui.select id="f-rating" name="rating" :selected="$filters['rating']" placeholder="Semua rating"
                    :options="[5 => '5 bintang', 4 => '4 bintang', 3 => '3 bintang', 2 => '2 bintang', 1 => '1 bintang']" />
            </x-ui.field>
            <x-ui.field label="Aspek Layanan" for="f-aspect">
                <x-ui.select id="f-aspect" name="aspect" :selected="$filters['aspect']" placeholder="Semua aspek" :options="$aspects" />
            </x-ui.field>
            <div>
                <span class="field-label">Tanggal</span>
                <div x-show="period !== 'custom'" class="flex h-[42px] items-center gap-2.5 rounded-xl bg-surface-2 px-3.5 text-sm text-ink ring-1 ring-line">
                    <x-icon name="calendar" class="h-[18px] w-[18px] text-muted" />
                    <span class="truncate">{{ $rangeLabel }}</span>
                </div>
                <div x-cloak x-show="period === 'custom'" class="grid grid-cols-2 gap-2">
                    <x-ui.input type="date" name="from" x-ref="from" aria-label="Dari tanggal" :value="$filters['from']" x-bind:disabled="period !== 'custom'" :invalid="$errors->has('from')" />
                    <x-ui.input type="date" name="to" x-ref="to" aria-label="Sampai tanggal" :value="$filters['to']" x-bind:disabled="period !== 'custom'" :invalid="$errors->has('to')" />
                </div>
            </div>
        </section>

        <div class="mt-2 flex min-h-[20px] flex-wrap items-center justify-between gap-2 text-[13px]">
            <p class="text-negative-strong dark:text-negative">{{ $errors->first('to') ?: $errors->first('from') }}</p>
            @if ($filtered)
                <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 font-semibold text-brand-600 hover:underline dark:text-brand-300"><x-icon name="reset" class="h-4 w-4" /> Reset filter</a>
            @endif
        </div>
    </form>

    @if ($total === 0)
        <section class="card mt-4">
            <x-ui.empty-state icon="dashboard" title="Tidak ada ulasan yang sesuai filter">
                {{ $filtered ? 'Coba ubah atau reset filter untuk melihat data lainnya.' : 'Belum ada data ulasan.' }}
                <x-slot name="actions">
                    @if ($filtered)
                        <x-ui.button variant="secondary" :href="route('dashboard')" icon="reset">Reset Filter</x-ui.button>
                    @elseif ($isAdmin)
                        <x-ui.button :href="route('reviews.index')" icon="upload">Impor Data Ulasan</x-ui.button>
                    @endif
                </x-slot>
            </x-ui.empty-state>
        </section>
    @else
        {{-- Kartu ringkasan --}}
        <section class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Total Ulasan" icon="reviews">
                <p class="text-3xl font-bold tracking-tight text-ink">{{ $int($total) }}</p>
                <p class="mt-1 text-xs font-medium text-muted">{{ $int($labeled) }} sudah berlabel</p>
            </x-stat-card>

            <x-stat-card label="Sentimen" icon="visual" tone="accent">
                @if ($labeled > 0)
                    <div class="flex items-stretch divide-x divide-line">
                        @foreach (['positive' => 'Positif', 'neutral' => 'Netral', 'negative' => 'Negatif'] as $key => $text)
                            <div class="px-3 first:pl-0 last:pr-0">
                                <p class="text-xs font-medium text-muted">{{ $text }}</p>
                                <p @class([
                                    'mt-0.5 text-xl font-bold',
                                    'text-positive-strong dark:text-positive' => $key === 'positive',
                                    'text-neutral-strong dark:text-neutral' => $key === 'neutral',
                                    'text-negative-strong dark:text-negative' => $key === 'negative',
                                ])>{{ $pct($report['percent'][$key]) }}</p>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-3xl font-bold text-ink">—</p>
                    <p class="mt-1 text-xs font-medium text-muted">belum ada ulasan berlabel</p>
                @endif
            </x-stat-card>

            <x-stat-card label="Rata-rata Rating" icon="star" tone="neutral">
                <p class="text-3xl font-bold tracking-tight text-ink">{{ number_format($report['avg_rating'], 1, ',', '.') }}<span class="text-base font-medium text-muted"> / 5</span></p>
                <div class="mt-1.5 flex gap-0.5 text-neutral">
                    @foreach (range(1, 5) as $i)
                        <x-icon name="star" @class(['h-4 w-4', 'fill-current' => $i <= round($report['avg_rating'])]) />
                    @endforeach
                </div>
            </x-stat-card>

            <x-stat-card label="Akurasi Model" icon="target" tone="positive">
                @if ($model)
                    <p class="text-3xl font-bold tracking-tight text-ink">{{ $pct($model->accuracy * 100) }}</p>
                    <p class="mt-1 text-xs font-medium text-muted">{{ $model->scenario() }}{{ $model->is_active ? '' : ' · terakhir dilatih' }}</p>
                @else
                    <p class="text-3xl font-bold text-ink">—</p>
                    <p class="mt-1 text-xs font-medium text-muted">belum ada model dilatih</p>
                @endif
            </x-stat-card>
        </section>

        {{-- Grafik --}}
        <section class="mt-6 grid grid-cols-1 gap-5 xl:grid-cols-12">
            <div class="card p-6 xl:col-span-5">
                <h3 class="card-title">Distribusi Sentimen</h3>
                @if ($labeled > 0)
                    <div class="mt-2 grid items-center gap-4 sm:grid-cols-[1fr_auto]">
                        <div id="chart-distribution" class="-mx-2"></div>
                        <ul class="space-y-3 text-sm">
                            @foreach ($s as $key => $n)
                                <li class="flex items-center gap-2.5">
                                    <span class="h-3 w-3 rounded-full {{ $dot[$key] }}"></span>
                                    <span class="w-14 text-ink">{{ $names[$key] }}</span>
                                    <span class="font-semibold tabular-nums text-ink">{{ $int($n) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <p class="py-16 text-center text-sm text-muted">Belum ada ulasan berlabel pada filter ini.</p>
                @endif
            </div>

            <div class="card p-6 xl:col-span-7">
                <h3 class="card-title">Tren Sentimen per {{ $granularity }}</h3>
                @if ($report['trend']['rows'])
                    <div id="chart-trend" class="-mx-2 mt-1"></div>
                    <p class="mt-1 text-[12px] leading-relaxed text-muted">Tanggal ulasan adalah perkiraan dari teks relatif Google Maps (mis. “3 bulan lalu”), sehingga ulasan lama cenderung menumpuk pada bulan atau tahun yang sama.</p>
                @else
                    <p class="py-16 text-center text-sm text-muted">Tidak ada ulasan berlabel bertanggal pada filter ini.</p>
                @endif
            </div>
        </section>

        <section class="mt-6 grid grid-cols-1 gap-5 xl:grid-cols-12">
            <div class="card p-6 xl:col-span-7">
                <div class="flex items-center justify-between">
                    <h3 class="card-title">Ulasan Negatif Terbaru</h3>
                    @if ($isAdmin)
                        <a href="{{ route('labeling.index', ['sentiment' => 'negative']) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-300">
                            Lihat semua <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    @endif
                </div>
                @if ($report['negatives']->isEmpty())
                    <p class="py-12 text-center text-sm text-muted">Tidak ada ulasan negatif pada filter ini.</p>
                @else
                    <ul class="mt-4 divide-y divide-line">
                        @foreach ($report['negatives'] as $review)
                            <li class="flex gap-4 py-4 first:pt-0 last:pb-0">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-negative-soft text-sm font-semibold text-negative-strong dark:bg-negative/15 dark:text-negative">{{ Str::upper(Str::substr($review->reviewer_name, 0, 1)) }}</span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                        <p class="text-sm font-semibold text-ink">{{ $review->reviewer_name }}</p>
                                        <x-ui.rating :value="$review->rating" />
                                        @if ($review->review_date)<span class="text-xs text-muted" title="Perkiraan dari teks relatif Google Maps">≈ {{ $review->review_date->translatedFormat('d M Y') }}</span>@endif
                                        <span class="ml-auto flex flex-wrap gap-1">
                                            @foreach ($review->aspects->take(2) as $aspect)<span class="badge badge-negative">{{ $aspect->name }}</span>@endforeach
                                        </span>
                                    </div>
                                    <p class="mt-1 line-clamp-2 text-sm text-muted">{{ $review->review_text }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="card p-6 xl:col-span-5">
                <h3 class="card-title">Sentimen berdasarkan Rating</h3>
                @if ($labeled > 0)
                    <div id="chart-rating" class="-mx-2 mt-1"></div>
                @else
                    <p class="py-16 text-center text-sm text-muted">Belum ada ulasan berlabel pada filter ini.</p>
                @endif
            </div>
        </section>
    @endif

    {{-- Bar status --}}
    <div class="mt-6 flex flex-col gap-2 rounded-xl bg-navy-900 px-6 py-3.5 text-sm text-white sm:flex-row sm:items-center sm:justify-between dark:bg-navy-950 dark:ring-1 dark:ring-line">
        <span class="inline-flex items-center gap-2 text-white/70"><x-icon name="calendar" class="h-4 w-4" /> Periode: {{ $rangeLabel }}</span>
        <span class="inline-flex items-center gap-2 font-medium">
            <x-icon name="refresh" class="h-4 w-4 text-white/70" />
            @if ($report['updated_at'])Data diperbarui pada {{ $report['updated_at']->translatedFormat('d M Y, H.i') }} WIB @else Belum ada data @endif
        </span>
    </div>

    @if ($total > 0)
        <script type="application/json" id="dashboard-data">@json($payload)</script>
    @endif

    @push('scripts')
        @vite('resources/js/pages/dashboard.js')
    @endpush
</x-app-layout>
