@props(['name', 'size' => 28])
{{-- Ikon berwarna 48×48 untuk notifikasi, promo, dan booking (sepaket dengan x-sport-icon & x-menu-icon). --}}
<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 48 48" fill="none" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes }}>
    @switch($name)
        @case('ticket')
            <path d="M6 12a3 3 0 0 1 3-3h30a3 3 0 0 1 3 3v6a4 4 0 0 0 0 8v6a3 3 0 0 1-3 3H9a3 3 0 0 1-3-3v-6a4 4 0 0 0 0-8z" fill="#22C55E"/>
            <path d="M31 11v26" stroke="#DCFCE7" stroke-width="2" stroke-dasharray="3 3"/>
            <path d="M13 24l4 4 8-8" stroke="#FFFFFF" stroke-width="3"/>
            @break
        @case('coupon')
            <path d="M6 12a3 3 0 0 1 3-3h30a3 3 0 0 1 3 3v6a4 4 0 0 0 0 8v6a3 3 0 0 1-3 3H9a3 3 0 0 1-3-3v-6a4 4 0 0 0 0-8z" fill="#22C55E"/>
            <path d="M31 11v26" stroke="#DCFCE7" stroke-width="2" stroke-dasharray="3 3"/>
            <path d="M14 29l10-10" stroke="#FFFFFF" stroke-width="2.6"/><circle cx="15" cy="19" r="2.4" fill="#FFFFFF"/><circle cx="23" cy="29" r="2.4" fill="#FFFFFF"/>
            @break
        @case('stopwatch')
            <circle cx="24" cy="25" r="17" fill="#FFB347"/>
            <circle cx="24" cy="25" r="12.5" fill="#FFF7EA"/>
            <path d="M24 17v8l5 3" stroke="#B35F00" stroke-width="3"/>
            <path d="M17 6h14" stroke="#FFB347" stroke-width="4"/>
            @break
        @case('bell')
            <path d="M24 6a12 12 0 0 1 12 12c0 11 5 15 5 15H7s5-4 5-15A12 12 0 0 1 24 6z" fill="#836EF9"/>
            <path d="M19 37a5 5 0 0 0 10 0z" fill="#FFB347"/>
            <circle cx="35" cy="11" r="5" fill="#FFB347"/>
            @break
        @case('calendar')
            <rect x="6" y="9" width="36" height="33" rx="6" fill="#836EF9"/>
            <rect x="10" y="18" width="28" height="20" rx="3" fill="#ECE8FF"/>
            <path d="M16 5v8M32 5v8" stroke="#4C3BB0" stroke-width="3.4"/>
            <rect x="14" y="22" width="6" height="5" rx="1.5" fill="#FFB347"/><rect x="24" y="22" width="6" height="5" rx="1.5" fill="#B4A6FC"/><rect x="14" y="30" width="6" height="5" rx="1.5" fill="#22B8DC"/>
            @break
        @case('warning')
            <path d="M21 8.6a3.5 3.5 0 0 1 6 0l16 27.6A3.5 3.5 0 0 1 40 41.5H8a3.5 3.5 0 0 1-3-5.3z" fill="#F43F5E"/>
            <path d="M24 18v10" stroke="#FFFFFF" stroke-width="3.4"/><circle cx="24" cy="34" r="2.2" fill="#FFFFFF"/>
            @break
        @case('cancel')
            <circle cx="24" cy="24" r="18" fill="#B9B0DB"/>
            <path d="M18 18l12 12M30 18L18 30" stroke="#FFFFFF" stroke-width="3.4"/>
            @break
        @case('refund')
            <rect x="5" y="12" width="38" height="24" rx="5" fill="#FFB347"/>
            <circle cx="24" cy="24" r="6" fill="#FFF1DD"/>
            <path d="M24 21v6M22 23h4" stroke="#B35F00" stroke-width="2"/>
            <path d="M10 18h3M35 30h3" stroke="#FFF1DD" stroke-width="2.6"/>
            @break
        @case('whatsapp')
            <path d="M24 6c10 0 18 7 18 16s-8 16-18 16c-2.6 0-5-.4-7.2-1.2L8 40l2.6-7.4C7.7 29.6 6 26 6 22 6 13 14 6 24 6z" fill="#22C55E"/>
            <path d="M17 19h14M17 26h9" stroke="#FFFFFF" stroke-width="3"/>
            @break
        @case('phone')
            <rect x="13" y="4" width="22" height="40" rx="5" fill="#836EF9"/>
            <rect x="16.5" y="9" width="15" height="26" rx="2" fill="#ECE8FF"/>
            <circle cx="24" cy="39.5" r="1.8" fill="#ECE8FF"/>
            <path d="M20 22l3 3 5-6" stroke="#836EF9" stroke-width="2.6"/>
            @break
        @case('tag')
            <path d="M6 10a4 4 0 0 1 4-4h13l19 19a3 3 0 0 1 0 4.2L29.2 42a3 3 0 0 1-4.2 0L6 23z" fill="#FFB347"/>
            <circle cx="15" cy="15" r="3.2" fill="#FFF1DD"/>
            <path d="M20 33l12-12" stroke="#7A3E00" stroke-width="2.6"/>
            <circle cx="21.5" cy="23.5" r="2.4" fill="#7A3E00"/>
            <circle cx="30.5" cy="31.5" r="2.4" fill="#7A3E00"/>
            @break
        @case('help')
            <circle cx="24" cy="24" r="18" fill="#38BDF8"/>
            <path d="M19 19a5 5 0 1 1 7 4.6c-1.3.6-2 1.6-2 3V28" stroke="#FFFFFF" stroke-width="3.2"/>
            <circle cx="24" cy="34" r="2.2" fill="#FFFFFF"/>
            @break
    @endswitch
</svg>
