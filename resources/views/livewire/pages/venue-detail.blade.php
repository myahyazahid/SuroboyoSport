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
    <section class="px-5 pb-6 pt-8 [#jadwal:has([data-booking-bar])~&]:pb-28" id="lapangan">
        <h2 class="font-display text-lg font-semibold">Lapangan</h2>
        <div class="mt-3 flex flex-col gap-2.5">
            @forelse ($courts as $court)
                <div class="card flex items-center justify-between gap-3 p-3.5" wire:key="court-{{ $court->id }}">
                    <div class="min-w-0">
                        <p class="font-semibold">{{ $court->name }}</p>
                        <p class="mt-0.5 text-xs text-muted">{{ $court->sport->label() }}{{ $court->surface ? ' · '.$court->surface : '' }} · {{ $court->is_indoor ? 'Indoor' : 'Outdoor' }}</p>
                        <p class="mt-0.5 font-mono text-[11px] text-label">{{ \App\Livewire\Pages\VenueDetail::hoursLabel($court, $today) }}</p>
                    </div>
                    <p class="shrink-0 text-right text-sm">
                        <span class="block text-xs text-muted">mulai</span>
                        <b class="font-display">{{ \App\Support\Money::rupiah(collect([$court->base_price, ...$court->priceRules->pluck('price')])->min()) }}</b>
                    </p>
                </div>
            @empty
                <p class="text-sm text-muted">Venue ini belum menambahkan lapangan.</p>
            @endforelse
        </div>
    </section>
</div>
