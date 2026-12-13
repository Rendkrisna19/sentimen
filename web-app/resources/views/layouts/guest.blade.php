<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? strip_tags($title).' · ' : '' }}{{ config('app.name', 'Laravel') }}</title>

        @include('layouts.partials.head')
    </head>
    <body class="font-sans antialiased">
        <div class="flex min-h-screen items-center justify-center bg-[#EEF0F5] p-4 sm:p-8 dark:bg-canvas">
            <div class="relative w-full max-w-[1080px] overflow-hidden rounded-[28px] bg-surface shadow-[0_30px_80px_-20px_rgb(16_24_40/0.18)]">
                {{-- Cahaya lembut di sudut kartu --}}
                <div class="pointer-events-none absolute -right-20 -top-24 h-80 w-80 rounded-full bg-chart-purple/40 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-28 -left-24 h-72 w-72 rounded-full bg-brand-300/30 blur-3xl"></div>

                <div class="relative grid lg:grid-cols-2">
                    {{-- Panel kiri --}}
                    <aside class="hidden p-6 lg:block lg:p-12 lg:pr-6">
                        <div class="relative flex h-full min-h-[600px] flex-col overflow-hidden rounded-[48px] bg-gradient-to-br from-brand-500 via-brand-500 to-brand-600 px-12 pt-16 text-white">
                            <div class="pointer-events-none absolute -bottom-24 right-0 h-72 w-72 rounded-full bg-white/10 blur-2xl"></div>

                            <h2 class="relative text-[34px] font-bold leading-[1.25]">
                                Pantau kepuasan pasien lewat satu dashboard
                            </h2>
                            <p class="relative mt-5 max-w-sm text-[15px] leading-relaxed text-white/85">
                                Analisis sentimen ulasan Google Maps RSUD dr. Loekmono Hadi Kudus secara otomatis dan mudah dipahami.
                            </p>

                            <div class="relative mt-auto">
                                @include('layouts.partials.login-illustration')
                            </div>
                        </div>
                    </aside>

                    {{-- Panel form --}}
                    <main class="flex items-center justify-center px-6 py-12 sm:px-12 lg:py-12 lg:pl-6 lg:pr-16">
                        <div class="w-full max-w-[410px]">
                            {{ $slot }}
                        </div>
                    </main>
                </div>
            </div>
        </div>
    </body>
</html>
