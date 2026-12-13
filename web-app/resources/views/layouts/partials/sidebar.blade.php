@php
    // Urutan menu mengikuti alur penelitian pada dokumen rancangan (bagian 5).
    // Route yang belum dibuat otomatis tampil dengan label "Segera".
    // Pembatasan menu per role menyusul setelah briefing hak akses.
    $menu = [
        'Menu Utama' => [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'dashboard'],
        ],
        'Pengolahan Data' => [
            ['label' => 'Data Ulasan', 'route' => 'reviews.index', 'admin' => true, 'icon' => 'reviews'],
            ['label' => 'Preprocessing', 'route' => 'preprocessing.index', 'admin' => true, 'icon' => 'preprocess'],
            ['label' => 'Pelabelan', 'route' => 'labeling.index', 'admin' => true, 'icon' => 'label'],
            ['label' => 'Pelatihan & Evaluasi', 'route' => 'training.index', 'admin' => true, 'icon' => 'training'],
        ],
        'Analisis' => [
            ['label' => 'Analisis Aspek', 'route' => 'aspects.index', 'icon' => 'aspect'],
            ['label' => 'Visualisasi', 'route' => 'visualization.index', 'icon' => 'visual'],
            ['label' => 'Prediksi', 'route' => 'prediction.index', 'icon' => 'predict'],
            ['label' => 'Laporan', 'route' => 'reports.index', 'icon' => 'report'],
        ],
        'Pengaturan' => [
            ['label' => 'Kamus', 'route' => 'dictionary.index', 'admin' => true, 'icon' => 'dictionary'],
            ['label' => 'Pengguna', 'route' => 'users.index', 'admin' => true, 'icon' => 'users'],
        ],
    ];

    $isAdmin = auth()->user()->hasRole('admin');
    $menu = collect($menu)
        ->map(fn ($items) => array_values(array_filter($items, fn ($item) => $isAdmin || empty($item['admin']))))
        ->filter()
        ->all();
@endphp

{{-- Latar gelap saat sidebar terbuka di layar kecil --}}
<div x-cloak x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false"
     class="fixed inset-0 z-40 bg-navy-950/50 backdrop-blur-sm lg:hidden"></div>

<aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
       class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col border-r border-line/70 bg-surface transition-transform duration-300 lg:translate-x-0">

    <div class="flex shrink-0 items-center justify-between px-6 py-5">
        {{-- Logo RSUD berlatar putih; pada mode gelap dibungkus kartu putih agar tulisan gelapnya tetap terbaca --}}
        <a href="{{ route('dashboard') }}" class="block rounded-xl dark:bg-white dark:p-2" title="RSUD dr. Loekmono Hadi Kudus">
            <img src="{{ asset('images/logo-rsud.png') }}" alt="RSUD dr. Loekmono Hadi" class="h-[84px] w-auto" width="164" height="84">
        </a>
        <button type="button" class="rounded-lg p-1.5 text-muted hover:bg-surface-2 lg:hidden" @click="sidebarOpen = false">
            <x-icon name="x" />
        </button>
    </div>

    <nav class="thin-scroll flex-1 space-y-6 overflow-y-auto px-5 pb-6 pt-4">
        @foreach ($menu as $group => $items)
            <div>
                <p class="mb-2 px-4 text-[11px] font-semibold uppercase tracking-[0.12em] text-muted/80">{{ $group }}</p>
                <ul class="space-y-1">
                    @foreach ($items as $item)
                        @php
                            $exists = Route::has($item['route']);
                            $active = $exists && request()->routeIs(Str::beforeLast($item['route'], '.').'*');
                        @endphp
                        <li>
                            <a href="{{ $exists ? route($item['route']) : '#' }}"
                               @class(['nav-item', 'nav-item-active' => $active, 'cursor-default opacity-60' => ! $exists])>
                                <x-icon :name="$item['icon']" class="h-[22px] w-[22px]" />
                                <span class="flex-1">{{ $item['label'] }}</span>
                                @unless ($exists)
                                    <span class="rounded-md bg-surface-2 px-1.5 py-0.5 text-[10px] font-semibold text-muted">Segera</span>
                                @endunless
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="nav-item w-full hover:!bg-negative-soft hover:!text-negative-strong dark:hover:!bg-negative/15 dark:hover:!text-negative">
                <x-icon name="logout" class="h-[22px] w-[22px]" />
                <span>Keluar</span>
            </button>
        </form>
    </nav>

    <div class="shrink-0 border-t border-line/70 px-6 py-5">
        <p class="text-xs font-semibold text-brand-700 dark:text-brand-300">&copy; SentiCare {{ now()->year }}</p>
        <p class="mt-1 text-[11px] leading-relaxed text-muted">
            Sistem analisis sentimen ulasan Google Maps untuk evaluasi layanan rumah sakit.
        </p>
    </div>
</aside>
