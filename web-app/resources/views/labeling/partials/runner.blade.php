{{-- Panel pelabelan otomatis. Logika di resources/js/components/label-runner.js --}}
<section class="card p-6"
         x-data="labelRunner({ runUrl: '{{ route('labeling.auto') }}', statusUrl: '{{ route('preprocessing.status') }}', unpreprocessed: {{ $stats['unpreprocessed'] }}, total: {{ $stats['total'] }} })">
    <div class="flex items-start justify-between gap-4">
        <div>
            <h3 class="card-title">Pelabelan Otomatis</h3>
            <p class="mt-1 text-sm text-muted">Pilih metode, lalu jalankan. Sumber setiap label dicatat agar dapat dipertanggungjawabkan.</p>
        </div>
        <span x-cloak x-show="method === 'lexicon'" class="badge shrink-0 whitespace-nowrap"
              :class="online === null ? 'bg-surface-2 text-muted ring-1 ring-inset ring-line' : online ? 'badge-positive' : 'badge-negative'">
            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
            <span x-text="online === null ? 'Memeriksa layanan ML…' : online ? 'Layanan ML aktif' : 'Layanan ML mati'"></span>
        </span>
    </div>

    <div class="mt-5 grid gap-3 md:grid-cols-2" role="radiogroup">
        @foreach ([
            ['rating', 'Rating Bintang', 'Bintang 4–5 positif, 3 netral, 1–2 negatif. Instan dan tidak butuh preprocessing.', 'star'],
            ['lexicon', 'Leksikon InSet', 'Menjumlahkan bobot kata sentimen (dengan penanganan negasi) pada hasil preprocessing. Butuh layanan ML.', 'dictionary'],
        ] as [$value, $title, $desc, $icon])
            <label class="flex cursor-pointer gap-3 rounded-xl p-4 ring-1 transition"
                   :class="method === '{{ $value }}' ? 'bg-brand-50 ring-2 ring-brand-500 dark:bg-brand-600/10' : 'bg-surface ring-line hover:bg-surface-2'">
                <input type="radio" class="sr-only" value="{{ $value }}" x-model="method" :disabled="running">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-2 text-brand-600 dark:text-brand-300"><x-icon :name="$icon" /></span>
                <span>
                    <span class="block text-[15px] font-semibold text-ink">{{ $title }}</span>
                    <span class="mt-0.5 block text-[13px] leading-relaxed text-muted">{{ $desc }}</span>
                </span>
            </label>
        @endforeach
    </div>

    <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <x-ui.field label="Cakupan" for="label-scope">
            <select id="label-scope" x-model="scope" :disabled="running"
                    class="block w-full rounded-xl border-0 bg-surface py-2.5 pl-3 pr-9 text-sm text-ink shadow-sm ring-1 ring-line focus:ring-2 focus:ring-brand-500 dark:bg-surface-2">
                <option value="pending">Hanya ulasan yang belum berlabel</option>
                <option value="all">Timpa semua label otomatis (manual tetap aman)</option>
            </select>
        </x-ui.field>
    </div>

    <p x-cloak x-show="method === 'lexicon' && unpreprocessed > 0" class="mt-4 rounded-xl bg-neutral-soft px-4 py-3 text-[13px] leading-relaxed text-neutral-strong dark:bg-neutral/15 dark:text-neutral">
        <span x-text="unpreprocessed.toLocaleString('id-ID')"></span> ulasan belum dipreprocessing sehingga tidak ikut dilabeli leksikon.
        <a href="{{ route('preprocessing.index') }}" class="font-semibold underline">Jalankan preprocessing</a> terlebih dahulu.
    </p>
    <p x-cloak x-show="method === 'lexicon' && online === false" class="mt-4 rounded-xl bg-negative-soft px-4 py-3 text-[13px] text-negative-strong dark:bg-negative/15 dark:text-negative">
        Layanan ML belum berjalan. Jalankan <code class="rounded bg-black/10 px-1.5 py-0.5 dark:bg-white/10">ml-service\run.bat</code>,
        lalu <button type="button" class="font-semibold underline" @click="checkStatus()">periksa lagi</button>.
    </p>

    <div x-cloak x-show="running || finished" class="mt-5">
        <div class="flex items-center justify-between text-sm">
            <span class="font-medium text-ink" x-text="finished ? 'Selesai' : 'Memproses…'"></span>
            <span class="tabular-nums text-muted"><span x-text="processed.toLocaleString('id-ID')"></span> ulasan dilabeli</span>
        </div>
        <div class="mt-2 h-3 overflow-hidden rounded-full bg-surface-2">
            <div class="h-full rounded-full bg-gradient-to-r from-brand-500 to-accent-500 transition-all duration-300" :style="`width: ${finished ? 100 : 60}%`" :class="running && 'animate-pulse'"></div>
        </div>
        <p x-cloak x-show="finished" class="mt-2 text-[13px] text-positive-strong dark:text-positive">
            <span x-text="processed.toLocaleString('id-ID')"></span> ulasan berhasil dilabeli dalam <span x-text="elapsed"></span> detik. Memuat ulang…
        </p>
    </div>
    <p x-cloak x-show="error" x-text="error" class="mt-4 rounded-xl bg-negative-soft px-4 py-3 text-sm text-negative-strong dark:bg-negative/15 dark:text-negative"></p>

    <div class="mt-6">
        <x-ui.button icon="label" x-bind:disabled="running || total === 0 || (method === 'lexicon' && !online)" @click="start()">Jalankan Pelabelan</x-ui.button>
    </div>
</section>
