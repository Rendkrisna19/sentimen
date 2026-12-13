@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-lg border-line bg-surface text-sm text-ink shadow-sm placeholder:text-muted/70 focus:border-brand-500 focus:ring-brand-500']) }}>
