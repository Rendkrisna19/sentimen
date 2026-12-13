<x-app-layout>
    <x-slot name="title">Data Ulasan</x-slot>
    <x-slot name="subtitle">Kelola ulasan Google Maps yang menjadi bahan analisis sentimen.</x-slot>

    <div class="space-y-6" x-data>
        <x-ui.page-header title="Data Ulasan" description="Impor, cari, dan kelola data ulasan sebelum diproses.">
            <x-slot name="actions">
                @if ($stats['total'] > 0)
                    <x-ui.button variant="danger-soft" icon="trash"
                        @click="$dispatch('confirm', {
                            action: '{{ route('reviews.destroy-all') }}',
                            title: 'Hapus semua ulasan?',
                            message: '{{ number_format($stats['total'], 0, ',', '.') }} ulasan beserta labelnya akan dihapus permanen dan tidak dapat dikembalikan.',
                            confirm: 'Hapus Semua',
                        })">Hapus Semua</x-ui.button>
                @endif
                <x-ui.button variant="secondary" icon="upload" @click="$dispatch('open-import')">Impor</x-ui.button>
                <x-ui.button :href="route('reviews.create')" icon="plus">Tambah Ulasan</x-ui.button>
            </x-slot>
        </x-ui.page-header>

        @include('reviews.partials.import-result')

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat label="Total Ulasan" :value="number_format($stats['total'], 0, ',', '.')" icon="reviews" />
            <x-ui.stat label="Rata-rata Rating" :value="$stats['avg_rating'] ? number_format($stats['avg_rating'], 2, ',', '.') : '—'" icon="star" tone="neutral" hint="dari skala 5" />
            <x-ui.stat label="Belum Dilabel" :value="number_format($stats['unlabeled'], 0, ',', '.')" icon="label" tone="negative" hint="menunggu pelabelan" />
            <x-ui.stat label="Data Terakhir Masuk" :value="$stats['last_import']?->translatedFormat('d M Y') ?? '—'" icon="calendar" tone="accent" :hint="$stats['last_import']?->diffForHumans()" />
        </section>

        @include('reviews.partials.filters')

        <div id="review-results" aria-live="polite">
            @include('reviews.partials.results')
        </div>
    </div>

    @push('scripts')
        @vite('resources/js/pages/reviews.js')
    @endpush

    @include('reviews.partials.import-modal')
    <x-ui.confirm-modal />
    <x-ui.toast />
</x-app-layout>
