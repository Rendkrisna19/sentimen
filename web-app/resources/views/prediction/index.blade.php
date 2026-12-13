@php
    $pct = fn ($v) => number_format($v * 100, 1, ',', '.').'%';
    $bar = ['positive' => 'bg-positive', 'neutral' => 'bg-neutral', 'negative' => 'bg-negative'];
@endphp

<x-app-layout>
    <x-slot name="title">Prediksi Sentimen</x-slot>
    <x-slot name="subtitle">Prediksi sentimen ulasan baru dengan model yang sedang aktif.</x-slot>

    <div class="space-y-6" x-data>
        <x-ui.page-header title="Prediksi Sentimen" description="Cek sentimen satu kalimat ulasan, atau unggah file untuk memprediksi banyak ulasan sekaligus." />

        @if ($model)
            <section class="card flex flex-wrap items-center gap-x-8 gap-y-3 px-6 py-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-accent-50 text-accent-600 dark:bg-accent-500/15 dark:text-accent-300"><x-icon name="target" /></span>
                    <div>
                        <p class="text-xs font-medium text-muted">Model aktif</p>
                        <p class="text-[15px] font-semibold text-ink">#{{ $model->id }} · {{ $model->scenario() }}</p>
                    </div>
                </div>
                <dl class="flex flex-wrap gap-x-8 gap-y-1 text-sm">
                    <div><dt class="text-xs text-muted">Accuracy</dt><dd class="font-semibold text-ink">{{ $pct($model->accuracy) }}</dd></div>
                    <div><dt class="text-xs text-muted">F1 Makro</dt><dd class="font-semibold text-ink">{{ $pct($model->macro_f1) }}</dd></div>
                    <div><dt class="text-xs text-muted">Dilatih</dt><dd class="font-semibold text-ink">{{ $model->created_at->translatedFormat('d M Y') }}</dd></div>
                </dl>
                <span class="ml-auto" x-data="{ online: null }" x-init="axios.get('{{ route('ml.status') }}').then(r => online = r.data.online).catch(() => online = false)">
                    <span class="badge whitespace-nowrap" :class="online === null ? 'bg-surface-2 text-muted ring-1 ring-inset ring-line' : online ? 'badge-positive' : 'badge-negative'">
                        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                        <span x-text="online === null ? 'Memeriksa layanan ML…' : online ? 'Layanan ML aktif' : 'Layanan ML mati'"></span>
                    </span>
                </span>
            </section>
        @else
            <p class="flex gap-3 rounded-xl bg-neutral-soft px-5 py-4 text-sm text-neutral-strong dark:bg-neutral/15 dark:text-neutral">
                <x-icon name="alert" class="mt-0.5 h-5 w-5 shrink-0" />
                <span>Belum ada model aktif, sehingga prediksi belum bisa dilakukan.
                    @if ($isAdmin)<a href="{{ route('training.index') }}" class="font-semibold underline">Latih dan aktifkan model</a> pada menu Pelatihan & Evaluasi.
                    @else Hubungi Admin untuk melatih dan mengaktifkan model.@endif</span>
            </p>
        @endif

        <div class="grid gap-6 xl:grid-cols-2">
            {{-- Prediksi satu kalimat. Logika di resources/js/components/predict-single.js --}}
            <section class="card p-6"
                     x-data="predictSingle({ url: '{{ route('prediction.single') }}', history: @js($recent), algorithm: @js($model?->algorithm) })">
                <h3 class="card-title">Satu Kalimat</h3>
                <p class="mt-1 text-sm text-muted">Tulis ulasan, lalu lihat label sentimen beserta tingkat keyakinannya.</p>

                <form class="mt-4" @submit.prevent="run()">
                    <x-ui.textarea x-model="text" rows="4" maxlength="2000" placeholder="Contoh: Pelayanan dokternya ramah, tapi antrian pendaftaran lama sekali." />
                    <div class="mt-3 flex items-center justify-between gap-3">
                        <p x-cloak x-show="error" x-text="error" class="text-[13px] text-negative-strong dark:text-negative"></p>
                        <x-ui.button type="submit" icon="predict" class="ml-auto" x-bind:disabled="loading || {{ $model ? 'false' : 'true' }}">
                            <span x-text="loading ? 'Memprediksi…' : 'Prediksi'"></span>
                        </x-ui.button>
                    </div>
                </form>

                <div x-cloak x-show="result" class="mt-5 rounded-2xl bg-surface-2 p-5 ring-1 ring-line">
                    <template x-if="result">
                        <div>
                            <div class="flex flex-wrap items-center gap-3">
                                <span class="badge px-3 py-1 text-sm" :class="badgeClass(result.sentiment)" x-text="result.sentiment ? labels[result.sentiment] : 'Tidak dapat diprediksi'"></span>
                                <span x-show="result.confidence !== null" class="text-sm text-muted">keyakinan <strong class="text-ink" x-text="pct(result.confidence)"></strong></span>
                            </div>
                            <p x-show="!result.sentiment" class="mt-2 text-[13px] text-muted">Tidak ada kata bermakna setelah preprocessing (mis. hanya emoji, angka, atau kata umum).</p>
                            <p x-show="result.confidence !== null && result.confidence < 0.6" class="mt-3 flex gap-2 rounded-xl bg-neutral-soft px-3 py-2 text-[13px] leading-relaxed text-neutral-strong dark:bg-neutral/15 dark:text-neutral">
                                <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" /><span>Keyakinan rendah: kata-kata pada kalimat ini jarang ada di data latih, jadi hasilnya perlu dicek manual.</span>
                            </p>
                            <div x-show="result.probabilities" class="mt-4 space-y-2.5">
                                <template x-for="key in ['positive', 'neutral', 'negative']" :key="key">
                                    <div class="flex items-center gap-3 text-sm">
                                        <span class="w-14 text-muted" x-text="labels[key]"></span>
                                        <span class="h-2.5 flex-1 overflow-hidden rounded-full bg-surface"><span class="block h-full rounded-full transition-all" :class="barClass(key)" :style="`width: ${(result.probabilities?.[key] ?? 0) * 100}%`"></span></span>
                                        <span class="w-14 text-right tabular-nums text-ink" x-text="pct(result.probabilities?.[key] ?? 0)"></span>
                                    </div>
                                </template>
                            </div>
                            <p x-show="algorithm === 'svm' && result.probabilities" class="mt-3 text-[12px] leading-relaxed text-muted">Model SVM tidak menghasilkan probabilitas asli; angka di atas adalah perkiraan tingkat keyakinan dari skor keputusan.</p>
                            <div x-show="result.tokens?.length" class="mt-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Kata yang dipakai model</p>
                                <div class="mt-1.5 flex flex-wrap gap-1.5">
                                    <template x-for="(token, i) in result.tokens" :key="i"><span class="rounded-md bg-surface px-2 py-0.5 text-[13px] text-ink ring-1 ring-line" x-text="token"></span></template>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <div x-cloak x-show="history.length" class="mt-6">
                    <div class="flex items-center justify-between">
                        <h4 class="text-sm font-semibold text-ink">Riwayat Terbaru</h4>
                        <button type="button" class="text-[13px] font-semibold text-muted hover:text-negative-strong"
                                @click="$dispatch('confirm', { action: '{{ route('prediction.singles.clear') }}', title: 'Hapus riwayat prediksi kalimat?', message: 'Seluruh riwayat prediksi kalimat milik Anda dihapus.' })">Hapus riwayat</button>
                    </div>
                    <ul class="mt-3 divide-y divide-line">
                        <template x-for="item in history" :key="item.id">
                            <li class="flex items-start gap-3 py-3">
                                <span class="badge mt-0.5 shrink-0 whitespace-nowrap" :class="badgeClass(item.sentiment)" x-text="item.sentiment ? labels[item.sentiment] : 'Kosong'"></span>
                                <p class="line-clamp-2 min-w-0 flex-1 text-sm text-ink/90" x-text="item.text"></p>
                                <span class="shrink-0 text-xs text-muted" x-text="item.confidence !== null ? pct(item.confidence) : ''"></span>
                            </li>
                        </template>
                    </ul>
                </div>
            </section>

            {{-- Prediksi massal --}}
            <section class="card p-6" x-data="{ fileName: '', drag: false, busy: false }">
                <h3 class="card-title">Banyak Ulasan (File)</h3>
                <p class="mt-1 text-sm text-muted">Unggah CSV atau Excel, lalu unduh hasilnya. Maksimal {{ number_format(\App\Services\Prediction\PredictionFileReader::MAX_ROWS, 0, ',', '.') }} ulasan per file.</p>

                <form method="POST" action="{{ route('prediction.bulk') }}" enctype="multipart/form-data" class="mt-4 space-y-4" @submit="busy = true">
                    @csrf
                    <x-ui.field name="file" bag="bulk">
                        <label for="bulk-file"
                               @dragover.prevent="drag = true" @dragleave.prevent="drag = false"
                               @drop.prevent="drag = false; $refs.file.files = $event.dataTransfer.files; fileName = $refs.file.files[0]?.name ?? ''"
                               :class="drag ? 'border-brand-500 bg-brand-50 dark:bg-brand-600/10' : 'border-line hover:border-brand-400 hover:bg-surface-2'"
                               class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed px-4 py-9 text-center transition">
                            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-brand-600 dark:bg-brand-600/15 dark:text-brand-300"><x-icon name="upload" class="h-6 w-6" /></span>
                            <span class="mt-3 text-sm font-semibold text-ink" x-text="fileName || 'Klik untuk memilih file atau tarik ke sini'"></span>
                            <span class="mt-1 text-xs text-muted">.csv, .xlsx, .xls · maksimal 5 MB</span>
                            <input id="bulk-file" x-ref="file" type="file" name="file" accept=".csv,.txt,.xlsx,.xls" class="sr-only" @change="fileName = $event.target.files[0]?.name ?? ''">
                        </label>
                    </x-ui.field>

                    <ul class="space-y-1.5 rounded-xl bg-surface-2 px-4 py-3 text-[13px] leading-relaxed text-muted">
                        <li>• Beri judul kolom teks <code class="text-ink">ulasan</code> atau <code class="text-ink">text</code>, atau pakai file satu kolom tanpa judul.</li>
                        <li>• <a href="{{ asset('templates/contoh-prediksi.csv') }}" download class="font-semibold text-brand-600 underline dark:text-brand-300">Unduh contoh file</a></li>
                    </ul>

                    <div class="flex justify-end">
                        <x-ui.button type="submit" icon="predict" x-bind:disabled="busy || !fileName || {{ $model ? 'false' : 'true' }}">
                            <span x-text="busy ? 'Memprediksi…' : 'Prediksi File'"></span>
                        </x-ui.button>
                    </div>
                </form>
            </section>
        </div>

        <section class="card overflow-hidden">
            <div class="border-b border-line px-6 py-4"><h3 class="card-title">Hasil Prediksi File</h3></div>
            @if ($batches->isEmpty())
                <x-ui.empty-state icon="predict" title="Belum ada prediksi file">Hasil unggahan Anda akan muncul di sini dan dapat diunduh kembali.</x-ui.empty-state>
            @else
                <div class="thin-scroll overflow-x-auto">
                    <table class="w-full min-w-[860px] text-left text-sm">
                        <thead class="border-b border-line bg-surface-2 text-xs font-semibold uppercase tracking-wider text-muted">
                            <tr>
                                <th class="px-5 py-3.5">File</th>
                                @if ($isAdmin)<th class="px-3 py-3.5">Oleh</th>@endif
                                <th class="px-3 py-3.5">Waktu</th>
                                <th class="px-3 py-3.5 text-right">Ulasan</th>
                                <th class="w-52 px-3 py-3.5">Komposisi</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($batches as $b)
                                <tr class="align-middle transition hover:bg-surface-2/60">
                                    <td class="max-w-xs px-5 py-4"><a href="{{ route('prediction.batch', $b) }}" class="block truncate font-semibold text-ink hover:text-brand-600 dark:hover:text-brand-300" title="{{ $b->name }}">{{ $b->name }}</a></td>
                                    @if ($isAdmin)<td class="px-3 py-4 text-muted">{{ $b->user?->name }}</td>@endif
                                    <td class="whitespace-nowrap px-3 py-4 text-muted">{{ $b->created_at->translatedFormat('d M Y, H.i') }}</td>
                                    <td class="px-3 py-4 text-right font-semibold tabular-nums text-ink">{{ number_format($b->total, 0, ',', '.') }}</td>
                                    <td class="px-3 py-4">
                                        <div class="flex h-2.5 overflow-hidden rounded-full bg-surface-2" title="Positif {{ $b->positive }} · Netral {{ $b->neutral }} · Negatif {{ $b->negative }}">
                                            @foreach (['positive', 'neutral', 'negative'] as $k)
                                                <div class="{{ $bar[$k] }}" style="width: {{ $b->total ? $b->{$k} / $b->total * 100 : 0 }}%"></div>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex justify-end gap-1">
                                            <x-ui.button variant="secondary" size="sm" :href="route('prediction.batch', $b)">Lihat</x-ui.button>
                                            <x-ui.button variant="soft" size="sm" :href="route('prediction.download', [$b, 'csv'])">CSV</x-ui.button>
                                            <x-ui.button variant="soft" size="sm" :href="route('prediction.download', [$b, 'xlsx'])">Excel</x-ui.button>
                                            <button type="button" class="icon-btn icon-btn-danger" title="Hapus" aria-label="Hapus hasil"
                                                    @click="$dispatch('confirm', { action: '{{ route('prediction.batch.destroy', $b) }}', title: 'Hapus hasil prediksi?', message: '{{ e(addslashes(Str::limit($b->name, 60))) }} beserta seluruh barisnya dihapus.' })"><x-icon name="trash" class="h-[18px] w-[18px]" /></button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($batches->hasPages())<div class="border-t border-line px-5 py-4"><x-ui.pagination :paginator="$batches" /></div>@endif
            @endif
        </section>
    </div>

    @push('scripts')@vite('resources/js/pages/prediction.js')@endpush
    <x-ui.confirm-modal />
    <x-ui.toast />
</x-app-layout>
