@props(['icon' => 'reviews', 'title'])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-16 text-center']) }}>
    <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 dark:bg-brand-600/15 dark:text-brand-300">
        <x-icon :name="$icon" class="h-8 w-8" />
    </span>
    <h3 class="mt-4 text-base font-semibold text-ink">{{ $title }}</h3>
    <div class="mt-1 max-w-sm text-sm text-muted">{{ $slot }}</div>
    @isset($actions)
        <div class="mt-5 flex flex-wrap justify-center gap-3">{{ $actions }}</div>
    @endisset
</div>
