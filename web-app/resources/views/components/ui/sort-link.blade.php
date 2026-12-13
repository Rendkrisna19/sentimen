@props(['column', 'label', 'sort', 'dir'])

@php
    $active = $sort === $column;
    $next = $active && $dir === 'desc' ? 'asc' : 'desc';
    $url = request()->fullUrlWithQuery(['sort' => $column, 'dir' => $next, 'page' => null]);
@endphp

<a href="{{ $url }}" data-live-link {{ $attributes->merge(['class' => 'group inline-flex items-center gap-1 hover:text-ink '.($active ? 'text-ink' : '')]) }}>
    {{ $label }}
    <svg class="h-3.5 w-3.5 {{ $active ? 'opacity-100' : 'opacity-0 group-hover:opacity-50' }} transition" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
        @if ($active && $dir === 'asc')<path d="m6 15 6-6 6 6"/>@else<path d="m6 9 6 6 6-6"/>@endif
    </svg>
</a>
