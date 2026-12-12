@props(['tournament', 'compact' => false])
@php
    use App\Enums\TournamentStatus;
    use App\Support\Money;
    $t = $tournament;
    $left = $t->status === TournamentStatus::Open ? $t->remainingSpots() : null;
@endphp
<a href="{{ route('tournaments.show', $t) }}" wire:navigate {{ $attributes->class(['block overflow-hidden rounded-[18px] border border-line bg-surface text-ink', 'w-[264px] shrink-0 snap-start' => $compact]) }}>
    <div class="relative h-[112px] overflow-hidden" style="background: linear-gradient(135deg, #836EF9, {{ $t->sport->color() }})">
        @if ($t->posterUrl())
            <img src="{{ $t->posterUrl() }}" alt="" class="absolute inset-0 size-full object-cover">
            <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-black/45 to-transparent"></div>
        @else
            <div aria-hidden="true" class="absolute -right-6 -top-8 size-32 rounded-full border-[18px] border-white/10"></div>
            <div aria-hidden="true" class="absolute bottom-2 right-3 flex size-14 items-center justify-center rounded-full bg-white/90"><x-sport-icon :sport="$t->sport" :size="40" /></div>
        @endif
        <div class="absolute left-3 top-3 flex gap-1.5">
            @if ($t->is_featured)
                <span class="rounded-full bg-badge-promo px-2 py-0.5 font-mono text-[10px] font-bold uppercase tracking-[0.06em] text-[#1A1206]">Unggulan</span>
            @endif
            <span class="rounded-full bg-white/90 px-2 py-0.5 font-mono text-[10px] font-semibold uppercase tracking-[0.06em] text-[#140E2E]">{{ $t->sport->label() }}</span>
        </div>
        <p class="absolute bottom-3 left-3 font-mono text-[11px] font-semibold uppercase tracking-[0.06em] text-white">{{ $t->dateLabel() }}</p>
    </div>
    <div class="p-3.5">
        <p class="line-clamp-2 font-display text-base font-semibold leading-snug">{{ $t->title }}</p>
        <p class="mt-0.5 truncate text-[13px] text-muted">{{ $t->venue->name }}{{ $t->isVenueRun() ? "" : " · ".$t->organizerName() }}</p>
        <div class="mt-2.5 flex items-center justify-between gap-2 text-[13px]">
            <span><b>{{ $t->entry_fee ? Money::rupiah($t->entry_fee) : 'Gratis' }}</b><span class="text-muted">/{{ $t->participant_type->unit() }}</span></span>
            @if ($left !== null)
                <span @class(['font-semibold', 'text-promo' => $left <= 3, 'text-label' => $left > 3])>{{ $left > 0 ? "Sisa {$left} slot" : 'Kuota penuh' }}</span>
            @else
                <span class="text-muted">{{ $t->status->label() }}</span>
            @endif
        </div>
    </div>
</a>
