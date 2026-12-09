@props(['sport', 'size' => 28])
{{-- Ikon garis olahraga, inline supaya tidak bergantung CDN. Warna ikut currentColor. --}}
<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes }}>
    @switch($sport)
        @case(\App\Enums\Sport::Futsal)
            <circle cx="12" cy="12" r="9"/>
            <path d="M12 8.2l3.6 2.6-1.4 4.2H9.8L8.4 10.8z" fill="currentColor" fill-opacity=".18"/>
            <path d="M12 8.2V3.4M15.6 10.8l4.5-1.5M14.2 15l2.8 3.9M9.8 15L7 18.9M8.4 10.8L3.9 9.3"/>
            @break
        @case(\App\Enums\Sport::Badminton)
            <path d="M9.5 15.5l-5-9.2c2.6-1.9 5.8-2.9 9-2.9l1.1 10.4"/>
            <path d="M6.8 10.5l7.2-1.6M8.8 14.2l-2-7.7M11.4 13.6L10.6 3.7"/>
            <path d="M9.3 15.4l5.3-1.2 1 1.9a3 3 0 0 1-1.6 3.9 3 3 0 0 1-3.9-1.3z" fill="currentColor" fill-opacity=".18"/>
            @break
        @case(\App\Enums\Sport::MiniSoccer)
            <path d="M3 18V7.5h18V18"/>
            <path d="M5.5 7.5l1.5 3h10l1.5-3M7 10.5V18M17 10.5V18M10.3 10.5V15M13.7 10.5V15M7 13h3.3M13.7 13H17"/>
            <circle cx="12" cy="17.2" r="2.3" fill="currentColor" fill-opacity=".18"/>
            <path d="M2 20.5h20"/>
            @break
        @case(\App\Enums\Sport::Padel)
            <path d="M13.9 3.6a5.5 5.5 0 0 1 6.5 6.5c-.6 2.9-3.4 5.1-6.3 4.9l-4.6 4.6-2.1-2.1 4.6-4.6c-.2-2.9 2-5.7 4.9-6.3z" fill="currentColor" fill-opacity=".18"/>
            <path d="M5.4 20.6l2-2M3.4 18.6l2-2"/>
            <circle cx="14.6" cy="8.1" r=".5" fill="currentColor"/><circle cx="17" cy="8.6" r=".5" fill="currentColor"/><circle cx="15.4" cy="10.9" r=".5" fill="currentColor"/>
            <circle cx="5.5" cy="6" r="2.3"/>
            @break
    @endswitch
</svg>
