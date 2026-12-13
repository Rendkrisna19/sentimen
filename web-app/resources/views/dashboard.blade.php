@php
    /*
     * DATA CONTOH untuk keperluan desain tampilan.
     * Akan diganti dengan data dari database saat modul inti dikerjakan
     * (DashboardController), struktur array-nya dipertahankan.
     */
    $demo = [
        'total' => 1248,
        'percent' => ['positive' => 62.4, 'neutral' => 14.1, 'negative' => 23.5],
        'avgRating' => 4.2,
        'accuracy' => ['value' => 87.4, 'algorithm' => 'Naive Bayes', 'split' => '80:20'],
        'distribution' => [
            ['label' => 'Positif', 'value' => 779],
            ['label' => 'Netral', 'value' => 176],
            ['label' => 'Negatif', 'value' => 293],
        ],
        'trend' => [
            'months' => ['Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
            'positive' => [98, 112, 104, 141, 129, 158],
            'negative' => [52, 41, 58, 39, 47, 35],
            'neutral' => [24, 31, 27, 33, 29, 32],
        ],
        'rating' => [
            'labels' => ['5 ★', '4 ★', '3 ★', '2 ★', '1 ★'],
            'positive' => [512, 214, 41, 9, 3],
            'neutral' => [18, 46, 72, 26, 14],
            'negative' => [6, 17, 58, 84, 128],
        ],
        'latestNegative' => [
            ['name' => 'Budi S.', 'rating' => 1, 'date' => '12 Des 2026', 'aspect' => 'Antrean', 'text' => 'Antrean pendaftaran BPJS lama sekali, dari pagi baru dipanggil siang. Petugas juga kurang informatif.'],
            ['name' => 'Rina A.', 'rating' => 2, 'date' => '11 Des 2026', 'aspect' => 'Parkir', 'text' => 'Parkiran sempit dan susah cari tempat, apalagi jam besuk. Tolong ditambah area parkir motor.'],
            ['name' => 'Ahmad F.', 'rating' => 1, 'date' => '10 Des 2026', 'aspect' => 'IGD', 'text' => 'Penanganan di IGD lambat, keluarga pasien harus menunggu lama tanpa kejelasan.'],
            ['name' => 'Dewi K.', 'rating' => 2, 'date' => '9 Des 2026', 'aspect' => 'Kebersihan', 'text' => 'Toilet di lantai dua kotor dan bau, kurang diperhatikan kebersihannya.'],
        ],
    ];
@endphp

<x-app-layout>
    <x-slot name="title">Dashboard Analisis Sentimen</x-slot>
    <x-slot name="subtitle">Ringkasan sentimen ulasan Google Maps terhadap layanan RSUD dr. Loekmono Hadi Kudus.</x-slot>

    {{-- Filter --}}
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div>
            <label class="field-label" for="f-period">Periode</label>
            <select id="f-period" class="field-select">
                <option>6 bulan terakhir</option>
                <option>12 bulan terakhir</option>
                <option>Semua data</option>
            </select>
        </div>
        <div>
            <label class="field-label" for="f-rating">Rating</label>
            <select id="f-rating" class="field-select">
                <option>Semua</option>
                @foreach (range(5, 1) as $star)
                    <option>{{ $star }} bintang</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="field-label" for="f-aspect">Aspek Layanan</label>
            <select id="f-aspect" class="field-select">
                <option>Semua</option>
                @foreach (['Dokter', 'Perawat', 'Antrean & Waktu Tunggu', 'Administrasi & BPJS', 'Fasilitas', 'Kebersihan', 'Parkir', 'IGD'] as $aspect)
                    <option>{{ $aspect }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="field-label" for="f-date">Tanggal</label>
            <div class="relative">
                <input id="f-date" type="text" value="01/07/2026 – 13/12/2026" readonly class="field-select cursor-pointer pr-10">
                <x-icon name="calendar" class="pointer-events-none absolute right-3 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-muted" />
            </div>
        </div>
    </section>

    {{-- Kartu ringkasan --}}
    <section class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Total Ulasan" icon="reviews">
            <p class="text-3xl font-bold tracking-tight text-ink">{{ number_format($demo['total'], 0, ',', '.') }}</p>
            <p class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-positive-strong dark:text-positive">
                <x-icon name="trend-up" class="h-4 w-4" /> +86 bulan ini
            </p>
        </x-stat-card>

        <x-stat-card label="Sentimen" icon="visual" tone="accent">
            <div class="flex items-stretch divide-x divide-line">
                @foreach (['positive' => 'Positif', 'neutral' => 'Netral', 'negative' => 'Negatif'] as $key => $text)
                    <div class="px-3 first:pl-0 last:pr-0">
                        <p class="text-xs font-medium text-muted">{{ $text }}</p>
                        <p @class([
                            'mt-0.5 text-xl font-bold',
                            'text-positive-strong dark:text-positive' => $key === 'positive',
                            'text-neutral-strong dark:text-neutral' => $key === 'neutral',
                            'text-negative-strong dark:text-negative' => $key === 'negative',
                        ])>{{ number_format($demo['percent'][$key], 1, ',', '.') }}%</p>
                    </div>
                @endforeach
            </div>
        </x-stat-card>

        <x-stat-card label="Rata-rata Rating" icon="star" tone="neutral">
            <p class="text-3xl font-bold tracking-tight text-ink">{{ number_format($demo['avgRating'], 1, ',', '.') }}<span class="text-base font-medium text-muted"> / 5</span></p>
            <div class="mt-1.5 flex gap-0.5 text-neutral">
                @foreach (range(1, 5) as $i)
                    <x-icon name="star" @class(['h-4 w-4', 'fill-current' => $i <= round($demo['avgRating'])]) />
                @endforeach
            </div>
        </x-stat-card>

        <x-stat-card label="Akurasi Model" icon="target" tone="positive">
            <p class="text-3xl font-bold tracking-tight text-ink">{{ number_format($demo['accuracy']['value'], 1, ',', '.') }}%</p>
            <p class="mt-1 text-xs font-medium text-muted">{{ $demo['accuracy']['algorithm'] }} · rasio {{ $demo['accuracy']['split'] }}</p>
        </x-stat-card>
    </section>

    {{-- Grafik utama --}}
    <section class="mt-6 grid grid-cols-1 gap-5 xl:grid-cols-12">
        <div class="card p-6 xl:col-span-5">
            <h3 class="card-title">Distribusi Sentimen</h3>
            <div class="mt-2 grid items-center gap-4 sm:grid-cols-[1fr_auto]">
                <div id="chart-distribution" class="-mx-2"></div>
                <ul class="space-y-3 text-sm">
                    @foreach ($demo['distribution'] as $i => $row)
                        @php $dot = ['bg-positive', 'bg-neutral', 'bg-negative'][$i]; @endphp
                        <li class="flex items-center gap-2.5">
                            <span class="h-3 w-3 rounded-full {{ $dot }}"></span>
                            <span class="w-14 text-ink">{{ $row['label'] }}</span>
                            <span class="font-semibold text-ink">{{ number_format($row['value'], 0, ',', '.') }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="card p-6 xl:col-span-7">
            <div class="flex items-center gap-2">
                <h3 class="card-title">Tren Sentimen per</h3>
                <select class="rounded-md border-0 bg-transparent py-0 pl-1 pr-7 text-[15px] font-semibold text-ink focus:ring-2 focus:ring-brand-500">
                    <option>Bulan</option>
                    <option>Minggu</option>
                </select>
            </div>
            <div id="chart-trend" class="-mx-2 mt-1"></div>
        </div>
    </section>

    {{-- Panel bawah --}}
    <section class="mt-6 grid grid-cols-1 gap-5 xl:grid-cols-12">
        <div class="card p-6 xl:col-span-7">
            <div class="flex items-center justify-between">
                <h3 class="card-title">Ulasan Negatif Terbaru</h3>
                <a href="#" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-300">
                    Lihat semua <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>
            <ul class="mt-4 divide-y divide-line">
                @foreach ($demo['latestNegative'] as $review)
                    <li class="flex gap-4 py-4 first:pt-0 last:pb-0">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-negative-soft text-sm font-semibold text-negative-strong dark:bg-negative/15 dark:text-negative">
                            {{ Str::substr($review['name'], 0, 1) }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <p class="text-sm font-semibold text-ink">{{ $review['name'] }}</p>
                                <span class="flex gap-0.5 text-neutral">
                                    @foreach (range(1, 5) as $i)
                                        <x-icon name="star" @class(['h-3.5 w-3.5', 'fill-current' => $i <= $review['rating'], 'text-line' => $i > $review['rating']]) />
                                    @endforeach
                                </span>
                                <span class="text-xs text-muted">{{ $review['date'] }}</span>
                                <span class="badge badge-negative ml-auto">{{ $review['aspect'] }}</span>
                            </div>
                            <p class="mt-1 line-clamp-2 text-sm text-muted">{{ $review['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="card p-6 xl:col-span-5">
            <h3 class="card-title">Sentimen berdasarkan Rating</h3>
            <div id="chart-rating" class="-mx-2 mt-1"></div>
        </div>
    </section>

    {{-- Bar status --}}
    <div class="mt-6 flex flex-col gap-2 rounded-xl bg-navy-900 px-6 py-3.5 text-sm text-white sm:flex-row sm:items-center sm:justify-between dark:bg-navy-950 dark:ring-1 dark:ring-line">
        <span class="inline-flex items-center gap-2 text-white/70">
            <span class="h-2 w-2 rounded-full bg-neutral"></span>
            Data contoh: belum terhubung ke database
        </span>
        <span class="inline-flex items-center gap-2 font-medium">
            <x-icon name="refresh" class="h-4 w-4 text-white/70" />
            Data diperbarui pada {{ now()->translatedFormat('d M Y, H.i') }} WIB
        </span>
    </div>

    <script type="application/json" id="dashboard-data">@json($demo)</script>

    @push('scripts')
        @vite('resources/js/pages/dashboard.js')
    @endpush
</x-app-layout>
