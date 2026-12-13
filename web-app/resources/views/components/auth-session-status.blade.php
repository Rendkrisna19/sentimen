@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-lg bg-positive-soft px-3 py-2 text-sm font-medium text-positive-strong dark:bg-positive/15 dark:text-positive']) }}>
        {{ $status }}
    </div>
@endif
