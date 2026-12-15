@props(['options' => [], 'selected' => null, 'placeholder' => null, 'invalid' => false, 'id' => null, 'name' => null])

{{--
    Dropdown kustom (logika di resources/js/components/ui-select.js). Nilai dikirim lewat input tersembunyi,
    jadi dipakai persis seperti <select>: name, selected, options (nilai => label), placeholder.
--}}
@php
    $items = collect();
    if ($placeholder !== null) {
        $items->push(['value' => '', 'label' => $placeholder, 'muted' => true]);
    }
    foreach ($options as $value => $text) {
        $items->push(['value' => (string) $value, 'label' => (string) $text]);
    }

    $current = (string) ($selected ?? '');
    $initial = $items->firstWhere('value', $current) ?? $items->first();
@endphp

<div {{ $attributes->merge(['class' => 'relative']) }} data-select
     x-data="uiSelect({ value: @js($current), items: @js($items->values()) })"
     @select-reset="reset()" @click.outside="close(false)">
    <input type="hidden"@if ($name) name="{{ $name }}"@endif value="{{ $current }}" x-ref="input">

    <button type="button" x-ref="button"@if ($id) id="{{ $id }}"@endif
            role="combobox" aria-haspopup="listbox" :aria-expanded="open.toString()"
            @click="toggle()" @keydown="onKeydown($event)"
            @class([
                'flex w-full items-center justify-between gap-2 rounded-xl bg-surface py-2.5 pl-3.5 pr-3 text-left text-sm shadow-sm ring-1 transition',
                'focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 dark:bg-surface-2',
                'ring-line hover:ring-brand-300 dark:hover:ring-brand-500/60' => ! $invalid,
                'ring-negative' => $invalid,
            ])
            :class="open && '!ring-2 !ring-brand-500'">
        <span class="truncate" :class="muted ? 'text-ink/80' : 'font-medium text-ink'" x-text="label">{{ $initial['label'] ?? '' }}</span>
        <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-muted transition-transform duration-200" ::class="open && 'rotate-180 text-brand-600 dark:text-brand-300'" />
    </button>

    <ul x-cloak x-show="open" x-ref="list" role="listbox" tabindex="-1"
        x-transition:enter="transition duration-150 ease-out" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition duration-100 ease-in" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
        :class="dropUp ? 'bottom-full mb-2 origin-bottom' : 'top-full mt-2 origin-top'"
        class="thin-scroll absolute left-0 z-40 max-h-64 min-w-full overflow-auto rounded-xl bg-surface p-1.5 shadow-card-hover ring-1 ring-line">
        <template x-for="(item, index) in items" :key="item.value">
            <li role="option" :aria-selected="(item.value === value).toString()"
                @click="choose(index)" @mouseenter="active = index"
                :class="[active === index ? 'bg-brand-50 dark:bg-surface-2' : '', item.value === value ? 'font-semibold text-brand-700 dark:text-brand-300' : (item.muted ? 'text-muted' : 'text-ink')]"
                class="flex cursor-pointer items-center justify-between gap-3 rounded-lg px-3 py-2 text-sm transition-colors">
                <span class="truncate" x-text="item.label"></span>
                <svg x-show="item.value === value" class="h-4 w-4 shrink-0 text-brand-600 dark:text-brand-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
            </li>
        </template>
    </ul>
</div>
