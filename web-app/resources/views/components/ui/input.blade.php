@props(['icon' => null, 'invalid' => false])

@php
    $base = 'block w-full rounded-xl border-0 bg-surface py-2.5 text-sm text-ink shadow-sm ring-1 placeholder:text-muted/70 focus:ring-2 focus:ring-brand-500 dark:bg-surface-2 '
        .($invalid ? 'ring-negative' : 'ring-line').' '.($icon ? 'pl-10 pr-3' : 'px-3');
@endphp

@if ($icon)
    <div class="relative">
        <x-icon :name="$icon" class="pointer-events-none absolute left-3 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-muted" />
        <input {{ $attributes->merge(['class' => $base]) }}>
    </div>
@else
    <input {{ $attributes->merge(['class' => $base]) }}>
@endif
