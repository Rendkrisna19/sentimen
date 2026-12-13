{{-- Filter bersifat live: perubahan input langsung memuat ulang tabel lewat AJAX (lihat resources/js/components/live-table.js). --}}
<form id="review-filters" method="GET" action="{{ route('reviews.index') }}" data-live-form class="card p-4 sm:p-5">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-[2fr_1fr_1fr_1fr_1fr_auto]">
        <x-ui.field label="Cari" for="f-q">
            <x-ui.input id="f-q" name="q" type="search" icon="search" :value="$filters['q'] ?? ''" placeholder="Cari teks ulasan atau nama..." autocomplete="off" data-debounce />
        </x-ui.field>

        <x-ui.field label="Sentimen" for="f-sentiment">
            <x-ui.select id="f-sentiment" name="sentiment" :selected="$filters['sentiment'] ?? ''" placeholder="Semua"
                :options="['positive' => 'Positif', 'neutral' => 'Netral', 'negative' => 'Negatif', 'unlabeled' => 'Belum dilabel']" />
        </x-ui.field>

        <x-ui.field label="Rating" for="f-rating">
            <x-ui.select id="f-rating" name="rating" :selected="$filters['rating'] ?? ''" placeholder="Semua"
                :options="collect(range(5, 1))->mapWithKeys(fn ($s) => [$s => $s.' bintang'])->all()" />
        </x-ui.field>

        <x-ui.field label="Dari tanggal" for="f-from">
            <x-ui.input id="f-from" name="from" type="date" :value="$filters['from'] ?? ''" />
        </x-ui.field>

        <x-ui.field label="Sampai tanggal" for="f-to">
            <x-ui.input id="f-to" name="to" type="date" :value="$filters['to'] ?? ''" />
        </x-ui.field>

        <div class="flex items-end">
            <x-ui.button variant="secondary" :href="route('reviews.index')" data-live-link icon="reset" class="w-full">Reset</x-ui.button>
        </div>
    </div>

    <input type="hidden" name="sort" value="{{ $sort }}">
    <input type="hidden" name="dir" value="{{ $dir }}">
    <input type="hidden" name="per_page" value="{{ $filters['per_page'] ?? 15 }}">
</form>
