@props(['label', 'icon', 'tone' => 'brand'])

@php
    $tones = [
        'brand' => 'bg-brand-50 text-brand-600 dark:bg-brand-600/15 dark:text-brand-300',
        'accent' => 'bg-accent-50 text-accent-600 dark:bg-accent-500/15 dark:text-accent-300',
        'neutral' => 'bg-neutral-soft text-neutral-strong dark:bg-neutral/15 dark:text-neutral',
        'positive' => 'bg-positive-soft text-positive-strong dark:bg-positive/15 dark:text-positive',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'card group relative flex flex-col items-center px-5 pb-6 pt-5 text-center hover:shadow-card-hover']) }}>
    <span class="absolute right-4 top-4 flex h-9 w-9 items-center justify-center rounded-lg {{ $tones[$tone] }}">
        <x-icon :name="$icon" class="h-[18px] w-[18px]" />
    </span>
    <p class="text-[15px] font-semibold text-ink">{{ $label }}</p>
    <div class="mt-3 flex flex-1 flex-col items-center justify-center">
        {{ $slot }}
    </div>
</div>
