<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? strip_tags($title).' · ' : '' }}{{ config('app.name', 'Laravel') }}</title>

        @include('layouts.partials.head')
    </head>
    <body class="font-sans antialiased" x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false">
        <div class="min-h-screen">
            @include('layouts.partials.sidebar')

            <div class="lg:pl-72">
                @include('layouts.partials.topbar')

                <main class="px-4 pb-8 pt-6 sm:px-6 lg:px-8">
                    {{ $slot }}
                </main>
            </div>
        </div>

        @stack('scripts')
    </body>
</html>
