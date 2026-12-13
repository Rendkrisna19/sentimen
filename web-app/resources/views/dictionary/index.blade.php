@php
    $bulkPlaceholder = $tab === 'stopwords' ? "sih\nkok\ndeh" : "bgt = banget\nudh = sudah\nmksh = terima kasih";
    $tabs = ['normalization' => ['Normalisasi', 'Kata tidak baku → baku'], 'stopwords' => ['Stopword', 'Kata umum yang dibuang']];
@endphp

<x-app-layout>
    <x-slot name="title">Kamus</x-slot>
    <x-slot name="subtitle">Kamus normalisasi kata tidak baku dan daftar stopword yang dipakai tahap preprocessing.</x-slot>

    <div class="space-y-6" x-data>
        <x-ui.page-header title="Pengelolaan Kamus" description="Ubah kamus tanpa mengubah kode program. Perubahan berlaku pada preprocessing berikutnya.">
            <x-slot name="actions">
                <x-ui.button variant="secondary" :href="route('dictionary.export', $tab)" icon="file">Unduh CSV</x-ui.button>
                <x-ui.button :variant="$stale ? 'primary' : 'secondary'" :href="route('preprocessing.index')" icon="preprocess">Ke Preprocessing</x-ui.button>
            </x-slot>
        </x-ui.page-header>

        @if ($stale)
            <p class="flex gap-3 rounded-xl bg-neutral-soft px-5 py-4 text-sm text-neutral-strong dark:bg-neutral/15 dark:text-neutral">
                <x-icon name="alert" class="mt-0.5 h-5 w-5 shrink-0" />
                <span>Kamus diubah setelah preprocessing terakhir. Buka <a href="{{ route('preprocessing.index') }}" class="font-semibold underline">Preprocessing</a> dan tekan <strong>Proses Ulang Semua</strong> agar perubahan ini berlaku pada hasil, pelabelan, dan model.</span>
            </p>
        @endif

        {{-- Tab --}}
        <div class="inline-flex flex-wrap gap-2 rounded-2xl bg-surface p-1.5 shadow-card ring-1 ring-line" role="tablist">
            @foreach ($tabs as $key => [$name, $hint])
                <a href="{{ route('dictionary.index', ['tab' => $key]) }}" role="tab" @class(['flex items-center gap-3 rounded-xl px-5 py-2.5 transition', 'bg-brand-600 text-white shadow-brand' => $tab === $key, 'text-ink hover:bg-surface-2' => $tab !== $key])>
                    <span class="text-sm font-semibold">{{ $name }}</span>
                    <span @class(['rounded-full px-2 py-0.5 text-xs font-bold', 'bg-white/20 text-white' => $tab === $key, 'bg-surface-2 text-muted' => $tab !== $key])>{{ number_format($counts[$key], 0, ',', '.') }}</span>
                </a>
            @endforeach
        </div>

        {{-- Tambah --}}
        <section class="card p-6" x-data="{ bulk: {{ $errors->has('bulk') ? 'true' : 'false' }} }">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="card-title">Tambah {{ $tab === 'stopwords' ? 'Stopword' : 'Aturan Normalisasi' }}</h3>
                <button type="button" class="text-sm font-semibold text-brand-600 hover:underline dark:text-brand-300" @click="bulk = !bulk" x-text="bulk ? 'Tambah satu per satu' : 'Tambah banyak sekaligus'"></button>
            </div>

            <form x-show="!bulk" method="POST" action="{{ route('dictionary.store', $tab) }}" class="mt-4 grid items-start gap-4 {{ $tab === 'stopwords' ? 'sm:grid-cols-[1fr_auto]' : 'sm:grid-cols-[1fr_1fr_auto]' }}">
                @csrf
                <x-ui.field :label="$tab === 'stopwords' ? 'Kata' : 'Kata tidak baku'" for="d-word" name="word">
                    <x-ui.input id="d-word" name="word" :value="old('word')" placeholder="{{ $tab === 'stopwords' ? 'mis. sih' : 'mis. bgt' }}" autocomplete="off" :invalid="$errors->has('word')" />
                </x-ui.field>
                @if ($tab === 'normalization')
                    <x-ui.field label="Diubah menjadi" for="d-rep" name="replacement">
                        <x-ui.input id="d-rep" name="replacement" :value="old('replacement')" placeholder="mis. banget" autocomplete="off" :invalid="$errors->has('replacement')" />
                    </x-ui.field>
                @endif
                <div class="sm:pt-[27px]"><x-ui.button type="submit" icon="plus" class="w-full">Tambah</x-ui.button></div>
            </form>

            <form x-cloak x-show="bulk" method="POST" action="{{ route('dictionary.bulk', $tab) }}" class="mt-4 space-y-3">
                @csrf
                <x-ui.field name="bulk" :hint="$tab === 'stopwords'
                    ? 'Pisahkan dengan baris baru, spasi, atau koma. Kata yang sudah ada dilewati.'
                    : 'Satu pasangan per baris, mis. “bgt = banget”, “gk, tidak”, atau “udh -> sudah”. Pasangan yang sudah ada dilewati.'">
                    <x-ui.textarea id="d-bulk" name="bulk" rows="7" :invalid="$errors->has('bulk')" :placeholder="$bulkPlaceholder">{{ old('bulk') }}</x-ui.textarea>
                </x-ui.field>
                <div class="flex justify-end"><x-ui.button type="submit" icon="upload">Tambahkan Semua</x-ui.button></div>
            </form>

            @if ($tab === 'stopwords')
                <p class="mt-4 flex gap-2 rounded-xl bg-surface-2 px-4 py-3 text-[13px] leading-relaxed text-muted">
                    <x-icon name="info" class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>Kata negasi (<strong class="text-ink">{{ implode(', ', $negations) }}</strong>) tidak dapat dijadikan stopword karena menentukan arah sentimen, mis. “tidak puas” berlawanan dengan “puas”.</span>
                </p>
            @else
                <p class="mt-4 flex gap-2 rounded-xl bg-surface-2 px-4 py-3 text-[13px] leading-relaxed text-muted">
                    <x-icon name="info" class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>Kata ditulis huruf kecil tanpa angka dan tanda baca, sesuai hasil tahap <em>cleaning</em>. Hasil pengubahan boleh lebih dari satu kata (mis. “makasih” → “terima kasih”).</span>
                </p>
            @endif
        </section>

        {{-- Daftar --}}
        <form id="dict-filters" method="GET" action="{{ route('dictionary.index') }}" data-live-form class="card p-4 sm:p-5">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="grid gap-4 sm:grid-cols-[1fr_auto]">
                <x-ui.field label="Cari" for="d-q"><x-ui.input id="d-q" name="q" type="search" icon="search" :value="$q" placeholder="Cari kata..." autocomplete="off" data-debounce /></x-ui.field>
                <div class="flex items-end"><x-ui.button variant="secondary" :href="route('dictionary.index', ['tab' => $tab])" data-live-link icon="reset" class="w-full">Reset</x-ui.button></div>
            </div>
        </form>

        <div id="dict-results" aria-live="polite">@include('dictionary.partials.results')</div>
    </div>

    @push('scripts')@vite('resources/js/pages/dictionary.js')@endpush
    <x-ui.confirm-modal />
    <x-ui.toast />
</x-app-layout>
