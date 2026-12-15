@php
    $scales = [
        'Brand (utama)' => ['brand', [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950], 600],
        'Accent (pendamping)' => ['accent', [50, 100, 200, 300, 400, 500, 600, 700, 800, 900], 500],
    ];
    $hex = [
        'brand' => [50 => '#EEF3FF', 100 => '#DCE6FE', 200 => '#B9CCFD', 300 => '#8AA9FA', 400 => '#5B82F4', 500 => '#3461EA', 600 => '#1F4FD8', 700 => '#1A40B0', 800 => '#1A378C', 900 => '#1B316F', 950 => '#121E43'],
        'accent' => [50 => '#EBFBF7', 100 => '#CFF5EB', 200 => '#A2EBD9', 300 => '#68DAC2', 400 => '#33C2A7', 500 => '#16A68D', 600 => '#0E8573', 700 => '#106A5D', 800 => '#12554B', 900 => '#13463F'],
    ];
    // Kelas ditulis lengkap agar terbaca oleh Tailwind saat build.
    $swatchClass = [
        'brand' => [50 => 'bg-brand-50', 100 => 'bg-brand-100', 200 => 'bg-brand-200', 300 => 'bg-brand-300', 400 => 'bg-brand-400', 500 => 'bg-brand-500', 600 => 'bg-brand-600', 700 => 'bg-brand-700', 800 => 'bg-brand-800', 900 => 'bg-brand-900', 950 => 'bg-brand-950'],
        'accent' => [50 => 'bg-accent-50', 100 => 'bg-accent-100', 200 => 'bg-accent-200', 300 => 'bg-accent-300', 400 => 'bg-accent-400', 500 => 'bg-accent-500', 600 => 'bg-accent-600', 700 => 'bg-accent-700', 800 => 'bg-accent-800', 900 => 'bg-accent-900'],
    ];
    $sentiments = [
        ['Positif', 'bg-positive', 'bg-positive-soft', 'badge-positive', '#22B07D', 'Ulasan bernada puas, pujian.'],
        ['Netral', 'bg-neutral', 'bg-neutral-soft', 'badge-neutral', '#F4B740', 'Ulasan informatif tanpa emosi kuat.'],
        ['Negatif', 'bg-negative', 'bg-negative-soft', 'badge-negative', '#F0592A', 'Keluhan dan kritik layanan.'],
    ];
@endphp

<x-app-layout>
    <x-slot name="title">Panduan Gaya</x-slot>
    <x-slot name="subtitle">Acuan warna, tipografi, dan komponen agar tampilan seluruh halaman konsisten.</x-slot>

    <div class="space-y-6">
        {{-- Skala warna --}}
        @foreach ($scales as $title => [$key, $steps, $main])
            <section class="card p-6">
                <div class="flex items-baseline justify-between">
                    <h3 class="card-title">{{ $title }}</h3>
                    <code class="text-xs text-muted">{{ $key }}-{{ $main }} = {{ $hex[$key][$main] }}</code>
                </div>
                <div class="mt-4 grid grid-cols-4 gap-3 sm:grid-cols-6 lg:grid-cols-11">
                    @foreach ($steps as $step)
                        <div>
                            <div @class(['h-16 rounded-lg ring-1 ring-line', $swatchClass[$key][$step], 'ring-2 ring-offset-2 ring-offset-surface !ring-ink' => $step === $main])></div>
                            <p class="mt-2 text-xs font-semibold text-ink">{{ $step }}</p>
                            <p class="text-[11px] uppercase text-muted">{{ $hex[$key][$step] }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach

        {{-- Warna sentimen --}}
        <section class="card p-6">
            <h3 class="card-title">Warna Sentimen</h3>
            <p class="mt-1 text-sm text-muted">Dipakai konsisten di badge, grafik, tabel, dan laporan PDF.</p>
            <div class="mt-4 grid gap-4 md:grid-cols-3">
                @foreach ($sentiments as [$label, $solid, $soft, $badge, $code, $desc])
                    <div class="overflow-hidden rounded-xl ring-1 ring-line">
                        <div class="flex h-20">
                            <div class="flex-[2] {{ $solid }}"></div>
                            <div class="flex-1 {{ $soft }}"></div>
                        </div>
                        <div class="p-4">
                            <div class="flex items-center justify-between">
                                <span class="badge {{ $badge }}">{{ $label }}</span>
                                <code class="text-xs text-muted">{{ $code }}</code>
                            </div>
                            <p class="mt-2 text-sm text-muted">{{ $desc }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <div class="grid gap-6 xl:grid-cols-2">
            {{-- Permukaan --}}
            <section class="card p-6">
                <h3 class="card-title">Permukaan & Teks</h3>
                <p class="mt-1 text-sm text-muted">Token ini otomatis berganti saat mode gelap aktif.</p>
                <div class="mt-4 grid grid-cols-3 gap-3 sm:grid-cols-6">
                    @foreach ([['canvas', 'bg-canvas'], ['surface', 'bg-surface'], ['surface-2', 'bg-surface-2'], ['line', 'bg-line'], ['muted', 'bg-muted'], ['ink', 'bg-ink']] as [$name, $cls])
                        <div>
                            <div class="h-14 rounded-lg ring-1 ring-line {{ $cls }}"></div>
                            <p class="mt-2 text-xs font-semibold text-ink">{{ $name }}</p>
                        </div>
                    @endforeach
                </div>
                <div class="mt-4 flex items-center gap-3 rounded-lg bg-navy-900 px-4 py-3 text-sm text-white">
                    <span class="h-3 w-3 rounded-full bg-navy-700 ring-2 ring-white/30"></span> navy-900 · bar status
                </div>
            </section>

            {{-- Tipografi --}}
            <section class="card p-6">
                <h3 class="card-title">Tipografi · Poppins</h3>
                <div class="mt-4 space-y-3">
                    <p class="text-[22px] font-semibold text-brand-700 dark:text-brand-300">Judul Halaman <span class="ml-2 text-xs font-normal text-muted">22px / 600</span></p>
                    <p class="text-3xl font-bold text-ink">1.248 <span class="ml-2 text-xs font-normal text-muted">Angka KPI · 30px / 700</span></p>
                    <p class="text-[15px] font-semibold text-ink">Judul Kartu <span class="ml-2 text-xs font-normal text-muted">15px / 600</span></p>
                    <p class="text-sm text-ink">Teks isi untuk paragraf dan tabel. <span class="ml-2 text-xs text-muted">14px / 400</span></p>
                    <p class="text-sm text-muted">Teks pendukung dan keterangan. <span class="ml-2 text-xs">14px / 400 · muted</span></p>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-muted">Label grup menu · 11px / 600</p>
                </div>
            </section>
        </div>

        {{-- Komponen --}}
        <section class="card p-6">
            <h3 class="card-title">Komponen</h3>
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <x-primary-button type="button">Simpan</x-primary-button>
                <x-secondary-button>Batal</x-secondary-button>
                <x-danger-button type="button">Hapus</x-danger-button>
                <span class="badge badge-positive">Positif</span>
                <span class="badge badge-neutral">Netral</span>
                <span class="badge badge-negative">Negatif</span>
                <span class="badge bg-brand-50 text-brand-700 dark:bg-brand-600/15 dark:text-brand-300">Otomatis</span>
                <span class="badge bg-accent-50 text-accent-700 dark:bg-accent-500/15 dark:text-accent-300">Manual</span>
            </div>
            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <x-input-label for="sg-input" value="Input teks" />
                    <x-text-input id="sg-input" class="mt-1.5 block w-full" placeholder="Tulis kalimat ulasan..." />
                </div>
                <div>
                    <label class="field-label" for="sg-select">Pilihan</label>
                    <x-ui.select id="sg-select" name="sg" selected="naive_bayes" :options="['naive_bayes' => 'Naive Bayes', 'svm' => 'Support Vector Machine']" />
                </div>
                <div class="flex items-end">
                    <span class="nav-item nav-item-active w-full">
                        <x-icon name="dashboard" class="h-[22px] w-[22px]" /> Menu aktif
                    </span>
                </div>
            </div>
        </section>
    </div>
</x-app-layout>
