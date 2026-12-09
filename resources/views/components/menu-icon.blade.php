@props(['name', 'size' => 40])
{{-- Ikon pintasan beranda, berwarna tanpa latar (sepaket dengan x-sport-icon). --}}
<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 48 48" fill="none" stroke-linecap="round" stroke-linejoin="round"
     aria-hidden="true" {{ $attributes }}>
    @switch($name)
        @case('promo')
            <path d="M6 10a4 4 0 0 1 4-4h13l19 19a3 3 0 0 1 0 4.2L29.2 42a3 3 0 0 1-4.2 0L6 23z" fill="#FFB347"/>
            <circle cx="15" cy="15" r="3.2" fill="#FFF1DD"/>
            <path d="M20 33l12-12" stroke="#7A3E00" stroke-width="2.6"/>
            <circle cx="21.5" cy="23.5" r="2.4" fill="#7A3E00"/>
            <circle cx="30.5" cy="31.5" r="2.4" fill="#7A3E00"/>
            @break
        @case('venue')
            <ellipse cx="24" cy="43" rx="9" ry="2.5" fill="#08A3C9" opacity=".3"/>
            <path d="M24 42s14-11.5 14-23a14 14 0 1 0-28 0c0 11.5 14 23 14 23z" fill="#22B8DC"/>
            <circle cx="24" cy="19" r="5.5" fill="#FFFFFF"/>
            @break
        @case('ulang')
            <circle cx="24" cy="24" r="18" fill="#7C3AED"/>
            <path d="M16 22a8.5 8.5 0 0 1 15-4.5M32 26a8.5 8.5 0 0 1-15 4.5" stroke="#FFFFFF" stroke-width="3"/>
            <path d="M32 12v6.5h-6.5M16 36v-6.5h6.5" stroke="#FFFFFF" stroke-width="3"/>
            @break
        @case('turnamen')
            <path d="M15 7h18v11a9 9 0 0 1-18 0z" fill="#F5B301"/>
            <path d="M15 11H9a6 6 0 0 0 6 8M33 11h6a6 6 0 0 1-6 8" stroke="#F5B301" stroke-width="3"/>
            <rect x="21" y="26" width="6" height="7" fill="#D99700"/>
            <rect x="14" y="33" width="20" height="7" rx="2" fill="#7A5200"/>
            <path d="M20 12v6" stroke="#FFF3C4" stroke-width="2.4"/>
            @break
    @endswitch
</svg>
