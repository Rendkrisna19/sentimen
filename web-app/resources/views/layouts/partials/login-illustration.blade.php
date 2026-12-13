{{-- Ilustrasi meja kerja dengan monitor dashboard sentimen --}}
<svg viewBox="0 0 400 300" class="mx-auto w-full max-w-[400px]" aria-hidden="true">
    <ellipse cx="200" cy="286" rx="170" ry="10" fill="#0F1726" opacity=".18"/>

    {{-- Gelembung ulasan positif --}}
    <g>
        <rect x="18" y="40" width="86" height="46" rx="14" fill="#fff"/>
        <path d="M40 86l-4 14 16-14z" fill="#fff"/>
        <circle cx="42" cy="63" r="11" fill="#22B07D"/>
        <path d="M37 64.5a6 6 0 0 0 10 0" stroke="#fff" stroke-width="2.2" fill="none" stroke-linecap="round"/>
        <circle cx="38.5" cy="60" r="1.4" fill="#fff"/><circle cx="45.5" cy="60" r="1.4" fill="#fff"/>
        <rect x="60" y="56" width="34" height="5" rx="2.5" fill="#DCE6FE"/>
        <rect x="60" y="66" width="24" height="5" rx="2.5" fill="#DCE6FE"/>
    </g>

    {{-- Gelembung ulasan negatif --}}
    <g>
        <rect x="300" y="18" width="86" height="46" rx="14" fill="#fff"/>
        <path d="M362 64l6 14-18-14z" fill="#fff"/>
        <circle cx="324" cy="41" r="11" fill="#F0592A"/>
        <path d="M319 45.5a6 6 0 0 1 10 0" stroke="#fff" stroke-width="2.2" fill="none" stroke-linecap="round"/>
        <circle cx="320.5" cy="38" r="1.4" fill="#fff"/><circle cx="327.5" cy="38" r="1.4" fill="#fff"/>
        <rect x="342" y="34" width="34" height="5" rx="2.5" fill="#FDEAE3"/>
        <rect x="342" y="44" width="24" height="5" rx="2.5" fill="#FDEAE3"/>
    </g>

    {{-- Bintang rating --}}
    <g fill="#F4B740">
        @foreach ([150, 170, 190, 210, 230] as $i => $x)
            <path transform="translate({{ $x }} 22) scale(.75)" opacity="{{ $i < 4 ? 1 : .35 }}"
                  d="m12 2 2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 16.9 6.1 20l1.2-6.5L2.5 8.9 9.1 8z"/>
        @endforeach
    </g>

    {{-- Monitor --}}
    <rect x="98" y="62" width="204" height="134" rx="14" fill="#1A378C"/>
    <rect x="108" y="72" width="184" height="114" rx="8" fill="#fff"/>
    <rect x="188" y="196" width="24" height="26" fill="#1A378C"/>
    <rect x="160" y="218" width="80" height="8" rx="4" fill="#1A378C"/>

    {{-- Isi layar: donut + batang + garis --}}
    <rect x="118" y="82" width="48" height="6" rx="3" fill="#DCE6FE"/>
    <g transform="translate(148 136)" fill="none" stroke-width="12">
        <circle r="24" stroke="#22B07D" stroke-dasharray="94 151" transform="rotate(-90)"/>
        <circle r="24" stroke="#F4B740" stroke-dasharray="21 151" stroke-dashoffset="-94" transform="rotate(-90)"/>
        <circle r="24" stroke="#F0592A" stroke-dasharray="36 151" stroke-dashoffset="-115" transform="rotate(-90)"/>
    </g>
    <g>
        <rect x="196" y="140" width="12" height="32" rx="3" fill="#B9CCFD"/>
        <rect x="214" y="122" width="12" height="50" rx="3" fill="#3461EA"/>
        <rect x="232" y="132" width="12" height="40" rx="3" fill="#B9CCFD"/>
        <rect x="250" y="110" width="12" height="62" rx="3" fill="#1F4FD8"/>
        <rect x="268" y="128" width="12" height="44" rx="3" fill="#B9CCFD"/>
    </g>
    <path d="M196 104c14-10 24 6 38-4s24-10 46-12" stroke="#16A68D" stroke-width="3" fill="none" stroke-linecap="round"/>

    {{-- Meja --}}
    <rect x="40" y="226" width="320" height="12" rx="6" fill="#fff"/>
    <rect x="66" y="238" width="10" height="46" rx="3" fill="#E4E8F1"/>
    <rect x="324" y="238" width="10" height="46" rx="3" fill="#E4E8F1"/>

    {{-- Cangkir --}}
    <rect x="270" y="204" width="20" height="22" rx="4" fill="#fff"/>
    <path d="M290 209h4a4 4 0 0 1 0 10h-4" stroke="#fff" stroke-width="3" fill="none"/>

    {{-- Tanaman --}}
    <rect x="56" y="204" width="24" height="22" rx="4" fill="#F0592A" opacity=".9"/>
    <ellipse cx="62" cy="186" rx="8" ry="18" fill="#22B07D" transform="rotate(-18 62 186)"/>
    <ellipse cx="74" cy="184" rx="8" ry="20" fill="#16A68D" transform="rotate(14 74 184)"/>
</svg>
