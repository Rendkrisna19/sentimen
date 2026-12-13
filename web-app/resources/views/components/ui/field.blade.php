@props(['label' => null, 'for' => null, 'name' => null, 'hint' => null, 'bag' => 'default'])

@php $error = $name ? $errors->getBag($bag)->first($name) : null; @endphp

<div {{ $attributes }}>
    @if ($label)
        <label for="{{ $for ?? $name }}" class="field-label">{{ $label }}</label>
    @endif
    {{ $slot }}
    @if ($error)
        <p class="mt-1.5 text-[13px] text-negative-strong dark:text-negative">{{ $error }}</p>
    @elseif ($hint)
        <p class="mt-1.5 text-[13px] text-muted">{{ $hint }}</p>
    @endif
</div>
