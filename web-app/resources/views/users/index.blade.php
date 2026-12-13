@php
    $access = [
        ['Dashboard', true, true], ['Analisis Aspek', true, true], ['Visualisasi', true, true], ['Prediksi', true, true], ['Laporan', true, true],
        ['Data Ulasan', true, false], ['Preprocessing', true, false], ['Pelabelan', true, false], ['Pelatihan & Evaluasi', true, false],
        ['Kelola aspek dan jalankan analisis', true, false], ['Kamus', true, false], ['Pengguna', true, false],
    ];
@endphp

<x-app-layout>
    <x-slot name="title">Pengguna</x-slot>
    <x-slot name="subtitle">Kelola akun dan hak akses pengguna sistem.</x-slot>

    <div class="space-y-6" x-data>
        <x-ui.page-header title="Pengguna dan Hak Akses" description="Admin mengelola data dan model; Manajemen RS hanya melihat hasil analisis.">
            <x-slot name="actions">
                <x-ui.button :href="route('users.create')" icon="plus">Tambah Pengguna</x-ui.button>
            </x-slot>
        </x-ui.page-header>

        <section class="grid gap-4 sm:grid-cols-3">
            <x-ui.stat label="Total Pengguna" :value="$counts['total']" icon="users" />
            <x-ui.stat label="Admin" :value="$counts['admin']" icon="settings" tone="brand" />
            <x-ui.stat label="Manajemen RS" :value="$counts['manajemen']" icon="visual" tone="accent" />
        </section>

        <form id="user-filters" method="GET" action="{{ route('users.index') }}" data-live-form class="card p-4 sm:p-5">
            <div class="grid gap-4 sm:grid-cols-[2fr_1fr_auto]">
                <x-ui.field label="Cari" for="u-q"><x-ui.input id="u-q" name="q" type="search" icon="search" :value="$filters['q'] ?? ''" placeholder="Cari nama atau email..." autocomplete="off" data-debounce /></x-ui.field>
                <x-ui.field label="Role" for="u-role"><x-ui.select id="u-role" name="role" :selected="$filters['role'] ?? ''" placeholder="Semua" :options="$roles" /></x-ui.field>
                <div class="flex items-end"><x-ui.button variant="secondary" :href="route('users.index')" data-live-link icon="reset" class="w-full">Reset</x-ui.button></div>
            </div>
        </form>

        <div id="user-results" aria-live="polite">@include('users.partials.results')</div>

        <section class="card overflow-hidden">
            <div class="border-b border-line px-6 py-4"><h3 class="card-title">Hak Akses Menurut Role</h3></div>
            <div class="thin-scroll overflow-x-auto">
                <table class="w-full min-w-[480px] text-left text-sm">
                    <thead class="border-b border-line bg-surface-2 text-xs font-semibold uppercase tracking-wider text-muted">
                        <tr><th class="px-6 py-3.5">Menu / Fitur</th><th class="w-32 px-3 py-3.5 text-center">Admin</th><th class="w-32 px-3 py-3.5 text-center">Manajemen RS</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($access as [$menu, $admin, $manager])
                            <tr>
                                <td class="px-6 py-3 text-ink">{{ $menu }}</td>
                                @foreach ([$admin, $manager] as $allowed)
                                    <td class="px-3 py-3 text-center">
                                        @if ($allowed)<span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-positive-soft text-positive-strong dark:bg-positive/15 dark:text-positive" title="Boleh"><x-icon name="trend-up" class="h-3.5 w-3.5" stroke="2.4" /></span>
                                        @else<span class="text-muted/60" title="Tidak ada akses">—</span>@endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    @push('scripts')@vite('resources/js/pages/users.js')@endpush
    <x-ui.confirm-modal />
    <x-ui.toast />
</x-app-layout>
