<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center gap-2 rounded-lg bg-surface px-5 py-2.5 text-sm font-semibold text-ink shadow-sm ring-1 ring-line transition hover:bg-surface-2 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 focus:ring-offset-surface disabled:opacity-50']) }}>
    {{ $slot }}
</button>
