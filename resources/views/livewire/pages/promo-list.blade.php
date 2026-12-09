@php use App\Services\PromoFeed; use App\Support\Money; @endphp
<div>
    <header class="bg-brand px-5 pb-6 pt-5 text-white">
        <p class="font-mono text-[11px] uppercase tracking-[0.08em] opacity-85">// Promo</p>
        <h1 class="mt-1 font-display text-2xl font-semibold">Main lebih hemat</h1>
        <p class="mt-1 text-[13px] opacity-85">Diskon jam sepi dari venue dan kode promo dari kami.</p>
    </header>

    <section class="px-4 pt-5">
        <p class="eyebrow">// Jam sepi hari ini</p>
        @if ($today->isNotEmpty())
            <div class="mt-3 flex flex-col gap-2.5">
                @foreach ($today as $row)
                    @php $p = $row['promo']; @endphp
                    <a href="{{ route('venues.show', $row['venue']) }}#jadwal" wire:navigate wire:key="today-{{ $p->id }}"
                       class="block rounded-lg border border-promo-line bg-promo-bg p-4 text-promo-text">
                        <div class="flex items-start justify-between gap-2">
                            <p class="font-mono text-[11px] uppercase tracking-[0.08em]">{{ $p->hoursLabel() }}</p>
                            <span class="rounded-full bg-badge-promo px-2 py-0.5 font-mono text-[11px] font-semibold text-[#1A1206]">-{{ $p->discount_percent }}%</span>
                        </div>
                        <p class="mt-1.5 font-display text-base font-semibold text-ink">{{ $row['venue']->name }}</p>
                        <p class="text-[13px]">{{ $p->name }}</p>
                        <div class="mt-2.5 flex items-end justify-between gap-2">
                            <p class="text-xs">Mulai <b class="font-display text-base text-promo">{{ Money::rupiah($row['price']) }}</b>/jam</p>
                            <p class="text-xs font-semibold">{{ $row['free'] }} slot kosong ›</p>
                        </div>
                    </a>
                @endforeach
            </div>
        @else
            <div class="card mt-3 p-4 text-center">
                <p class="font-semibold">Belum ada slot promo yang kosong hari ini</p>
                <p class="mt-1 text-[13px] text-muted">Cek jadwal promo lain di bawah, atau cari slot biasa.</p>
            </div>
        @endif
    </section>

    @if ($codes->isNotEmpty())
        <section class="px-4 pt-6">
            <p class="eyebrow">// Kode promo</p>
            <p class="mt-1 text-[13px] text-muted">Salin, lalu tempel di kolom kode promo saat checkout.</p>
            <div class="mt-3 flex flex-col gap-2.5">
                @foreach ($codes as $code)
                    @php $full = $code->quota !== null && $code->active_bookings_count >= $code->quota; @endphp
                    <div wire:key="code-{{ $code->id }}" x-data="{ copied: false }" @class(['card flex items-center gap-3 p-4', 'opacity-60' => $full])>
                        <div class="min-w-0 flex-1">
                            <p class="font-mono text-lg font-semibold tracking-[0.06em] text-label">{{ $code->code }}</p>
                            <p class="mt-0.5 text-[13px] font-semibold">Potongan {{ $code->label() }}</p>
                            <p class="mt-0.5 text-xs text-muted">
                                {{ $code->description ? $code->description.' · ' : '' }}{{ $full ? 'Kuota habis' : ($code->ends_on ? 's/d '.\App\Support\IndoDate::short($code->ends_on) : 'Tanpa batas waktu') }}
                            </p>
                        </div>
                        @unless ($full)
                            <button type="button" class="btn-secondary h-10 shrink-0 px-4 text-[13px]"
                                    x-on:click="navigator.clipboard?.writeText('{{ $code->code }}'); copied = true; setTimeout(() => copied = false, 1800)">
                                <span x-show="!copied">Salin</span><span x-show="copied" x-cloak>Tersalin</span>
                            </button>
                        @endunless
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="px-4 pb-6 pt-6">
        <p class="eyebrow">// Semua promo jam sepi</p>
        @if ($running->isNotEmpty())
            <div class="mt-3 flex flex-col gap-2">
                @foreach ($running as $p)
                    <a href="{{ route('venues.show', $p->venue) }}#jadwal" wire:navigate wire:key="run-{{ $p->id }}" class="card flex items-center gap-3 p-3.5">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-md bg-promo-bg font-mono text-sm font-bold text-promo">-{{ $p->discount_percent }}%</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold">{{ $p->venue->name }}</p>
                            <p class="mt-0.5 truncate text-xs text-muted">{{ $p->name }} · {{ PromoFeed::daysLabel($p->days ?? []) }} · {{ $p->hoursLabel() }}</p>
                        </div>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="shrink-0 text-muted" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                    </a>
                @endforeach
            </div>
        @else
            <div class="card mt-3 p-4 text-center">
                <p class="font-semibold">Belum ada promo jam sepi</p>
                <p class="mt-1 text-[13px] text-muted">Venue mitra akan memasang promo di jam-jam sepi. Pantau terus ya.</p>
            </div>
        @endif
    </section>
</div>
