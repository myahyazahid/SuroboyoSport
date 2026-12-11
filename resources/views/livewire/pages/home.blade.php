<div>
    @php
        $player = auth()->user();
        $firstName = $player?->isPlayer() && filled($player->name) ? \Illuminate\Support\Str::of($player->name)->before(' ')->limit(14, '') : null;
        $cell = 'group relative flex min-w-0 flex-col items-center gap-1.5 rounded-md px-0.5 py-1 text-center focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand';
        $label = 'w-full text-[11.5px] font-medium leading-tight text-ink';
    @endphp

    <header class="bg-brand px-4 pb-14 pt-4 text-white">
        <div class="flex items-center justify-between gap-3">
            <x-logo class="h-11 w-auto text-white" line="var(--brand)" />

            <a href="{{ route('notifications.index') }}" wire:navigate
               aria-label="Notifikasi{{ $unreadNotifications ? ', '.$unreadNotifications.' belum dibaca' : '' }}"
               class="relative flex size-[42px] shrink-0 items-center justify-center rounded-md bg-white/15 text-white transition hover:bg-white/25">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10 21a2 2 0 0 0 4 0"/></svg>
                @if ($unreadNotifications)
                    <span class="absolute -right-1 -top-1 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-badge-promo px-1 font-mono text-[10px] font-bold leading-none text-[#1A1206] ring-2 ring-brand">{{ $unreadNotifications > 9 ? '9+' : $unreadNotifications }}</span>
                @endif
            </a>
        </div>

        <form action="{{ route('venues.index') }}" method="get" role="search" class="mt-3 flex h-[42px] items-center gap-2 rounded-md bg-white px-3">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#836EF9" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
            <input type="search" name="q" aria-label="Cari lapangan" placeholder="Cari venue atau kecamatan…"
                   class="min-w-0 flex-1 border-0 bg-transparent text-sm font-medium text-[#140E2E] outline-none placeholder:text-[#140E2E]/55">
        </form>

        <div class="mt-3 flex items-center justify-between gap-3 text-[13px]">
            <p class="flex items-center gap-1.5">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s7-6 7-11a7 7 0 1 0-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
                Main di <b>Surabaya</b>
            </p>
            @if ($firstName)
                <p class="truncate opacity-85">Halo, {{ $firstName }}</p>
            @endif
        </div>
    </header>

    <nav aria-label="Menu beranda" class="relative mx-3 -mt-10 grid grid-cols-4 gap-y-3 rounded-lg bg-surface px-1.5 pb-2.5 pt-3.5 shadow-[0_6px_20px_rgba(90,70,200,.12)]">
        @foreach ($sports as $sport)
            <a href="{{ route('venues.index', ['olahraga' => $sport->value]) }}" wire:navigate wire:key="sport-{{ $sport->value }}" class="{{ $cell }}">
                <span class="flex size-11 items-center justify-center transition-transform group-hover:-translate-y-0.5"><x-sport-icon :sport="$sport" :size="40" /></span>
                <span class="{{ $label }}">{{ $sport->label() }}</span>
            </a>
        @endforeach

        <a href="{{ route('promos.index') }}" wire:navigate class="{{ $cell }}">
            <span class="relative flex size-11 items-center justify-center transition-transform group-hover:-translate-y-0.5">
                <x-menu-icon name="promo" />
                @if ($promos->isNotEmpty())
                    <span class="absolute -right-2.5 -top-1 rounded-[4px] bg-badge-promo px-1 py-[3px] font-mono text-[8px] font-bold leading-none text-[#1A1206]">{{ $promos->count() }}</span>
                @endif
            </span>
            <span class="{{ $label }}">Promo jam sepi</span>
        </a>
        <a href="{{ route('venues.index') }}" wire:navigate class="{{ $cell }}">
            <span class="flex size-11 items-center justify-center transition-transform group-hover:-translate-y-0.5"><x-menu-icon name="venue" /></span>
            <span class="{{ $label }}">Semua venue</span>
        </a>
        <a href="{{ route('bookings.index') }}" wire:navigate class="{{ $cell }}">
            <span class="flex size-11 items-center justify-center transition-transform group-hover:-translate-y-0.5"><x-menu-icon name="ulang" /></span>
            <span class="{{ $label }}">Main lagi</span>
        </a>
        <a href="{{ route('tournaments.index') }}" wire:navigate class="{{ $cell }}">
            <span class="relative flex size-11 items-center justify-center transition-transform group-hover:-translate-y-0.5">
                <x-menu-icon name="turnamen" />
                @if ($tournaments->isNotEmpty())
                    <span class="absolute -right-2.5 -top-1 rounded-[4px] bg-badge-promo px-1 py-[3px] font-mono text-[8px] font-bold leading-none text-[#1A1206]">{{ $tournaments->count() }}</span>
                @endif
            </span>
            <span class="{{ $label }}">Turnamen</span>
        </a>
    </nav>

    @if ($promos->isNotEmpty())
        <section class="px-4 pt-6" id="promo">
            <p class="eyebrow">Promo jam sepi hari ini</p>
            <h2 class="mt-1 font-display text-xl font-semibold tracking-[-0.02em]">Main lebih hemat</h2>
            <div class="-mx-4 mt-3 flex snap-x gap-3 overflow-x-auto px-4 pb-1 [scrollbar-width:none]">
                @foreach ($promos as $row)
                    @php $p = $row['promo']; @endphp
                    <a href="{{ route('venues.show', $row['venue']) }}#jadwal" wire:navigate wire:key="promo-{{ $p->id }}"
                       class="w-[240px] shrink-0 snap-start rounded-lg border border-promo-line bg-promo-bg p-4 text-promo-text">
                        <div class="flex items-start justify-between gap-2">
                            <p class="font-mono text-[11px] uppercase tracking-[0.08em]">{{ $p->hoursLabel() }}</p>
                            <span class="rounded-full bg-badge-promo px-2 py-0.5 font-mono text-[11px] font-semibold text-[#1A1206]">-{{ $p->discount_percent }}%</span>
                        </div>
                        <p class="mt-2 font-display text-base font-semibold text-ink">{{ $row['venue']->name }}</p>
                        <p class="text-[13px]">{{ $p->name }}</p>
                        <div class="mt-3 flex items-end justify-between gap-2">
                            <p class="text-xs">Mulai <b class="font-display text-base text-promo">{{ \App\Support\Money::rupiah($row['price']) }}</b>/jam</p>
                            <p class="text-xs">{{ $row['free'] }} slot kosong</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if ($tournaments->isNotEmpty())
        <section class="pt-6" id="turnamen">
            <div class="flex items-end justify-between px-4">
                <div>
                    <p class="eyebrow">Turnamen buka pendaftaran</p>
                    <h2 class="mt-1 font-display text-xl font-semibold tracking-[-0.02em]">Ayo tanding bareng</h2>
                </div>
                <a href="{{ route('tournaments.index') }}" wire:navigate class="text-[13px] font-semibold text-label">Lihat semua</a>
            </div>
            <div class="mt-3 flex snap-x gap-3 overflow-x-auto px-4 pb-1 [scrollbar-width:none]">
                @foreach ($tournaments as $t)
                    <x-tournament-card :tournament="$t" compact wire:key="home-t-{{ $t->id }}" />
                @endforeach
            </div>
        </section>
    @endif

    <section class="px-4 pt-6">
        <div class="flex items-end justify-between">
            <div>
                <p class="eyebrow">Slot kosong hari ini</p>
                <h1 class="mt-1 font-display text-xl font-semibold tracking-[-0.02em]">Venue di sekitarmu</h1>
            </div>
            @if ($venues->isNotEmpty())
                <a href="{{ route('venues.index') }}" wire:navigate class="text-[13px] font-semibold text-label">Lihat semua</a>
            @endif
        </div>

        @if ($venues->isNotEmpty())
            <div class="mt-3 flex flex-col gap-3">
                @foreach ($venues as $venue)
                    <x-venue-card :venue="$venue" wire:key="home-venue-{{ $venue->id }}" />
                @endforeach
            </div>
        @else
        <div class="card mt-3 p-5 text-center">
            <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-free-bg text-cyan">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M12 5v14M3 12h4M17 12h4"/><circle cx="12" cy="12" r="2.5"/></svg>
            </div>
            <p class="mt-3 font-display text-base font-semibold">Venue mitra segera tampil di sini</p>
            <p class="mx-auto mt-1 max-w-[280px] text-[13px] text-muted">Kami sedang menyiapkan venue pilot. Nanti kamu bisa cek slot kosong dan booking tanpa chat satu per satu.</p>
        </div>
        @endif
    </section>

    <section class="px-4 pt-6">
        <div class="flex flex-wrap gap-3 text-xs text-muted">
            <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full border border-free-line bg-free-bg"></span> Slot kosong</span>
            <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full border border-promo-line bg-promo-bg"></span> Promo jam sepi</span>
            <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-off"></span> <span class="line-through">Terisi</span></span>
        </div>
    </section>
</div>
