@php
    $items = [
        ['label' => 'Beranda', 'href' => route('home'), 'active' => request()->routeIs('home'), 'icon' => '<path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>'],
        ['label' => 'Promo', 'href' => null, 'active' => false, 'icon' => '<path d="M20 12l-8 8-9-9V3h8z"/><circle cx="7.5" cy="7.5" r="1.5"/>'],
        ['label' => 'Booking', 'href' => route('bookings.index'), 'active' => request()->routeIs('bookings.*'), 'icon' => '<rect x="4" y="5" width="16" height="16" rx="2"/><path d="M8 3v4M16 3v4M4 10h16"/>'],
        ['label' => 'Notifikasi', 'href' => null, 'active' => false, 'icon' => '<path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10 21a2 2 0 0 0 4 0"/>'],
        ['label' => 'Saya', 'href' => route('account'), 'active' => request()->routeIs('account'), 'icon' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/>'],
    ];
@endphp

<nav aria-label="Navigasi utama" class="fixed inset-x-0 bottom-0 z-20 mx-auto grid h-[68px] w-full max-w-[480px] grid-cols-5 border-t border-line bg-bar pb-[env(safe-area-inset-bottom)]">
    @foreach ($items as $item)
        @php $classes = 'flex flex-col items-center justify-center gap-[3px] text-[10px] '.($item['active'] ? 'font-bold text-brand' : 'text-muted'); @endphp
        @if ($item['href'])
            <a href="{{ $item['href'] }}" @if ($item['active']) aria-current="page" @endif class="{{ $classes }}">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $item['active'] ? 2 : 1.8 }}" aria-hidden="true">{!! $item['icon'] !!}</svg>
                {{ $item['label'] }}
            </a>
        @else
            <span aria-disabled="true" title="Segera hadir" class="{{ $classes }} opacity-60">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">{!! $item['icon'] !!}</svg>
                {{ $item['label'] }}
            </span>
        @endif
    @endforeach
</nav>
