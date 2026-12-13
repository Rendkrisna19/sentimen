<x-app-layout>
    <x-slot name="title">Hasil Prediksi</x-slot>

    <div class="space-y-6" x-data>
        <x-ui.page-header :title="$batch->name" :description="'Diprediksi '.$batch->created_at->translatedFormat('d M Y, H.i').($model ? ' dengan model #'.$model->id.' · '.$model->scenario() : '')">
            <x-slot name="actions">
                <x-ui.button variant="secondary" :href="route('prediction.index')" icon="arrow-right" class="[&>svg]:rotate-180">Kembali</x-ui.button>
                <x-ui.button variant="soft" :href="route('prediction.download', [$batch, 'csv'])" icon="file">Unduh CSV</x-ui.button>
                <x-ui.button :href="route('prediction.download', [$batch, 'xlsx'])" icon="file">Unduh Excel</x-ui.button>
            </x-slot>
        </x-ui.page-header>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <x-ui.stat label="Total Ulasan" :value="number_format($batch->total, 0, ',', '.')" icon="reviews" />
            @foreach ([['positive', 'Positif', 'trend-up', 'accent'], ['neutral', 'Netral', 'info', 'neutral'], ['negative', 'Negatif', 'alert', 'negative']] as [$k, $label, $icon, $tone])
                <x-ui.stat :label="$label" :value="number_format($batch->{$k}, 0, ',', '.')" :icon="$icon" :tone="$tone" :hint="$batch->total ? number_format($batch->{$k} / $batch->total * 100, 1, ',', '.').'%' : null" />
            @endforeach
            <x-ui.stat label="Tidak Terbaca" :value="number_format($batch->unpredictable, 0, ',', '.')" icon="x" tone="brand" hint="tanpa kata" />
        </section>

        <form id="batch-filters" method="GET" action="{{ route('prediction.batch', $batch) }}" data-live-form class="card p-4 sm:p-5">
            <div class="grid gap-4 sm:grid-cols-[2fr_1fr_auto]">
                <x-ui.field label="Cari" for="b-q"><x-ui.input id="b-q" name="q" type="search" icon="search" :value="$filters['q'] ?? ''" placeholder="Cari di teks ulasan..." autocomplete="off" data-debounce /></x-ui.field>
                <x-ui.field label="Prediksi" for="b-s">
                    <x-ui.select id="b-s" name="sentiment" :selected="$filters['sentiment'] ?? ''" placeholder="Semua"
                        :options="['positive' => 'Positif', 'neutral' => 'Netral', 'negative' => 'Negatif', 'unpredictable' => 'Tidak dapat diprediksi']" />
                </x-ui.field>
                <div class="flex items-end"><x-ui.button variant="secondary" :href="route('prediction.batch', $batch)" data-live-link icon="reset" class="w-full">Reset</x-ui.button></div>
            </div>
        </form>

        <div id="batch-results" aria-live="polite">@include('prediction.partials.results')</div>
    </div>

    @push('scripts')@vite('resources/js/pages/prediction.js')@endpush
    <x-ui.toast />
</x-app-layout>
