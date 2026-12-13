@props(['value' => 0, 'size' => 'text-[15px]'])

{{-- Bintang berupa karakter teks, bukan 5 komponen SVG, supaya tabel ratusan baris tetap ringan. --}}
<span {{ $attributes->merge(['class' => "inline-flex whitespace-nowrap leading-none tracking-tight $size"]) }} title="{{ $value }} dari 5 bintang"><span class="text-neutral" aria-hidden="true">{{ str_repeat('★', $value) }}</span><span class="text-line" aria-hidden="true">{{ str_repeat('★', 5 - $value) }}</span><span class="sr-only">{{ $value }} dari 5 bintang</span></span>
