@props(['invalid' => false])

<textarea {{ $attributes->merge(['rows' => 5, 'class' => 'block w-full rounded-xl border-0 bg-surface px-3 py-2.5 text-sm leading-relaxed text-ink shadow-sm ring-1 placeholder:text-muted/70 focus:ring-2 focus:ring-brand-500 dark:bg-surface-2 '.($invalid ? 'ring-negative' : 'ring-line')]) }}>{{ $slot }}</textarea>
