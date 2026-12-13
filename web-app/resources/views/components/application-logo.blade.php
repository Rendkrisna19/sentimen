@props(['withText' => false])

@php $gid = 'logo-grad-'.\Illuminate\Support\Str::random(6); @endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-3']) }}>
    <svg viewBox="0 0 40 40" class="h-10 w-10 shrink-0" aria-hidden="true">
        <defs>
            <linearGradient id="{{ $gid }}" x1="0" y1="0" x2="40" y2="40" gradientUnits="userSpaceOnUse">
                <stop offset="0" stop-color="#1F4FD8"/>
                <stop offset="1" stop-color="#16A68D"/>
            </linearGradient>
        </defs>
        <rect width="40" height="40" rx="11" fill="url(#{{ $gid }})"/>
        <path d="M11.5 11h17a3 3 0 0 1 3 3v9.5a3 3 0 0 1-3 3H20l-5.5 4.5v-4.5h-3a3 3 0 0 1-3-3V14a3 3 0 0 1 3-3Z" fill="#fff"/>
        <path d="M12.5 19h3.8l1.9-3.6 3.2 7.2 1.9-3.6h4.2" fill="none" stroke="#1F4FD8" stroke-width="2"
              stroke-linecap="round" stroke-linejoin="round"/>
    </svg>

    @if ($withText)
        <span class="leading-tight">
            <span class="block text-[19px] font-bold tracking-tight">
                <span class="text-brand-600 dark:text-brand-300">Senti</span><span class="text-accent-500">Care</span>
            </span>
            <span class="block text-[10.5px] font-medium text-muted">RSUD dr. Loekmono Hadi Kudus</span>
        </span>
    @endif
</span>
