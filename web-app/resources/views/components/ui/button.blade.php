@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'icon' => null, 'type' => 'button'])

@php
    $variants = [
        'primary' => 'bg-brand-600 text-white shadow-brand hover:bg-brand-700 active:bg-brand-800',
        'secondary' => 'bg-surface text-ink ring-1 ring-line shadow-sm hover:bg-surface-2',
        'soft' => 'bg-brand-50 text-brand-700 hover:bg-brand-100 dark:bg-brand-600/15 dark:text-brand-300 dark:hover:bg-brand-600/25',
        'danger' => 'bg-negative text-white hover:bg-negative-strong',
        'danger-soft' => 'bg-negative-soft text-negative-strong hover:bg-negative/20 dark:bg-negative/15 dark:text-negative',
        'ghost' => 'text-muted hover:bg-surface-2 hover:text-ink',
    ];
    $sizes = [
        'sm' => 'h-9 gap-1.5 rounded-lg px-3 text-[13px]',
        'md' => 'h-11 gap-2 rounded-xl px-4 text-sm',
        'icon' => 'h-9 w-9 justify-center rounded-lg',
    ];
    $classes = 'inline-flex shrink-0 items-center justify-center font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface disabled:pointer-events-none disabled:opacity-50 '
        .$variants[$variant].' '.$sizes[$size];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<x-icon :name="$icon" class="h-[18px] w-[18px]" />@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<x-icon :name="$icon" class="h-[18px] w-[18px]" />@endif
        {{ $slot }}
    </button>
@endif
