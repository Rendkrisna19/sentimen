<x-guest-layout>
    <x-slot name="title">Masuk</x-slot>

    <div class="text-center">
        <span class="inline-block rounded-xl dark:bg-white dark:p-2">
            <img src="{{ asset('images/logo-rsud.png') }}" alt="RSUD dr. Loekmono Hadi Kudus" class="mx-auto h-24 w-auto" width="188" height="96">
        </span>
        <h1 class="mt-6 text-[32px] font-bold leading-tight text-ink">Selamat Datang</h1>
        <p class="mt-2 text-sm text-muted">Silakan masuk ke akun Anda</p>
    </div>

    <x-auth-session-status class="mt-6" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
        @csrf

        <div>
            <label for="email" class="sr-only">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   placeholder="Email"
                   class="block w-full rounded-xl border-line bg-[#F4F6F9] px-4 py-4 text-sm text-ink placeholder:text-muted/80 focus:border-brand-500 focus:bg-surface focus:ring-brand-500 dark:bg-surface-2">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div x-data="{ show: false }">
            <label for="password" class="sr-only">Password</label>
            <div class="relative">
                <input id="password" :type="show ? 'text' : 'password'" type="password" name="password" required autocomplete="current-password"
                       placeholder="Password"
                       class="block w-full rounded-xl border-line bg-[#F4F6F9] py-4 pl-4 pr-12 text-sm text-ink placeholder:text-muted/80 focus:border-brand-500 focus:bg-surface focus:ring-brand-500 dark:bg-surface-2">
                <button type="button" @click="show = !show" :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'"
                        class="absolute inset-y-0 right-0 flex items-center px-4 text-muted hover:text-ink">
                    <svg x-show="!show" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 3l18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A9.7 9.7 0 0 1 12 5c5 0 8.5 4.5 9.5 7a13 13 0 0 1-2.8 3.9M6.6 6.6C4.6 8 3.2 10 2.5 12c1 2.5 4.5 7 9.5 7a9.6 9.6 0 0 0 5.4-1.6"/>
                    </svg>
                    <svg x-cloak x-show="show" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2.5 12c1-2.5 4.5-7 9.5-7s8.5 4.5 9.5 7c-1 2.5-4.5 7-9.5 7s-8.5-4.5-9.5-7Z"/><circle cx="12" cy="12" r="3"/>
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between text-sm">
            <label for="remember_me" class="inline-flex items-center gap-2 text-muted">
                <input id="remember_me" type="checkbox" name="remember" class="rounded border-line bg-surface text-brand-600 focus:ring-brand-500">
                Ingat saya
            </label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="text-muted hover:text-brand-600 dark:hover:text-brand-300">Lupa password?</a>
            @endif
        </div>

        <button type="submit"
                class="w-full rounded-xl bg-brand-500 py-4 text-[15px] font-semibold text-white shadow-brand transition hover:bg-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 focus:ring-offset-surface">
            Masuk
        </button>
    </form>
</x-guest-layout>
