@php
    $pct = fn ($v) => number_format($v * 100, 1, ',', '.').'%';
    $dot = ['positive' => 'bg-positive', 'neutral' => 'bg-neutral', 'negative' => 'bg-negative'];
@endphp

<x-app-layout>
    <x-slot name="title">Pelatihan & Evaluasi</x-slot>
    <x-slot name="subtitle">Latih model klasifikasi sentimen dengan TF-IDF lalu bandingkan performanya.</x-slot>

    <div class="space-y-6" x-data>
        <x-ui.page-header title="Pelatihan & Evaluasi Model" description="Pilih algoritma dan rasio data latih:uji, lalu bandingkan hasil dari beberapa skenario.">
            <x-slot name="actions">
                @if ($active)
                    <span class="badge badge-positive whitespace-nowrap px-3 py-1.5 text-[13px]">
                        <x-icon name="target" class="h-4 w-4" /> Model aktif: #{{ $active->id }} {{ $active->scenario() }}
                    </span>
                @endif
            </x-slot>
        </x-ui.page-header>

        <div class="grid gap-6 xl:grid-cols-[1fr_1.4fr]">
            {{-- Kesiapan data --}}
            <section class="card p-6">
                <h3 class="card-title">Data Latih</h3>
                <p class="mt-1 text-sm text-muted">Ulasan yang sudah dilabel dan sudah dipreprocessing.</p>

                <p class="mt-4 text-3xl font-bold tracking-tight text-ink">{{ number_format($readiness['total'], 0, ',', '.') }} <span class="text-base font-medium text-muted">ulasan</span></p>

                <dl class="mt-4 space-y-3">
                    @foreach ($readiness['counts'] as $key => $n)
                        <div>
                            <div class="flex items-center justify-between text-sm">
                                <dt class="flex items-center gap-2 text-ink"><span class="h-2.5 w-2.5 rounded-full {{ $dot[$key] }}"></span>{{ \App\Models\Label::SENTIMENTS[$key] }}</dt>
                                <dd class="tabular-nums text-muted"><span class="font-semibold text-ink">{{ number_format($n, 0, ',', '.') }}</span> · {{ $readiness['total'] ? number_format($n / $readiness['total'] * 100, 1, ',', '.') : 0 }}%</dd>
                            </div>
                            <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-surface-2">
                                <div class="h-full rounded-full {{ $dot[$key] }}" style="width: {{ $readiness['total'] ? $n / $readiness['total'] * 100 : 0 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </dl>

                @unless ($readiness['ready'])
                    <div class="mt-5 rounded-xl bg-neutral-soft px-4 py-3 text-[13px] leading-relaxed text-neutral-strong dark:bg-neutral/15 dark:text-neutral">
                        @foreach ($readiness['issues'] as $issue)<p>{{ $issue }}</p>@endforeach
                        <p class="mt-1.5"><a href="{{ route('labeling.index') }}" class="font-semibold underline">Buka halaman Pelabelan</a></p>
                    </div>
                @endunless
            </section>

            {{-- Form pelatihan --}}
            <section class="card p-6">
                <h3 class="card-title">Skenario Pelatihan</h3>

                <form method="POST" action="{{ route('training.store') }}" class="mt-4 space-y-5" x-data="{ busy: false, algorithm: '{{ old('algorithm', 'naive_bayes') }}' }" @submit="busy = true">
                    @csrf

                    <div class="grid gap-3 sm:grid-cols-3" role="radiogroup" aria-label="Algoritma">
                        @foreach ([['naive_bayes', 'Naive Bayes', 'Cepat dan stabil untuk teks.'], ['svm', 'SVM', 'Linear SVM, umumnya paling akurat.'], ['both', 'Keduanya', 'Dilatih dengan pembagian data sama untuk dibandingkan.']] as [$value, $name, $desc])
                            <label class="cursor-pointer rounded-xl p-4 ring-1 transition" :class="algorithm === '{{ $value }}' ? 'bg-brand-50 ring-2 ring-brand-500 dark:bg-brand-600/10' : 'bg-surface ring-line hover:bg-surface-2'">
                                <input type="radio" name="algorithm" value="{{ $value }}" x-model="algorithm" class="sr-only">
                                <span class="block text-[15px] font-semibold text-ink">{{ $name }}</span>
                                <span class="mt-0.5 block text-[12.5px] leading-relaxed text-muted">{{ $desc }}</span>
                            </label>
                        @endforeach
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.field label="Rasio data latih : uji" for="ratio" name="ratio">
                            <x-ui.select id="ratio" name="ratio" :selected="old('ratio', 80)" :options="[70 => '70 : 30', 80 => '80 : 20', 90 => '90 : 10']" />
                        </x-ui.field>
                        <x-ui.field label="Fitur TF-IDF" for="ngram" name="ngram">
                            <x-ui.select id="ngram" name="ngram" :selected="old('ngram', 1)" :options="[1 => 'Unigram (1 kata)', 2 => 'Unigram + Bigram (1–2 kata)']" />
                        </x-ui.field>
                    </div>

                    <label class="flex cursor-pointer items-start gap-3 rounded-xl bg-surface-2 px-4 py-3 ring-1 ring-line">
                        <input type="checkbox" name="balanced" value="1" @checked(old('balanced')) class="mt-0.5 rounded border-line text-brand-600 focus:ring-brand-500">
                        <span>
                            <span class="block text-sm font-semibold text-ink">Seimbangkan bobot kelas</span>
                            <span class="block text-[12.5px] leading-relaxed text-muted">Memberi bobot lebih pada kelas yang jumlahnya sedikit. Disarankan bila distribusi label timpang.</span>
                        </span>
                    </label>

                    @error('train')
                        <p class="rounded-xl bg-negative-soft px-4 py-3 text-sm text-negative-strong dark:bg-negative/15 dark:text-negative">{{ $message }}</p>
                    @enderror

                    <div class="flex items-center justify-between gap-3">
                        <p class="text-[12.5px] text-muted">Pembagian data diacak tetap (seed 42) dan terstratifikasi, sehingga hasilnya dapat diulang.</p>
                        <x-ui.button type="submit" icon="training" x-bind:disabled="busy || {{ $readiness['ready'] ? 'false' : 'true' }}">
                            <span x-text="busy ? 'Melatih…' : 'Latih Model'"></span>
                        </x-ui.button>
                    </div>
                </form>
            </section>
        </div>

        @if ($models->total() > 0)
            @if ($chart->count() > 1)
                <section class="card p-6">
                    <h3 class="card-title">Perbandingan Skenario</h3>
                    <p class="mt-1 text-sm text-muted">Accuracy, F1-score berbobot, dan F1-score makro untuk setiap model yang pernah dilatih.</p>
                    <div id="training-chart" class="mt-3"></div>
                    <script type="application/json" id="training-chart-data">@json($chart)</script>
                </section>
            @endif

            <section class="card overflow-hidden">
                <div class="border-b border-line px-6 py-4"><h3 class="card-title">Riwayat Pelatihan</h3></div>
                <div class="thin-scroll overflow-x-auto">
                    <table class="w-full min-w-[1080px] text-left text-sm">
                        <thead class="border-b border-line bg-surface-2 text-xs font-semibold uppercase tracking-wider text-muted">
                            <tr>
                                <th class="px-5 py-3.5">Model</th>
                                <th class="px-3 py-3.5">Latih / Uji</th>
                                <th class="px-3 py-3.5 text-right">Accuracy</th>
                                <th class="px-3 py-3.5 text-right">Precision</th>
                                <th class="px-3 py-3.5 text-right">Recall</th>
                                <th class="px-3 py-3.5 text-right">F1</th>
                                <th class="px-3 py-3.5 text-right">F1 Makro</th>
                                <th class="px-3 py-3.5">Waktu</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($models as $m)
                                <tr class="align-middle transition hover:bg-surface-2/60">
                                    <td class="px-5 py-4">
                                        <a href="{{ route('training.show', $m) }}" class="font-semibold text-ink hover:text-brand-600 dark:hover:text-brand-300">#{{ $m->id }} · {{ $m->scenario() }}</a>
                                        @if ($m->is_active)<span class="badge badge-positive ml-2">Aktif</span>@endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-4 tabular-nums text-muted">{{ number_format($m->n_train, 0, ',', '.') }} / {{ number_format($m->n_test, 0, ',', '.') }}</td>
                                    <td class="px-3 py-4 text-right font-semibold tabular-nums text-ink">{{ $pct($m->accuracy) }}</td>
                                    <td class="px-3 py-4 text-right tabular-nums text-ink/90">{{ $pct($m->precision) }}</td>
                                    <td class="px-3 py-4 text-right tabular-nums text-ink/90">{{ $pct($m->recall) }}</td>
                                    <td class="px-3 py-4 text-right tabular-nums text-ink/90">{{ $pct($m->f1) }}</td>
                                    <td class="px-3 py-4 text-right font-semibold tabular-nums text-brand-700 dark:text-brand-300">{{ $pct($m->macro_f1) }}</td>
                                    <td class="whitespace-nowrap px-3 py-4 text-muted">{{ $m->created_at->translatedFormat('d M Y, H.i') }}</td>
                                    <td class="px-5 py-4">
                                        <div class="flex justify-end gap-1">
                                            @unless ($m->is_active)
                                                <form method="POST" action="{{ route('training.activate', $m) }}">@csrf
                                                    <x-ui.button type="submit" variant="soft" size="sm">Aktifkan</x-ui.button>
                                                </form>
                                            @endunless
                                            <x-ui.button variant="secondary" size="sm" :href="route('training.show', $m)">Detail</x-ui.button>
                                            <button type="button" class="icon-btn icon-btn-danger" title="Hapus model" aria-label="Hapus model"
                                                    @click="$dispatch('confirm', { action: '{{ route('training.destroy', $m) }}', title: 'Hapus model #{{ $m->id }}?', message: 'Riwayat evaluasi dan file model dihapus permanen.' })"><x-icon name="trash" class="h-[18px] w-[18px]" /></button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($models->hasPages())
                    <div class="border-t border-line px-5 py-4"><x-ui.pagination :paginator="$models" /></div>
                @endif
            </section>
        @else
            <section class="card"><x-ui.empty-state icon="training" title="Belum ada model yang dilatih">Atur skenario di atas lalu tekan <strong>Latih Model</strong>.</x-ui.empty-state></section>
        @endif
    </div>

    @if ($chart->count() > 1)
        @push('scripts')
            @vite('resources/js/pages/training.js')
        @endpush
    @endif

    <x-ui.confirm-modal />
    <x-ui.toast />
</x-app-layout>
