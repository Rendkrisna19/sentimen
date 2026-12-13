{{-- Panel proses. Logikanya ada di resources/js/components/preprocess-runner.js --}}
<section class="card p-6"
         x-data="preprocessRunner({ runUrl: '{{ route('preprocessing.run') }}', statusUrl: '{{ route('preprocessing.status') }}', total: {{ $stats['total'] }}, pending: {{ $stats['pending'] }} })">
    <div class="flex items-start justify-between gap-4">
        <div>
            <h3 class="card-title">Jalankan Preprocessing</h3>
            <p class="mt-1 text-sm text-muted">Diproses oleh layanan Python (Sastrawi), per batch {{ \App\Services\Preprocessing\PreprocessingService::BATCH_SIZE }} ulasan.</p>
        </div>

        <span class="badge shrink-0 whitespace-nowrap"
              :class="online === null ? 'bg-surface-2 text-muted ring-1 ring-inset ring-line' : online ? 'badge-positive' : 'badge-negative'">
            <span class="h-1.5 w-1.5 rounded-full bg-current" :class="online === null && 'animate-pulse'"></span>
            <span x-text="online === null ? 'Memeriksa layanan ML…' : online ? 'Layanan ML aktif' : 'Layanan ML mati'"></span>
        </span>
    </div>

    <div x-cloak x-show="online === false" class="mt-4 rounded-xl bg-negative-soft px-4 py-3 text-sm text-negative-strong dark:bg-negative/15 dark:text-negative">
        <p class="font-semibold">Layanan ML belum berjalan.</p>
        <p class="mt-1 text-[13px] leading-relaxed">
            Jalankan <code class="rounded bg-black/10 px-1.5 py-0.5 dark:bg-white/10">ml-service\run.bat</code> pada terminal terpisah,
            lalu <button type="button" class="font-semibold underline" @click="checkStatus()">periksa lagi</button>.
        </p>
    </div>

    {{-- Progress --}}
    <div x-cloak x-show="running || finished" class="mt-5">
        <div class="flex items-center justify-between text-sm">
            <span class="font-medium text-ink" x-text="finished ? 'Selesai' : 'Memproses…'"></span>
            <span class="tabular-nums text-muted"><span x-text="processed.toLocaleString('id-ID')"></span> / <span x-text="target.toLocaleString('id-ID')"></span> ulasan</span>
        </div>
        <div class="mt-2 h-3 overflow-hidden rounded-full bg-surface-2">
            <div class="h-full rounded-full bg-gradient-to-r from-brand-500 to-accent-500 transition-all duration-300" :style="`width: ${percent}%`"></div>
        </div>
        <p x-cloak x-show="finished" class="mt-2 text-[13px] text-positive-strong dark:text-positive">
            Berhasil memproses <span x-text="processed.toLocaleString('id-ID')"></span> ulasan dalam <span x-text="elapsed"></span> detik. Memuat ulang…
        </p>
    </div>

    <p x-cloak x-show="error" x-text="error" class="mt-4 rounded-xl bg-negative-soft px-4 py-3 text-sm text-negative-strong dark:bg-negative/15 dark:text-negative"></p>

    <div class="mt-6 flex flex-wrap gap-3">
        <x-ui.button icon="predict" x-bind:disabled="running || !online || pending === 0" @click="start(false)">
            <span>Proses Ulasan Baru <span class="opacity-80" x-text="`(${pending.toLocaleString('id-ID')})`"></span></span>
        </x-ui.button>
        <x-ui.button variant="secondary" icon="reset" x-bind:disabled="running || !online || total === 0" @click="start(true)">Proses Ulang Semua</x-ui.button>
    </div>
</section>
