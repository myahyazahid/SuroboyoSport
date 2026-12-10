@php
    $sport = $courts->first()?->sport;
    $color = $sport?->color() ?? '#5B3FA8';
@endphp
<div>
    <div class="relative h-[220px] overflow-hidden" style="background: {{ $color }}">
        @if ($venue->photoUrl())
            <img src="{{ $venue->photoUrl() }}" alt="Foto {{ $venue->name }}" class="absolute inset-0 size-full object-cover">
        @else
            <div aria-hidden="true" class="absolute inset-0 bg-[repeating-linear-gradient(90deg,rgba(255,255,255,0.05)_0_39px,rgba(0,0,0,0.05)_39px_78px)]"></div>
            <div aria-hidden="true" class="absolute inset-x-7 bottom-[26px] top-[70px] rounded border-2 border-white/60"></div>
            <div aria-hidden="true" class="absolute bottom-[26px] left-1/2 top-[70px] border-l-2 border-white/60"></div>
            <div aria-hidden="true" class="absolute left-[calc(50%-28px)] top-[calc(50%+18px)] size-14 -translate-y-1/2 rounded-full border-2 border-white/60"></div>
        @endif
        <div class="absolute inset-x-5 top-5 flex justify-between">
            <a href="{{ route('venues.index') }}" wire:navigate aria-label="Kembali" class="flex size-11 items-center justify-center rounded-md bg-[#0E0A1F]/70 text-white">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
            </a>
        </div>
    </div>

    <section class="px-5 pt-[18px]">
        <p class="eyebrow">{{ $courts->pluck('sport')->unique()->map->label()->implode(' · ') }} · {{ $venue->district ?: 'Surabaya' }}</p>
        <h1 class="mt-2 font-display text-[28px] font-semibold leading-[1.1] tracking-[-0.02em]">{{ $venue->name }}</h1>
        <p class="mt-1.5 text-[13px] text-muted">{{ $venue->address }}</p>
        @if ($venue->facilities)
            <div class="mt-2.5 flex flex-wrap gap-2 text-xs text-soft">
                @foreach ($venue->facilities as $facility)
                    <span class="rounded-full border border-line2 px-2.5 py-[5px]">{{ $facility }}</span>
                @endforeach
            </div>
        @endif
        @if ($venue->description)
            <p class="mt-3 text-sm text-muted">{{ $venue->description }}</p>
        @endif
    </section>

    <livewire:booking.slot-picker :venue="$venue" />

    {{-- Ruang ekstra di bawah selama kartu nominal booking mengambang. --}}
    <div class="h-6 [#jadwal:has([data-booking-bar])~&]:h-28" aria-hidden="true"></div>
</div>
