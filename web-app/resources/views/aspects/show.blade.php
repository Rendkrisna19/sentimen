@php $pct = fn ($v) => $v === null ? '—' : number_format($v, 1, ',', '.').'%'; @endphp

<x-app-layout>
    <x-slot name="title">Aspek {{ $aspect->name }}</x-slot>

    <div class="space-y-6">
        <x-ui.page-header :title="'Aspek: '.$aspect->name" description="Ulasan yang menyebut aspek ini. Kata kunci yang cocok diberi tanda kuning; keluhan (bintang rendah) tampil lebih dulu.">
            <x-slot name="actions">
                <x-ui.button variant="secondary" :href="route('aspects.index')" icon="arrow-right" class="[&>svg]:rotate-180">Semua Aspek</x-ui.button>
            </x-slot>
        </x-ui.page-header>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat label="Disebut" :value="number_format($row->mentions, 0, ',', '.')" icon="reviews" />
            <x-ui.stat label="Negatif" :value="$pct($row->pct_negative)" icon="alert" tone="negative" :hint="number_format($row->negative, 0, ',', '.').' ulasan'" />
            <x-ui.stat label="Positif" :value="number_format($row->positive, 0, ',', '.')" icon="trend-up" tone="accent" :hint="$row->labeled ? $pct($row->positive / $row->labeled * 100) : null" />
            <x-ui.stat label="Rating Rata-rata" :value="$row->avg_rating !== null ? number_format($row->avg_rating, 2, ',', '.') : '—'" icon="star" tone="neutral" hint="dari skala 5" />
        </section>

        <section class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-muted">Kata kunci</p>
            <div class="mt-2 flex flex-wrap gap-1.5">
                @foreach ($aspect->keywords as $kw)<span class="kw-mark text-[13px] text-ink">{{ $kw }}</span>@endforeach
            </div>
        </section>

        <form id="aspect-filters" method="GET" action="{{ route('aspects.show', $aspect) }}" data-live-form class="card p-4 sm:p-5">
            <div class="grid gap-4 sm:grid-cols-[2fr_1fr_auto]">
                <x-ui.field label="Cari" for="a-q">
                    <x-ui.input id="a-q" name="q" type="search" icon="search" :value="$filters['q'] ?? ''" placeholder="Cari di teks ulasan..." autocomplete="off" data-debounce />
                </x-ui.field>
                <x-ui.field label="Sentimen" for="a-sentiment">
                    <x-ui.select id="a-sentiment" name="sentiment" :selected="$filters['sentiment'] ?? ''" placeholder="Semua"
                        :options="['positive' => 'Positif', 'neutral' => 'Netral', 'negative' => 'Negatif', 'unlabeled' => 'Belum dilabel']" />
                </x-ui.field>
                <div class="flex items-end"><x-ui.button variant="secondary" :href="route('aspects.show', $aspect)" data-live-link icon="reset" class="w-full">Reset</x-ui.button></div>
            </div>
        </form>

        <div id="aspect-results" aria-live="polite">@include('aspects.partials.results')</div>
    </div>

    @push('scripts')@vite('resources/js/pages/aspects.js')@endpush
</x-app-layout>
