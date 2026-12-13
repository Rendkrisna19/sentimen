@props(['options' => [], 'selected' => null, 'placeholder' => null, 'invalid' => false])

<select {{ $attributes->merge(['class' => 'block w-full rounded-xl border-0 bg-surface py-2.5 pl-3 pr-9 text-sm text-ink shadow-sm ring-1 focus:ring-2 focus:ring-brand-500 dark:bg-surface-2 '.($invalid ? 'ring-negative' : 'ring-line')]) }}>
    @if ($placeholder !== null)
        <option value="">{{ $placeholder }}</option>
    @endif
    @foreach ($options as $value => $text)
        <option value="{{ $value }}" @selected((string) $selected === (string) $value)>{{ $text }}</option>
    @endforeach
    {{ $slot }}
</select>
