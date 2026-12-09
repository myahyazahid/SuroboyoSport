<div>
    <header class="bg-brand px-4 pb-3.5 pt-4 text-on-brand">
        <div class="flex items-center gap-2">
            <form action="{{ route('venues.index') }}" method="get" role="search" class="flex h-[42px] min-w-0 flex-1 items-center gap-2 rounded-md bg-white px-3">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#6A4DFF" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
                <input type="search" name="q" aria-label="Cari lapangan" placeholder="Cari nama venue atau kecamatan…"
                       class="min-w-0 flex-1 border-0 bg-transparent text-sm font-medium text-[#140E2E] outline-none placeholder:text-[#140E2E]/55">
            </form>

            <button type="button" onclick="window.ssToggleTheme()" aria-label="Ganti tema terang/gelap" title="Ganti tema"
                    class="flex size-[42px] items-center justify-center rounded-md bg-white/15 text-white transition hover:bg-white/25">
                <svg class="dark:hidden" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z"/></svg>
                <svg class="hidden dark:block" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
            </button>
        </div>

        <p class="mt-2.5 flex items-center gap-1.5 text-[13px]">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s7-6 7-11a7 7 0 1 0-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
            Main di <b>Surabaya</b>
        </p>
    </header>

    <section class="px-4 pt-3">
        <div class="relative overflow-hidden rounded-lg bg-[linear-gradient(135deg,#6A4DFF,#3B2A9E)] p-[18px] text-white">
            <div class="relative z-10 max-w-[220px]">
                <p class="font-mono text-[11px] uppercase tracking-[0.08em] opacity-85">// Promo jam sepi</p>
                <p class="mt-1.5 font-display text-[22px] font-bold leading-[1.12] tracking-[-0.01em]">Main siang, bayar lebih hemat</p>
                @if ($promos->isNotEmpty())
                    <a href="#promo" class="mt-2.5 inline-flex h-8 items-center rounded-full bg-white px-3 text-xs font-bold text-[#140E2E]">Lihat promo hari ini</a>
                @else
                    <a href="{{ route('venues.index') }}" wire:navigate class="mt-2.5 inline-flex h-8 items-center rounded-full bg-white px-3 text-xs font-bold text-[#140E2E]">Cari slot kosong</a>
                @endif
            </div>
            <div aria-hidden="true" class="absolute -right-[18px] top-[18px] h-[110px] w-[150px] rotate-[-8deg] rounded-[8px] border-[3px] border-white/45"></div>
            <div aria-hidden="true" class="absolute right-[48px] top-[34px] h-20 rotate-[-8deg] border-l-[3px] border-white/45"></div>
            <div aria-hidden="true" class="absolute right-[26px] top-[52px] size-11 rounded-full border-[3px] border-white/45"></div>
        </div>
    </section>

    @if ($promos->isNotEmpty())
        <section class="px-4 pt-6" id="promo">
            <p class="eyebrow">// Promo jam sepi hari ini</p>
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

    <section class="px-4 pt-6">
        <p class="eyebrow">// Pilih olahraga</p>
        <div class="mt-3 flex gap-2 overflow-x-auto pb-1 [scrollbar-width:none]">
            @foreach ($sports as $sport)
                <a href="{{ route('venues.index', ['olahraga' => $sport->value]) }}" wire:navigate wire:key="sport-{{ $sport->value }}"
                   class="inline-flex h-9 shrink-0 items-center rounded-full border border-line2 px-4 text-[13px] font-medium text-soft">
                    {{ $sport->label() }}
                </a>
            @endforeach
        </div>
    </section>

    <section class="px-4 pt-6">
        <div class="flex items-end justify-between">
            <div>
                <p class="eyebrow">// Slot kosong hari ini</p>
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
