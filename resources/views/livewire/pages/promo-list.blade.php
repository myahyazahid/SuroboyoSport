@php
    use App\Services\PromoFeed;
    use App\Support\IndoDate;
    use App\Support\Money;

    $short = fn (int $v) => $v >= 1_000_000 ? rtrim(rtrim(number_format($v / 1_000_000, 1, ',', ''), '0'), ',').'jt' : rtrim(rtrim(number_format($v / 1000, 1, ',', ''), '0'), ',').'rb';
    $dots = fn (int $h) => sprintf('%02d.00', $h);
    $until = $today->max(fn ($row) => $row['promo']->end_hour);
@endphp
<div>
    <x-page-header eyebrow="Promo" title="Main lebih hemat">
        @if ($hero)
            @php
                $part = match (true) { $hero->start_hour < 10 => 'Main pagi', $hero->start_hour < 15 => 'Main siang', $hero->start_hour < 18 => 'Main sore', default => 'Main malam' };
            @endphp
            <a href="{{ route('venues.show', $hero->venue) }}#jadwal" wire:navigate class="relative mt-3.5 block h-[118px] overflow-hidden rounded-[18px] bg-white text-[#140E2E]">
                <div class="absolute left-4 top-4 w-[190px]">
                    <p class="font-mono text-[10.5px] font-semibold uppercase leading-none tracking-[0.08em] text-promo">Jam sepi</p>
                    <p class="mt-1.5 font-display text-[19px] font-bold leading-[1.15]">{{ $part }},<br>hemat sampai {{ $hero->discount_percent }}%</p>
                    <p class="mt-1.5 truncate text-xs font-semibold text-label">{{ PromoFeed::daysLabel($hero->days ?? []) }} {{ $dots($hero->start_hour) }}–{{ $dots($hero->end_hour) }} ›</p>
                </div>
                <div aria-hidden="true" class="absolute -right-1 top-1.5 h-[110px] w-[120px]">
                    <div class="absolute right-3.5 top-0"><x-color-icon name="stopwatch" :size="70" /></div>
                    <div class="absolute bottom-0 left-0 -rotate-[14deg]"><x-color-icon name="tag" :size="62" /></div>
                </div>
            </a>
        @else
            <p class="mt-1.5 text-[13px] text-white/90">Diskon jam sepi dari venue dan kode promo dari kami.</p>
        @endif
    </x-page-header>

    <nav aria-label="Filter olahraga" class="flex gap-2 overflow-x-auto px-3.5 pt-3.5 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
        <button type="button" wire:click="setSport('')" aria-pressed="{{ $sport === '' ? 'true' : 'false' }}" @class([
            'inline-flex h-[38px] shrink-0 items-center rounded-full border px-3.5 text-[13px] font-semibold transition',
            'border-brand bg-brand text-white' => $sport === '',
            'border-line bg-surface text-ink hover:border-brand-border' => $sport !== '',
        ])>Semua</button>
        @foreach ($sports as $s)
            <button type="button" wire:click="setSport('{{ $s->value }}')" wire:key="chip-{{ $s->value }}" aria-pressed="{{ $sport === $s->value ? 'true' : 'false' }}" @class([
                'inline-flex h-[38px] shrink-0 items-center gap-1.5 rounded-full border py-0 pl-1.5 pr-3 text-[13px] font-semibold transition',
                'border-brand bg-brand text-white' => $sport === $s->value,
                'border-line bg-surface text-ink hover:border-brand-border' => $sport !== $s->value,
            ])>
                <span class="flex size-[26px] items-center justify-center rounded-full bg-white"><x-sport-icon :sport="$s" :size="20" /></span>{{ $s->label() }}
            </button>
        @endforeach
    </nav>

    <section class="pt-[18px]">
        <div class="flex items-center justify-between px-4">
            <h2 class="font-display text-[17px] font-semibold">Jam sepi hari ini</h2>
            @if ($until)
                <span class="flex items-center gap-1 text-xs font-semibold text-promo">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 1.5"/></svg>
                    sampai {{ $dots($until) }}
                </span>
            @endif
        </div>
        @if ($today->isNotEmpty())
            <div class="flex snap-x gap-2.5 overflow-x-auto px-3.5 pb-1 pt-2.5 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                @foreach ($today as $row)
                    @php
                        $p = $row['promo'];
                        $color = \App\Enums\Sport::tryFrom($row['sports'][0] ?? '')?->color() ?? '#5B3FA8';
                    @endphp
                    <a href="{{ route('venues.show', $row['venue']) }}#jadwal" wire:navigate wire:key="today-{{ $p->id }}"
                       class="w-[210px] shrink-0 snap-start overflow-hidden rounded-lg border border-line bg-surface transition hover:border-brand-border">
                        <div class="relative h-[78px]" style="background: {{ $color }}">
                            @if ($row['venue']->photoUrl())
                                <img src="{{ $row['venue']->photoUrl() }}" alt="" class="size-full object-cover">
                            @else
                                <div aria-hidden="true" class="absolute inset-y-3 left-3 right-10 rounded-[4px] border-2 border-white/50"></div>
                                <div aria-hidden="true" class="absolute inset-y-3 left-1/2 border-l-2 border-white/50"></div>
                            @endif
                            <span class="absolute right-2.5 top-2.5 rounded-xs bg-badge-promo px-2 py-1.5 font-mono text-xs font-bold leading-none text-[#1A1206]">-{{ $p->discount_percent }}%</span>
                        </div>
                        <div class="px-3 pb-3 pt-2.5">
                            <p class="truncate font-display text-sm font-semibold leading-tight">{{ $row['venue']->name }}</p>
                            <p class="mt-[3px] truncate font-mono text-[11px] font-semibold text-promo-text">{{ $p->hoursLabel() }}</p>
                            @if ($row['price'])
                                <div class="mt-1.5 flex items-baseline gap-1.5">
                                    <b class="font-display text-base font-bold text-promo">{{ Money::rupiah($row['price']) }}</b>
                                    @if ($row['normal'] && $row['normal'] > $row['price'])
                                        <span class="text-[11px] text-muted line-through">{{ Money::rupiah($row['normal']) }}</span>
                                    @endif
                                </div>
                            @endif
                            <p class="mt-1.5 text-[11.5px] font-semibold text-free">{{ $row['free'] }} slot kosong</p>
                        </div>
                    </a>
                @endforeach
            </div>
        @else
            <div class="mx-3.5 mt-2.5 rounded-lg border border-dashed border-line2 bg-surface px-4 py-5 text-center">
                <p class="font-semibold">Belum ada slot promo yang kosong hari ini</p>
                <p class="mt-1 text-[13px] text-muted">Cek promo lain di bawah, atau cari slot biasa.</p>
            </div>
        @endif
    </section>

    @if ($codes->isNotEmpty())
        <section class="px-3.5 pt-[18px]">
            <div class="px-0.5">
                <h2 class="font-display text-[17px] font-semibold">Kode promo</h2>
                <p class="mt-0.5 text-xs text-muted">Salin, lalu tempel di kolom kode promo saat checkout.</p>
            </div>
            <div class="mt-2.5 flex flex-col gap-2.5">
                @foreach ($codes->sortBy(fn ($c) => $c->quota !== null && $c->active_bookings_count >= $c->quota)->values() as $code)
                    @php
                        $full = $code->quota !== null && $code->active_bookings_count >= $code->quota;
                        $percent = $code->discount_type === \App\Models\PromoCode::PERCENT;
                        $big = $percent ? $code->discount_value.'%' : $short($code->discount_value);
                        $small = $percent && $code->max_discount ? 'maks '.$short($code->max_discount) : 'potongan';
                        $stub = $full ? 'bg-[#94A3B8]' : ($percent ? 'bg-[#F59E0B]' : 'bg-brand');
                    @endphp
                    <div wire:key="code-{{ $code->id }}" x-data="{ copied: false }" @class(['relative flex overflow-hidden rounded-lg border border-line bg-surface', 'opacity-55' => $full])>
                        <div class="flex w-[92px] shrink-0 flex-col items-center justify-center gap-0.5 px-1.5 py-3.5 text-white {{ $stub }}">
                            <span class="font-display text-[21px] font-bold leading-none">{{ $big }}</span>
                            <span class="text-[11px] font-semibold opacity-90">{{ $small }}</span>
                        </div>
                        <div aria-hidden="true" class="absolute -top-[9px] left-[83px] size-[18px] rounded-full border border-line bg-bg"></div>
                        <div aria-hidden="true" class="absolute -bottom-[9px] left-[83px] size-[18px] rounded-full border border-line bg-bg"></div>
                        <div class="flex min-w-0 flex-1 items-center gap-2.5 border-l-2 border-dashed border-line py-3 pl-4 pr-3">
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-mono text-[15px] font-bold tracking-[0.04em] text-label">{{ $code->code }}</p>
                                <p class="mt-[3px] text-[12.5px] font-semibold">Potongan {{ $code->label() }}</p>
                                <p class="mt-0.5 text-[11.5px] text-muted">
                                    {{ $code->description ? $code->description.' · ' : '' }}{{ $full ? 'Kuota habis' : ($code->ends_on ? 's/d '.$code->ends_on->day.' '.IndoDate::month($code->ends_on) : 'Tanpa batas waktu') }}
                                </p>
                            </div>
                            @if ($full)
                                <span class="shrink-0 rounded-xs bg-off px-1.5 py-1 font-mono text-[10px] font-bold text-muted">HABIS</span>
                            @else
                                <button type="button" class="h-[34px] shrink-0 rounded-sm bg-brand px-3.5 text-[12.5px] font-bold text-white transition hover:bg-brand-hover"
                                        x-on:click="navigator.clipboard?.writeText('{{ $code->code }}'); copied = true; setTimeout(() => copied = false, 1800)">
                                    <span x-show="!copied">Salin</span><span x-show="copied" x-cloak>Tersalin</span>
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="px-3.5 pb-6 pt-[18px]">
        <h2 class="px-0.5 font-display text-[17px] font-semibold">Semua promo jam sepi</h2>
        @if ($running->isNotEmpty())
            <div class="mt-2.5 flex flex-col gap-2">
                @foreach ($running as $p)
                    <a href="{{ route('venues.show', $p->venue) }}#jadwal" wire:navigate wire:key="run-{{ $p->id }}" class="flex items-center gap-3 rounded-lg border border-line bg-surface p-3 transition hover:border-brand-border">
                        <span class="flex size-[46px] shrink-0 items-center justify-center rounded-[14px] bg-promo-bg font-mono text-sm font-bold text-promo">-{{ $p->discount_percent }}%</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-display text-[14.5px] font-semibold">{{ $p->venue->name }}</p>
                            <p class="mt-0.5 truncate text-xs text-muted">{{ $p->name }} · {{ PromoFeed::daysLabel($p->days ?? []) }} · {{ $p->hoursLabel() }}</p>
                        </div>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="shrink-0 text-muted" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                    </a>
                @endforeach
            </div>
        @else
            <div class="mt-2.5 rounded-lg border border-dashed border-line2 bg-surface px-4 py-5 text-center">
                <p class="font-semibold">Belum ada promo jam sepi</p>
                <p class="mt-1 text-[13px] text-muted">Venue mitra akan memasang promo di jam-jam sepi. Pantau terus ya.</p>
            </div>
        @endif
    </section>
</div>
