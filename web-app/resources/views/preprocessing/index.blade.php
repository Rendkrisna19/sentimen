<x-app-layout>
    <x-slot name="title">Preprocessing</x-slot>
    <x-slot name="subtitle">Tahapan pembersihan teks ulasan sebelum diberi label dan dilatih.</x-slot>

    <div class="space-y-6" x-data>
        <x-ui.page-header title="Preprocessing" description="Case folding, cleaning, normalisasi, tokenizing, stopword removal, dan stemming (Sastrawi).">
            <x-slot name="actions">
                @if ($stats['done'] > 0)
                    <x-ui.button variant="danger-soft" icon="trash"
                        @click="$dispatch('confirm', {
                            action: '{{ route('preprocessing.destroy') }}',
                            title: 'Hapus semua hasil preprocessing?',
                            message: 'Data ulasan tidak ikut terhapus. Hasil dapat dibuat ulang kapan saja dengan menekan Proses Ulang.',
                            confirm: 'Hapus Hasil',
                        })">Hapus Hasil</x-ui.button>
                @endif
            </x-slot>
        </x-ui.page-header>

        @if ($dictionaryStale)
            <p class="flex gap-3 rounded-xl bg-neutral-soft px-5 py-4 text-sm text-neutral-strong dark:bg-neutral/15 dark:text-neutral">
                <x-icon name="alert" class="mt-0.5 h-5 w-5 shrink-0" />
                <span>Kamus normalisasi atau stopword diubah setelah preprocessing terakhir. Tekan <strong>Proses Ulang Semua</strong> agar hasilnya mengikuti kamus terbaru, lalu ulangi pelabelan dan pelatihan bila perlu. <a href="{{ route('dictionary.index') }}" class="font-semibold underline">Lihat kamus</a></span>
            </p>
        @endif

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat label="Total Ulasan" :value="number_format($stats['total'], 0, ',', '.')" icon="reviews" />
            <x-ui.stat label="Sudah Diproses" :value="number_format($stats['done'], 0, ',', '.')" icon="preprocess" tone="accent"
                :hint="$stats['total'] ? round($stats['done'] / $stats['total'] * 100).'% dari total' : null" />
            <x-ui.stat label="Belum Diproses" :value="number_format($stats['pending'], 0, ',', '.')" icon="alert" tone="neutral" />
            <x-ui.stat label="Terakhir Diproses" :value="$stats['last_run'] ? \Illuminate\Support\Carbon::parse($stats['last_run'])->translatedFormat('d M Y') : '—'" icon="calendar" tone="brand"
                :hint="$stats['last_run'] ? \Illuminate\Support\Carbon::parse($stats['last_run'])->diffForHumans() : 'belum pernah'" />
        </section>

        <div class="grid gap-6 xl:grid-cols-2">
            @include('preprocessing.partials.runner')
            @include('preprocessing.partials.try')
        </div>

        <section class="space-y-4">
            <div>
                <h3 class="text-lg font-semibold text-ink">Hasil Setiap Tahap</h3>
                <p class="mt-0.5 text-sm text-muted">Geser tabel ke samping untuk membandingkan perubahan teks dari tahap ke tahap.</p>
            </div>

            <form id="pre-filters" method="GET" action="{{ route('preprocessing.index') }}" data-live-form class="card p-4 sm:p-5">
                <div class="grid gap-4 sm:grid-cols-[1fr_auto]">
                    <x-ui.field label="Cari" for="pre-q">
                        <x-ui.input id="pre-q" name="q" type="search" icon="search" :value="$filters['q'] ?? ''" placeholder="Cari di teks asli atau hasil stemming..." autocomplete="off" data-debounce />
                    </x-ui.field>
                    <div class="flex items-end">
                        <x-ui.button variant="secondary" :href="route('preprocessing.index')" data-live-link icon="reset" class="w-full sm:w-auto">Reset</x-ui.button>
                    </div>
                </div>
            </form>

            <div id="pre-results" aria-live="polite">
                @include('preprocessing.partials.results')
            </div>
        </section>
    </div>

    @push('scripts')
        @vite('resources/js/pages/preprocessing.js')
    @endpush

    <x-ui.confirm-modal />
    <x-ui.toast />
</x-app-layout>
