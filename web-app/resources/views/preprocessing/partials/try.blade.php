{{-- Panel "Coba Teks": menampilkan hasil tiap tahap untuk satu kalimat. Logika di resources/js/components/preprocess-try.js --}}
<section class="card p-6"
         x-data="preprocessTry({ url: '{{ route('preprocessing.preview') }}', stages: @js($stages) })">
    <h3 class="card-title">Coba Teks</h3>
    <p class="mt-1 text-sm text-muted">Ketik satu kalimat ulasan untuk melihat perubahannya di setiap tahap.</p>

    <form class="mt-4" @submit.prevent="run()">
        <x-ui.textarea x-model="text" rows="3" maxlength="2000" placeholder="Contoh: Pelayanannya GAK ramah bgt, antrian lama sampe 3 jam!! 😡" />
        <div class="mt-3 flex items-center justify-between gap-3">
            <p x-cloak x-show="error" x-text="error" class="text-[13px] text-negative-strong dark:text-negative"></p>
            <x-ui.button type="submit" icon="search" class="ml-auto" x-bind:disabled="loading">
                <span x-text="loading ? 'Memproses…' : 'Lihat Tahapan'"></span>
            </x-ui.button>
        </div>
    </form>

    <ol x-cloak x-show="result" class="thin-scroll mt-5 max-h-80 space-y-3 overflow-y-auto pr-1">
        <template x-for="(label, key, index) in stages" :key="key">
            <li class="flex gap-3">
                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand-700 dark:bg-brand-600/15 dark:text-brand-300" x-text="Object.keys(stages).indexOf(key) + 1"></span>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-semibold uppercase tracking-wide text-muted" x-text="label"></p>
                    <template x-if="Array.isArray(result?.[key])">
                        <div class="mt-1 flex flex-wrap gap-1.5">
                            <template x-for="(token, i) in result[key]" :key="i">
                                <span class="rounded-md bg-surface-2 px-2 py-0.5 text-[13px] text-ink ring-1 ring-line" x-text="token"></span>
                            </template>
                            <span x-show="result[key].length === 0" class="text-[13px] italic text-muted">(kosong)</span>
                        </div>
                    </template>
                    <template x-if="!Array.isArray(result?.[key])">
                        <p class="mt-1 break-words text-sm text-ink" x-text="result?.[key] || '(kosong)'"></p>
                    </template>
                </div>
            </li>
        </template>
    </ol>
</section>
