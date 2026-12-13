{{-- Modal import CSV/Excel. Terbuka otomatis kembali bila validasi gagal. --}}
<div x-data="{ open: {{ $errors->hasBag('import') ? 'true' : 'false' }}, fileName: '', busy: false, drag: false }"
     @open-import.window="open = true" @keydown.escape.window="open = false"
     x-show="open" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true">
    <div x-show="open" x-transition.opacity class="absolute inset-0 bg-navy-950/60 backdrop-blur-sm" @click="open = false"></div>

    <div x-show="open" x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="scale-95 opacity-0"
         class="card relative w-full max-w-lg p-6 sm:p-7">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h3 class="text-lg font-semibold text-ink">Impor Data Ulasan</h3>
                <p class="mt-1 text-sm text-muted">Format CSV atau Excel hasil pengumpulan ulasan Google Maps.</p>
            </div>
            <button type="button" @click="open = false" class="rounded-lg p-1.5 text-muted hover:bg-surface-2" aria-label="Tutup"><x-icon name="x" /></button>
        </div>

        <form method="POST" action="{{ route('reviews.import') }}" enctype="multipart/form-data" class="mt-6 space-y-5" @submit="busy = true">
            @csrf

            <x-ui.field name="file" bag="import">
                <label for="import-file"
                       @dragover.prevent="drag = true" @dragleave.prevent="drag = false"
                       @drop.prevent="drag = false; $refs.file.files = $event.dataTransfer.files; fileName = $refs.file.files[0]?.name ?? ''"
                       :class="drag ? 'border-brand-500 bg-brand-50 dark:bg-brand-600/10' : 'border-line hover:border-brand-400 hover:bg-surface-2'"
                       class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed px-4 py-8 text-center transition">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-brand-600 dark:bg-brand-600/15 dark:text-brand-300">
                        <x-icon name="upload" class="h-6 w-6" />
                    </span>
                    <span class="mt-3 text-sm font-semibold text-ink" x-text="fileName || 'Klik untuk memilih file atau tarik ke sini'"></span>
                    <span class="mt-1 text-xs text-muted">.csv, .xlsx, .xls · maksimal 20 MB</span>
                    <input id="import-file" x-ref="file" type="file" name="file" accept=".csv,.txt,.xlsx,.xls" class="sr-only"
                           @change="fileName = $event.target.files[0]?.name ?? ''">
                </label>
            </x-ui.field>

            <x-ui.field label="Tanggal pengambilan data" for="collected_at" name="collected_at" bag="import"
                        hint="Dipakai untuk mengubah tanggal relatif Google Maps (misalnya “3 bulan lalu”) menjadi perkiraan tanggal.">
                <x-ui.input id="collected_at" name="collected_at" type="date" :value="old('collected_at', now()->toDateString())" :max="now()->toDateString()" :invalid="$errors->import->has('collected_at')" />
            </x-ui.field>

            <ul class="space-y-1.5 rounded-xl bg-surface-2 px-4 py-3 text-[13px] text-muted">
                <li>• Format hasil scraper (kolom <code class="text-ink">snippet</code>, <code class="text-ink">rating</code>, <code class="text-ink">date</code>) dikenali otomatis.</li>
                <li>• Data duplikat (nama dan isi ulasan sama) dilewati.</li>
            </ul>

            <div class="flex justify-end gap-2 pt-1">
                <x-ui.button variant="secondary" @click="open = false">Batal</x-ui.button>
                <x-ui.button type="submit" icon="upload" x-bind:disabled="busy || !fileName">
                    <span x-text="busy ? 'Memproses...' : 'Impor'"></span>
                </x-ui.button>
            </div>
        </form>
    </div>
</div>
