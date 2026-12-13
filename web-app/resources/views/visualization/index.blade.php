@php
    $isAdmin = auth()->user()->hasRole('admin');
    $names = ['positive' => 'Positif', 'neutral' => 'Netral', 'negative' => 'Negatif'];
@endphp

<x-app-layout>
    <x-slot name="title">Visualisasi Sentimen</x-slot>
    <x-slot name="subtitle">Gambaran distribusi sentimen, kata yang sering muncul, dan hubungan sentimen dengan rating.</x-slot>

    <div class="space-y-6">
        <x-ui.page-header title="Visualisasi Sentimen" description="Distribusi sentimen, word cloud, serta kata dan bigram yang paling sering muncul." />

        @if (! $payload)
            <section class="card"><x-ui.empty-state icon="visual" title="Belum ada data berlabel">
                Visualisasi dibuat dari ulasan yang sudah dilabel{{ $isAdmin ? '. Lakukan pelabelan terlebih dahulu.' : '. Hubungi Admin untuk menyiapkan data.' }}
                @if ($isAdmin)
                    <x-slot name="actions"><x-ui.button :href="route('labeling.index')" icon="label">Buka Pelabelan</x-ui.button></x-slot>
                @endif
            </x-ui.empty-state></section>
        @else
            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-ui.stat label="Ulasan Berlabel" :value="number_format($total, 0, ',', '.')" icon="reviews" />
                @foreach ([['positive', 'trend-up', 'accent'], ['neutral', 'info', 'neutral'], ['negative', 'alert', 'negative']] as [$key, $icon, $tone])
                    <x-ui.stat :label="$names[$key]" :value="number_format($payload['distribution'][$key], 0, ',', '.')" :icon="$icon" :tone="$tone"
                        :hint="number_format($payload['distribution'][$key] / $total * 100, 1, ',', '.').'% dari ulasan'" />
                @endforeach
            </section>

            <div class="grid gap-6 xl:grid-cols-2">
                <section class="card p-6">
                    <h3 class="card-title">Distribusi Sentimen</h3>
                    <div id="chart-distribution" class="mt-2"></div>
                </section>
                <section class="card p-6">
                    <h3 class="card-title">Sentimen berdasarkan Rating Bintang</h3>
                    <p class="mt-1 text-sm text-muted">Jumlah ulasan positif, netral, dan negatif pada setiap bintang.</p>
                    <div id="chart-rating" class="mt-2"></div>
                </section>
            </div>

            <div class="grid gap-6 xl:grid-cols-2">
                @foreach ([['positive', 'Word Cloud Ulasan Positif', 'bg-positive'], ['negative', 'Word Cloud Ulasan Negatif', 'bg-negative']] as [$key, $title, $dot])
                    <section class="card p-6">
                        <h3 class="card-title flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full {{ $dot }}"></span>{{ $title }}</h3>
                        <p class="mt-1 text-sm text-muted">Ukuran kata menunjukkan seberapa sering muncul.</p>
                        <div id="cloud-{{ $key }}" class="mt-3 min-h-[360px]"></div>
                    </section>
                @endforeach
            </div>

            <section class="card p-6" x-data="topWords({ words: @js($payload['words']), bigrams: @js($payload['bigrams']) })">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="card-title">Kata dan Bigram Paling Sering</h3>
                        <p class="mt-1 text-sm text-muted">Dihitung dari teks setelah stopword removal.</p>
                    </div>
                    <div class="inline-flex gap-1 rounded-xl bg-surface-2 p-1 ring-1 ring-line" role="tablist">
                        @foreach (['positive' => ['Positif', 'bg-positive'], 'neutral' => ['Netral', 'bg-neutral'], 'negative' => ['Negatif', 'bg-negative']] as $key => [$text, $bg])
                            <button type="button" role="tab" @click="sentiment = '{{ $key }}'"
                                    :class="sentiment === '{{ $key }}' ? '{{ $bg }} text-white shadow-sm' : 'text-muted hover:bg-surface hover:text-ink'"
                                    class="rounded-lg px-4 py-1.5 text-sm font-semibold transition">{{ $text }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="mt-6 grid gap-8 lg:grid-cols-2">
                    <div>
                        <h4 class="text-sm font-semibold text-ink">Kata</h4>
                        <ol class="mt-3 space-y-2">
                            <template x-for="([word, count], i) in wordList" :key="word">
                                <li class="flex items-center gap-3 text-sm">
                                    <span class="w-5 text-right text-xs text-muted" x-text="i + 1"></span>
                                    <span class="w-32 truncate font-medium text-ink" x-text="word"></span>
                                    <span class="h-2.5 flex-1 overflow-hidden rounded-full bg-surface-2"><span class="block h-full rounded-full transition-all" :class="barClass" :style="`width: ${width(count, wordList)}%`"></span></span>
                                    <span class="w-12 text-right tabular-nums text-muted" x-text="count.toLocaleString('id-ID')"></span>
                                </li>
                            </template>
                            <li x-show="!wordList.length" class="text-sm text-muted">Belum ada data.</li>
                        </ol>
                    </div>
                    <div>
                        <h4 class="text-sm font-semibold text-ink">Bigram (dua kata berurutan)</h4>
                        <ol class="mt-3 space-y-2">
                            <template x-for="([pair, count], i) in bigramList" :key="pair">
                                <li class="flex items-center gap-3 text-sm">
                                    <span class="w-5 text-right text-xs text-muted" x-text="i + 1"></span>
                                    <span class="w-40 truncate font-medium text-ink" x-text="pair"></span>
                                    <span class="h-2.5 flex-1 overflow-hidden rounded-full bg-surface-2"><span class="block h-full rounded-full transition-all" :class="barClass" :style="`width: ${width(count, bigramList)}%`"></span></span>
                                    <span class="w-12 text-right tabular-nums text-muted" x-text="count.toLocaleString('id-ID')"></span>
                                </li>
                            </template>
                            <li x-show="!bigramList.length" class="text-sm text-muted">Belum ada bigram yang muncul minimal 2 kali.</li>
                        </ol>
                    </div>
                </div>
            </section>

            <script type="application/json" id="viz-data">@json($payload)</script>
        @endif
    </div>

    @if ($payload)
        @push('scripts')@vite('resources/js/pages/visualization.js')@endpush
    @endif
</x-app-layout>
