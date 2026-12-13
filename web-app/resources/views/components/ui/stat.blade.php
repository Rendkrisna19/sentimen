@props(['label', 'value', 'icon', 'tone' => 'brand', 'hint' => null])

@php
    $tones = [
        'brand' => 'bg-brand-50 text-brand-600 dark:bg-brand-600/15 dark:text-brand-300',
        'accent' => 'bg-accent-50 text-accent-600 dark:bg-accent-500/15 dark:text-accent-300',
        'neutral' => 'bg-neutral-soft text-neutral-strong dark:bg-neutral/15 dark:text-neutral',
        'negative' => 'bg-negative-soft text-negative-strong dark:bg-negative/15 dark:text-negative',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'card flex items-center gap-4 p-5']) }}>
    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl {{ $tones[$tone] }}">
        <x-icon :name="$icon" class="h-6 w-6" />
    </span>
    <div class="min-w-0">
        <p class="text-[13px] font-medium text-muted">{{ $label }}</p>
        {{-- Nilai panjang (mis. nama aspek) dikecilkan dan boleh turun baris agar tidak terpotong --}}
        <p class="font-bold tracking-tight text-ink {{ mb_strlen($value) > 12 ? 'text-lg leading-snug' : 'truncate text-2xl' }}">{{ $value }}</p>
        @if ($hint)
            <p class="truncate text-xs text-muted">{{ $hint }}</p>
        @endif
    </div>
</div>
