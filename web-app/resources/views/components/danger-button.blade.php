<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 rounded-lg bg-negative px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-negative-strong focus:outline-none focus:ring-2 focus:ring-negative focus:ring-offset-2 focus:ring-offset-surface disabled:opacity-50']) }}>
    {{ $slot }}
</button>
