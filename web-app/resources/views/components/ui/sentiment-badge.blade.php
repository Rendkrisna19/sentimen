@props(['sentiment' => null])

@php
    $map = [
        'positive' => ['Positif', 'badge-positive'],
        'neutral' => ['Netral', 'badge-neutral'],
        'negative' => ['Negatif', 'badge-negative'],
    ];
    [$text, $class] = $map[$sentiment] ?? ['Belum dilabel', 'bg-surface-2 text-muted ring-1 ring-inset ring-line'];
@endphp

<span {{ $attributes->merge(['class' => "badge whitespace-nowrap $class"]) }}>
    @if ($sentiment)<span class="h-1.5 w-1.5 rounded-full bg-current"></span>@endif
    {{ $text }}
</span>
