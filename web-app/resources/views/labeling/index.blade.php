@php
    $labeled = $stats['labeled'];
    $share = fn ($n) => $labeled ? round($n / $labeled * 100, 1) : 0;
    $dominant = $labeled ? max($stats['sentiment']) / $labeled : 0;
    $bar = ['positive' => 'bg-positive', 'neutral' => 'bg-neutral', 'negative' => 'bg-negative'];
@endphp

<x-app-layout>
    <x-slot name="title">Pelabelan</x-slot>
    <x-slot name="subtitle">Beri label positif, netral, atau negatif pada setiap ulasan sebagai data latih model.</x-slot>

    <div class="space-y-6" x-data>
        <x-ui.page-header title="Pelabelan Data" description="Label otomatis dengan rating atau leksikon InSet, lalu periksa dan koreksi secara manual.">
            <x-slot name="actions">
                @if ($labeled > 0)
                    <x-ui.button variant="danger-soft" icon="trash"
                        @click="$dispatch('confirm', {
                            action: '{{ route('labeling.clear') }}?scope=auto',
                            title: 'Hapus label otomatis?',
                            message: 'Label dari rating dan leksikon dihapus. Label manual tetap aman. Pelabelan otomatis dapat diulang kapan saja.',
                            confirm: 'Hapus Label Otomatis',
                        })">Hapus Label Otomatis</x-ui.button>
                @endif
            </x-slot>
        </x-ui.page-header>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat label="Total Ulasan" :value="number_format($stats['total'], 0, ',', '.')" icon="reviews" />
            <x-ui.stat label="Sudah Dilabel" :value="number_format($labeled, 0, ',', '.')" icon="label" tone="accent"
                :hint="$stats['total'] ? round($labeled / $stats['total'] * 100).'% dari total' : null" />
            <x-ui.stat label="Belum Dilabel" :value="number_format($stats['unlabeled'], 0, ',', '.')" icon="alert" tone="neutral" />
            <x-ui.stat label="Sesuai Rating" :value="$stats['agreement'] !== null ? number_format($stats['agreement'], 1, ',', '.').'%' : '—'" icon="target" tone="brand"
                hint="label yang searah dengan bintang" />
        </section>

        @if ($labeled > 0)
            <section class="card p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="card-title">Distribusi Label</h3>
                    <div class="flex flex-wrap gap-1.5 text-xs">
                        @foreach (\App\Models\Label::SOURCES as $key => $name)
                            @if ($stats['source'][$key])
                                <span class="badge bg-surface-2 text-muted ring-1 ring-inset ring-line">{{ $name }}: {{ number_format($stats['source'][$key], 0, ',', '.') }}</span>
                            @endif
                        @endforeach
                    </div>
                </div>
                <div class="mt-4 flex h-4 overflow-hidden rounded-full bg-surface-2">
                    @foreach ($stats['sentiment'] as $key => $n)
                        <div class="{{ $bar[$key] }} transition-all" style="width: {{ $share($n) }}%" title="{{ \App\Models\Label::SENTIMENTS[$key] }}: {{ $n }}"></div>
                    @endforeach
                </div>
                <dl class="mt-4 grid grid-cols-3 gap-3">
                    @foreach ($stats['sentiment'] as $key => $n)
                        <div class="flex items-center gap-3">
                            <span class="h-3 w-3 rounded-full {{ $bar[$key] }}"></span>
                            <div>
                                <dt class="text-xs text-muted">{{ \App\Models\Label::SENTIMENTS[$key] }}</dt>
                                <dd class="text-lg font-bold text-ink">{{ number_format($n, 0, ',', '.') }} <span class="text-sm font-medium text-muted">({{ str_replace('.', ',', $share($n)) }}%)</span></dd>
                            </div>
                        </div>
                    @endforeach
                </dl>
                @if ($dominant > 0.8)
                    <p class="mt-4 flex gap-2 rounded-xl bg-neutral-soft px-4 py-3 text-[13px] leading-relaxed text-neutral-strong dark:bg-neutral/15 dark:text-neutral">
                        <x-icon name="alert" class="mt-0.5 h-4 w-4" />
                        <span>Distribusi label sangat condong ke satu kelas ({{ round($dominant * 100) }}%). Model cenderung hebat pada kelas besar tetapi lemah pada kelas kecil, jadi perhatikan F1-score makro dan confusion matrix saat evaluasi.</span>
                    </p>
                @endif
            </section>
        @endif

        @include('labeling.partials.runner')

        <section class="space-y-4">
            <div>
                <h3 class="text-lg font-semibold text-ink">Periksa dan Koreksi Label</h3>
                <p class="mt-0.5 text-sm text-muted">Klik Positif, Netral, atau Negatif pada sebuah baris untuk mengoreksi. Label hasil koreksi bertanda <span class="font-semibold text-accent-600 dark:text-accent-300">Manual</span> dan tidak ditimpa pelabelan otomatis.</p>
            </div>

            <form id="label-filters" method="GET" action="{{ route('labeling.index') }}" data-live-form class="card p-4 sm:p-5">
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-[2fr_1fr_1fr_1fr_auto_auto]">
                    <x-ui.field label="Cari" for="l-q">
                        <x-ui.input id="l-q" name="q" type="search" icon="search" :value="$filters['q'] ?? ''" placeholder="Cari teks atau nama..." autocomplete="off" data-debounce />
                    </x-ui.field>
                    <x-ui.field label="Label" for="l-sentiment">
                        <x-ui.select id="l-sentiment" name="sentiment" :selected="$filters['sentiment'] ?? ''" placeholder="Semua"
                            :options="['positive' => 'Positif', 'neutral' => 'Netral', 'negative' => 'Negatif', 'unlabeled' => 'Belum dilabel']" />
                    </x-ui.field>
                    <x-ui.field label="Sumber" for="l-source">
                        <x-ui.select id="l-source" name="source" :selected="$filters['source'] ?? ''" placeholder="Semua" :options="\App\Models\Label::SOURCES" />
                    </x-ui.field>
                    <x-ui.field label="Rating" for="l-rating">
                        <x-ui.select id="l-rating" name="rating" :selected="$filters['rating'] ?? ''" placeholder="Semua"
                            :options="collect(range(5, 1))->mapWithKeys(fn ($s) => [$s => $s.' bintang'])->all()" />
                    </x-ui.field>
                    <div class="flex items-end">
                        <label class="flex h-11 cursor-pointer items-center gap-2 whitespace-nowrap rounded-xl bg-surface-2 px-3 text-sm text-ink ring-1 ring-line" title="Tampilkan label yang tidak searah dengan rating bintang">
                            <input type="checkbox" name="mismatch" value="1" @checked($filters['mismatch'] ?? false) class="rounded border-line text-brand-600 focus:ring-brand-500">
                            Tidak sesuai rating
                        </label>
                    </div>
                    <div class="flex items-end">
                        <x-ui.button variant="secondary" :href="route('labeling.index')" data-live-link icon="reset" class="w-full">Reset</x-ui.button>
                    </div>
                </div>
            </form>

            <div id="label-results" aria-live="polite">
                @include('labeling.partials.results')
            </div>
        </section>
    </div>

    @push('scripts')
        @vite('resources/js/pages/labeling.js')
    @endpush

    <x-ui.confirm-modal />
    <x-ui.toast />
</x-app-layout>
