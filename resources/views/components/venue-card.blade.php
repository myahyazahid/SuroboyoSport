@props(['venue', 'sport' => null])
@php
    $courts = $venue->activeCourts;
    $sports = $courts->pluck('sport')->unique()->map->label()->implode(' · ');
    $price = $venue->startingPrice();
@endphp
<a href="{{ route('venues.show', $venue) }}" wire:navigate {{ $attributes->merge(['class' => 'block rounded-[18px] border border-line bg-surface p-3.5 text-ink']) }}>
    <div class="flex gap-3">
        <x-court-thumb :venue="$venue" :sport="$sport" />
        <div class="min-w-0 flex-1">
            <p class="truncate text-base font-semibold">{{ $venue->name }}</p>
            <p class="mt-0.5 truncate text-[13px] text-muted">{{ $venue->district ?: 'Surabaya' }} · {{ $courts->count() }} lapangan</p>
            <p class="mt-0.5 truncate font-mono text-[11px] uppercase tracking-[0.06em] text-label">{{ $sports }}</p>
            @if ($price)
                <p class="mt-1.5 text-sm">mulai <b>{{ \App\Support\Money::rupiah($price) }}</b><span class="text-muted">/jam</span></p>
            @endif
        </div>
    </div>
    {{ $slot }}
</a>
