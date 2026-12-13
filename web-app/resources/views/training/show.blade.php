@php
    $pct = fn ($v) => number_format($v * 100, 1, ',', '.').'%';
    $matrix = $model->confusion_matrix;
    $present = array_keys(array_filter($model->class_counts));
@endphp

<x-app-layout>
    <x-slot name="title">Model #{{ $model->id }}</x-slot>

    <div class="space-y-6" x-data>
        <x-ui.page-header :title="'Model #'.$model->id.' · '.$model->algorithmName()" :description="$model->scenario().' · dilatih '.$model->created_at->translatedFormat('d M Y, H.i')">
            <x-slot name="actions">
                @if ($model->is_active)
                    <span class="badge badge-positive px-3 py-1.5 text-[13px]">Model aktif</span>
                @else
                    <form method="POST" action="{{ route('training.activate', $model) }}">@csrf
                        <x-ui.button type="submit" variant="soft" icon="target">Gunakan untuk Prediksi</x-ui.button>
                    </form>
                @endif
                <x-ui.button variant="secondary" :href="route('training.index')" icon="arrow-right" class="[&>svg]:rotate-180">Kembali</x-ui.button>
            </x-slot>
        </x-ui.page-header>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            @foreach ([['Accuracy', $model->accuracy, 'target', 'brand'], ['Precision', $model->precision, 'predict', 'accent'], ['Recall', $model->recall, 'refresh', 'neutral'], ['F1-score', $model->f1, 'trend-up', 'brand'], ['F1 Makro', $model->macro_f1, 'visual', 'accent']] as [$label, $value, $icon, $tone])
                <x-ui.stat :label="$label" :value="$pct($value)" :icon="$icon" :tone="$tone" :hint="in_array($label, ['Precision', 'Recall', 'F1-score']) ? 'berbobot' : ($label === 'F1 Makro' ? 'tiap kelas' : null)" />
            @endforeach
        </section>

        <div class="grid gap-6 xl:grid-cols-2">
            {{-- Confusion matrix --}}
            <section class="card p-6">
                <h3 class="card-title">Confusion Matrix</h3>
                <p class="mt-1 text-sm text-muted">Baris = label sebenarnya, kolom = prediksi model ({{ number_format($model->n_test, 0, ',', '.') }} data uji).</p>

                <div class="mt-5 overflow-x-auto">
                    <table class="mx-auto border-separate border-spacing-1.5 text-center text-sm">
                        <thead>
                            <tr>
                                <th></th>
                                <th colspan="3" class="pb-1 text-xs font-semibold uppercase tracking-wider text-muted">Prediksi</th>
                            </tr>
                            <tr>
                                <th></th>
                                @foreach ($classes as $c)<th class="px-3 pb-1 text-xs font-semibold text-muted">{{ $sentiments[$c] }}</th>@endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($classes as $i => $actual)
                                @php $rowTotal = array_sum($matrix[$i]); @endphp
                                <tr>
                                    <th class="whitespace-nowrap pr-2 text-right text-xs font-semibold text-muted">{{ $i === 0 ? 'Aktual ' : '' }}{{ $sentiments[$actual] }}</th>
                                    @foreach ($classes as $j => $predicted)
                                        @php
                                            $value = $matrix[$i][$j];
                                            $alpha = $rowTotal ? $value / $rowTotal : 0;
                                        @endphp
                                        <td class="h-20 w-24 rounded-xl text-lg font-bold tabular-nums {{ $i === $j ? 'ring-2 ring-brand-500/60' : '' }} {{ $alpha > 0.5 ? 'text-white' : 'text-ink' }}"
                                            style="background-color: {{ $i === $j ? 'rgba(31,79,216,' : 'rgba(240,89,42,' }}{{ number_format(max($alpha, $value ? 0.08 : 0.03) * ($i === $j ? 1 : 1.2), 2, '.', '') }})"
                                            title="{{ $sentiments[$actual] }} diprediksi {{ $sentiments[$predicted] }}: {{ $value }} ({{ $rowTotal ? round($alpha * 100) : 0 }}% dari baris)">
                                            {{ $value }}
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="mt-4 text-center text-[12px] text-muted"><span class="inline-block h-2.5 w-2.5 rounded-sm bg-brand-600 align-middle"></span> benar (diagonal) &nbsp; <span class="inline-block h-2.5 w-2.5 rounded-sm align-middle" style="background:rgba(240,89,42,.8)"></span> salah prediksi &nbsp;·&nbsp; warna menunjukkan proporsi pada baris tersebut</p>
            </section>

            {{-- Per kelas --}}
            <section class="card p-6">
                <h3 class="card-title">Performa per Kelas</h3>
                <div class="thin-scroll mt-4 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="text-xs font-semibold uppercase tracking-wider text-muted">
                            <tr><th class="pb-3">Kelas</th><th class="pb-3 text-right">Precision</th><th class="pb-3 text-right">Recall</th><th class="pb-3 text-right">F1</th><th class="pb-3 text-right">Data uji</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($classes as $c)
                                @php $r = $model->report[$c] ?? null; @endphp
                                <tr>
                                    <td class="py-3"><x-ui.sentiment-badge :sentiment="$c" /></td>
                                    @if ($r && $r['support'] > 0)
                                        <td class="py-3 text-right tabular-nums">{{ $pct($r['precision']) }}</td>
                                        <td class="py-3 text-right tabular-nums">{{ $pct($r['recall']) }}</td>
                                        <td class="py-3 text-right font-semibold tabular-nums text-ink">{{ $pct($r['f1-score']) }}</td>
                                        <td class="py-3 text-right tabular-nums text-muted">{{ (int) $r['support'] }}</td>
                                    @else
                                        <td colspan="4" class="py-3 text-right text-muted">tidak ada di data uji</td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <h4 class="mt-6 text-sm font-semibold text-ink">Konfigurasi</h4>
                <dl class="mt-3 grid grid-cols-2 gap-x-6 gap-y-2.5 text-sm">
                    @foreach ([
                        'Algoritma' => $model->algorithmName(),
                        'Rasio latih : uji' => $model->train_ratio.' : '.(100 - $model->train_ratio),
                        'Data latih / uji' => number_format($model->n_train, 0, ',', '.').' / '.number_format($model->n_test, 0, ',', '.'),
                        'Fitur TF-IDF' => $model->ngram_max === 2 ? 'Unigram + bigram' : 'Unigram',
                        'Jumlah fitur' => number_format($model->n_features, 0, ',', '.'),
                        'Bobot kelas' => $model->balanced ? 'Diseimbangkan' : 'Tidak',
                        'Durasi' => number_format($model->duration_seconds, 2, ',', '.').' detik',
                        'Berkas model' => $model->model_path,
                    ] as $k => $v)
                        <div class="min-w-0"><dt class="text-xs text-muted">{{ $k }}</dt><dd class="truncate font-medium text-ink" title="{{ $v }}">{{ $v }}</dd></div>
                    @endforeach
                </dl>
            </section>
        </div>

        @if ($model->top_features)
            <section class="card p-6">
                <h3 class="card-title">Kata Paling Berpengaruh per Kelas</h3>
                <p class="mt-1 text-sm text-muted">Fitur TF-IDF dengan bobot tertinggi untuk masing-masing kelas.</p>
                <div class="mt-4 grid gap-5 md:grid-cols-3">
                    @foreach ($classes as $c)
                        @if (! empty($model->top_features[$c]))
                            <div>
                                <x-ui.sentiment-badge :sentiment="$c" />
                                <div class="mt-3 flex flex-wrap gap-1.5">
                                    @foreach ($model->top_features[$c] as $word)
                                        <span class="rounded-md bg-surface-2 px-2 py-0.5 text-[13px] text-ink ring-1 ring-line">{{ $word }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    <x-ui.confirm-modal />
    <x-ui.toast />
</x-app-layout>
