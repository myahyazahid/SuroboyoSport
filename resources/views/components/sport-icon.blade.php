@props(['sport', 'size' => 40])
{{-- Ikon olahraga berwarna, inline supaya tidak bergantung CDN. Tanpa latar, aman di tema terang dan gelap. --}}
<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 48 48" fill="none" stroke-linecap="round" stroke-linejoin="round"
     aria-hidden="true" {{ $attributes }}>
    @switch($sport)
        @case(\App\Enums\Sport::Futsal)
            <ellipse cx="24" cy="43" rx="12" ry="2.5" fill="#22C55E" opacity=".35"/>
            <circle cx="24" cy="22" r="17" fill="#FFFFFF" stroke="#1E293B" stroke-width="2"/>
            <path d="M24 15.5l6.2 4.5-2.4 7.3h-7.6L17.8 20z" fill="#1E293B"/>
            <path d="M24 15.5V6.5M30.2 20l8.4-2.7M27.8 27.3l5.2 7.1M20.2 27.3l-5.2 7.1M17.8 20l-8.4-2.7" stroke="#1E293B" stroke-width="1.8"/>
            <path d="M20 5.6l4 1 4-1-1.4 3.6h-5.2z" fill="#1E293B"/>
            <path d="M39.6 15.4l-.6 4.2 1.6 3.4-2.4-1.6-2.2-3.8z" fill="#1E293B"/>
            <path d="M8.4 15.4l.6 4.2-1.6 3.4 2.4-1.6 2.2-3.8z" fill="#1E293B"/>
            <path d="M30.6 37.4l2.6-3.6 3.4-1.2-1.6 3.4z M17.4 37.4l-2.6-3.6-3.4-1.2 1.6 3.4z" fill="#1E293B"/>
            <path d="M13 13a14 14 0 0 1 7-5" stroke="#FFFFFF" stroke-width="2" opacity=".9"/>
            @break
        @case(\App\Enums\Sport::Badminton)
            <path d="M17.5 30L8 9.5C13 6.5 18.5 5 24 5s11 1.5 16 4.5L30.5 30z" fill="#F8FAFC" stroke="#94A3B8" stroke-width="1.8"/>
            <path d="M24 5v25M15.5 6.4l5 23.6M32.5 6.4l-5 23.6" stroke="#CBD5E1" stroke-width="1.6"/>
            <path d="M11 16.5c8.5-2.4 17.5-2.4 26 0M14.2 23.5c6.5-1.6 13.1-1.6 19.6 0" stroke="#38BDF8" stroke-width="2"/>
            <rect x="16.5" y="29" width="15" height="4" rx="1.5" fill="#EF4444"/>
            <path d="M17.2 33h13.6v1.5a6.8 6.8 0 0 1-13.6 0z" fill="#F59E0B"/>
            <path d="M20 36.5a4 4 0 0 0 3 2.2" stroke="#FDE68A" stroke-width="1.6"/>
            @break
        @case(\App\Enums\Sport::MiniSoccer)
            <rect x="3" y="36" width="42" height="7" rx="3.5" fill="#22C55E"/>
            <path d="M8 38V12h32v26" stroke="#F1F5F9" stroke-width="3.2"/>
            <path d="M8 38V12h32v26" stroke="#64748B" stroke-width="1.2" opacity=".7"/>
            <path d="M11 15v21M16 15v21M21 15v21M26 15v21M31 15v21M36 15v21M11 19.5h26M11 24.5h26M11 29.5h26" stroke="#94A3B8" stroke-width="1" opacity=".75"/>
            <circle cx="33" cy="33.5" r="6.5" fill="#FFFFFF" stroke="#1E293B" stroke-width="1.8"/>
            <path d="M33 30.6l2.8 2-1 3.2h-3.6l-1-3.2z" fill="#1E293B"/>
            @break
        @case(\App\Enums\Sport::Padel)
            <path d="M14.5 33.5l-7 7a2.5 2.5 0 0 0 3.5 3.5l7-7z" fill="#F97316"/>
            <path d="M12.6 36.4l3 3M10.6 38.4l3 3" stroke="#FFEDD5" stroke-width="1.6"/>
            <path d="M14.5 33.5l3.5 3.5 2.6-2.6-3.5-3.5z" fill="#1D4ED8"/>
            <path d="M29 4.5c-8 0-14.5 6.5-14.5 14.5 0 4.2 1.5 7.6 3.3 10.4l1.2 1.1c2.8 1.8 6.2 3.3 10.4 3.3 8 0 14.5-6.5 14.5-14.5S37 4.5 29 4.5z" fill="#3B82F6" stroke="#1D4ED8" stroke-width="2"/>
            <path d="M29 9.5a9.5 9.5 0 0 1 9.5 9.5" stroke="#93C5FD" stroke-width="2"/>
            <g fill="#DBEAFE"><circle cx="24" cy="16" r="1.4"/><circle cx="29" cy="14" r="1.4"/><circle cx="34" cy="16" r="1.4"/><circle cx="22" cy="21" r="1.4"/><circle cx="27" cy="19.5" r="1.4"/><circle cx="32" cy="21" r="1.4"/><circle cx="26" cy="25.5" r="1.4"/><circle cx="31" cy="26" r="1.4"/></g>
            <circle cx="40" cy="38" r="5.5" fill="#D9F04A" stroke="#A3B71A" stroke-width="1.2"/>
            <path d="M35.5 35.5c2.5 1 3.5 3.2 3 6.5M44.5 40.5c-2.5-1-3.5-3.2-3-6.5" stroke="#FFFFFF" stroke-width="1.3"/>
            @break
    @endswitch
</svg>
