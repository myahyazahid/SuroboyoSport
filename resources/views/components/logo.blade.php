{{--
    Logo tulisan "suroboyo sport" (rasio 301:110). Atur ukurannya lewat tinggi, misalnya class="h-10 w-auto".
    Warna huruf ikut currentColor. Garis bola harus sama dengan warna latar: isi lewat prop `line`.
    File lepasnya: public/icons/logo.svg. Ikon aplikasi (SBY Sport): public/icons/icon.svg; ikon tab browser (SBY saja): public/icons/favicon.svg.
--}}
@props(['line' => 'var(--surface)'])
<svg {{ $attributes->merge(['viewBox' => '-5 -19 301 110', 'role' => 'img', 'aria-label' => 'Suroboyo Sport', 'fill' => 'none']) }}>
    <g stroke="currentColor" stroke-width="8" stroke-linejoin="round">
        <path d="M23 0H7A7 7 0 0 0 7 14H17A7 7 0 0 1 17 28H1"/>
        <path d="M36 -4V14A14 14 0 0 0 64 14V-4M64 14V32"/>
        <path d="M76 32V14A14 14 0 0 1 91 0"/>
        <path d="M157 0A14 14 0 1 1 157 28A14 14 0 1 1 157 0ZM143 -18V14"/>
        <path d="M223 -4V14A14 14 0 0 0 251 14V-4M251 14V28A14 14 0 0 1 227 37"/>
    </g>
    <g fill="var(--badge-promo)"><circle cx="117" cy="14" r="18"/><circle cx="197" cy="14" r="18"/><circle cx="277" cy="14" r="18"/></g>
    <g stroke="{{ $line }}">
        <path d="M99 14H135M117 -4V32M105 1Q115 14 105 27M129 1Q119 14 129 27" stroke-width="2.6"/>
        <path d="M183 2Q199 14 183 26M211 2Q195 14 211 26" stroke-width="3"/>
        <path d="M277 7V-4M284 12L294 8M281 20L288 29M273 20L266 29M270 12L260 8" stroke-width="2.6"/>
    </g>
    <path d="M277 7L284 12L281 20H273L270 12Z" fill="{{ $line }}"/>
    <g transform="translate(164 62) scale(.6)" stroke="currentColor" stroke-width="5" stroke-linejoin="round">
        <path d="M23 0H7A7 7 0 0 0 7 14H17A7 7 0 0 1 17 28H1"/>
        <path d="M48 0A14 14 0 1 1 48 28A14 14 0 1 1 48 0ZM34 14V46"/>
        <path d="M86 0A14 14 0 1 1 86 28A14 14 0 1 1 86 0Z"/>
        <path d="M110 32V14A14 14 0 0 1 125 0"/>
        <path d="M141 -14V20A8 8 0 0 0 151 28M132 0H151"/>
    </g>
</svg>
