@php $user = Auth::user(); @endphp

<header class="sticky top-0 z-30 border-b border-line/70 bg-surface/85 backdrop-blur-md">
    <div class="flex h-20 items-center gap-4 px-4 sm:px-6 lg:px-8">
        <button type="button" class="-ml-1 rounded-lg p-2 text-ink hover:bg-surface-2 lg:hidden" @click="sidebarOpen = true">
            <x-icon name="menu" class="h-6 w-6" />
        </button>

        {{-- Judul halaman --}}
        <div class="flex min-w-0 flex-1 items-center gap-2">
            <h1 class="truncate text-lg font-semibold text-brand-700 dark:text-brand-300 sm:text-[22px]">
                {{ $title ?? $header ?? 'Dashboard' }}
            </h1>
            @isset($subtitle)
                <span class="group relative hidden sm:inline-flex">
                    <x-icon name="info" class="h-5 w-5 text-brand-600 dark:text-brand-300" />
                    <span class="pointer-events-none absolute left-1/2 top-8 z-10 w-64 -translate-x-1/2 rounded-lg bg-navy-900 px-3 py-2 text-xs font-normal text-white opacity-0 shadow-lg transition group-hover:opacity-100">
                        {{ $subtitle }}
                    </span>
                </span>
            @endisset
        </div>

        <div class="flex items-center gap-2 sm:gap-4">
            {{-- Notifikasi --}}
            <button type="button" class="relative rounded-full p-2 text-brand-600 transition hover:bg-brand-50 dark:text-brand-300 dark:hover:bg-surface-2" title="Notifikasi">
                <x-icon name="bell" class="h-6 w-6" />
                <span class="absolute right-2 top-2 h-2 w-2 rounded-full bg-negative ring-2 ring-surface"></span>
            </button>

            {{-- Profil pengguna --}}
            <x-dropdown align="right" width="48">
                <x-slot name="trigger">
                    <button type="button" class="flex items-center gap-3 rounded-full py-1 pl-1 pr-2 transition hover:bg-surface-2">
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-brand-500 to-accent-500 text-sm font-semibold text-white ring-2 ring-surface">
                            {{ Str::of($user->name)->explode(' ')->take(2)->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->join('') }}
                        </span>
                        <span class="hidden text-left leading-tight md:block">
                            <span class="block text-[15px] font-semibold text-brand-700 dark:text-brand-300">{{ $user->name }}</span>
                            <span class="block text-xs text-muted">{{ $user->hasRole('admin') ? 'Admin' : ($user->hasRole('manajemen') ? 'Manajemen RS' : $user->email) }}</span>
                        </span>
                        <x-icon name="chevron-down" class="hidden h-4 w-4 text-muted md:block" />
                    </button>
                </x-slot>

                <x-slot name="content">
                    <x-dropdown-link :href="route('profile.edit')">Profil Saya</x-dropdown-link>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">
                            Keluar
                        </x-dropdown-link>
                    </form>
                </x-slot>
            </x-dropdown>

            {{-- Toggle mode gelap --}}
            <button type="button" x-data="themeToggle" @click="toggle()" role="switch" :aria-checked="dark.toString()"
                    title="Mode gelap"
                    class="relative inline-flex h-8 w-[60px] shrink-0 items-center rounded-full bg-navy-800 p-1 ring-2 ring-brand-600/30 transition dark:bg-brand-600">
                <span :class="dark ? 'translate-x-7' : 'translate-x-0'"
                      class="flex h-6 w-6 items-center justify-center rounded-full bg-white text-navy-800 shadow transition-transform duration-300">
                    <x-icon x-show="!dark" name="sun" class="h-3.5 w-3.5" stroke="2.2" />
                    <x-icon x-cloak x-show="dark" name="moon" class="h-3.5 w-3.5 text-brand-600" stroke="2.2" />
                </span>
            </button>
        </div>
    </div>
</header>
