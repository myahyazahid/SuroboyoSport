@php
    use App\Support\IndoDate;
    use App\Support\Money;
    $day = $this->day();
    $court = $this->court;
    $quote = $this->quote;
    $availability = $this->availability;
    // Jam yang sudah lewat tidak ditampilkan supaya papan hari ini mulai dari jam yang masih relevan.
    $slots = collect($this->grid)->where('state', '!=', 'past')->values();
    $freeCount = $slots->where('state', 'free')->count();
    $range = $picked ? sprintf('%02d:00 – %02d:00', min($picked), max($picked) + 1) : null;
@endphp
<section class="pt-6" id="jadwal" wire:poll.10s="refreshSlots">
    @if ($this->courts->isEmpty())
        <div class="px-5">
            <h2 class="font-display text-lg font-semibold">Jadwal & booking</h2>
            <p class="mt-3 text-sm text-muted">Venue ini belum menambahkan lapangan.</p>
        </div>
    @else
        {{-- Strip tanggal per minggu: 7 hari selalu muat selebar layar, pindah minggu pakai panah. --}}
        @php
            $weeks = array_chunk($this->days(), 7);
            $activeWeek = (int) collect($weeks)->search(fn (array $w) => collect($w)->contains(fn ($d) => $d->isSameDay($day)));
        @endphp
        <div class="px-5" x-data="{ week: {{ $activeWeek }} }" role="group" aria-label="Pilih tanggal">
            @foreach ($weeks as $i => $week)
                <div x-show="week === {{ $i }}" @if ($i !== $activeWeek) x-cloak @endif wire:key="week-{{ $week[0]->toDateString() }}">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-display text-lg font-semibold">{{ IndoDate::range($week[0], $week[count($week) - 1]) }}</h2>
                        <div class="-mr-2.5 flex shrink-0">
                            <button type="button" x-on:click="week--" @disabled($i === 0) aria-label="Minggu sebelumnya" class="flex size-11 items-center justify-center rounded-md text-soft hover:bg-surface2 disabled:pointer-events-none disabled:text-line2">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
                            </button>
                            <button type="button" x-on:click="week++" @disabled($i === count($weeks) - 1) aria-label="Minggu berikutnya" class="flex size-11 items-center justify-center rounded-md text-soft hover:bg-surface2 disabled:pointer-events-none disabled:text-line2">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                            </button>
                        </div>
                    </div>
                    <div class="grid grid-cols-7 border-b border-line2">
                        @foreach ($week as $d)
                            @php $active = $d->isSameDay($day); @endphp
                            <button type="button" wire:click="selectDate('{{ $d->toDateString() }}')" wire:key="day-{{ $d->toDateString() }}"
                                aria-pressed="{{ $active ? 'true' : 'false' }}" aria-label="{{ IndoDate::long($d) }}{{ $d->isToday() ? ', hari ini' : '' }}"
                                @class(['relative pb-2.5 pt-1.5 text-center transition-colors', 'text-label' => $active, 'text-ink hover:text-label' => ! $active])>
                                <span @class(['block text-[13px]', 'text-muted' => ! $active])>{{ IndoDate::dayShort($d) }}</span>
                                <span class="block font-display text-[19px] font-semibold leading-tight">{{ $d->day }}</span>
                                @if ($active)
                                    <span aria-hidden="true" class="absolute inset-x-2 -bottom-px h-[3px] rounded-t-[3px] bg-brand-hover"></span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Kartu lapangan geser --}}
        @if ($this->courts->count() > 1)
            <div class="pt-5">
                <div class="flex items-baseline justify-between px-5">
                    <h3 class="font-display text-base font-semibold">Pilih lapangan</h3>
                    @if ($this->courts->count() > 2)
                        <span class="text-xs text-muted">Geser untuk lihat semua</span>
                    @endif
                </div>
                <div role="group" aria-label="Pilih lapangan" class="mt-2.5 flex snap-x scroll-px-5 gap-2 overflow-x-auto px-5 pb-1 [scrollbar-width:none]">
                    @foreach ($this->courts as $c)
                        @php
                            $on = $c->id === $courtId;
                            $info = $availability[$c->id];
                            [$status, $tone] = match (true) {
                                ! $info['open'] => ['Tutup', 'text-muted'],
                                $info['free'] === 0 => ['Penuh', 'text-muted'],
                                $info['promo'] !== null => [$info['free'].' jam · promo', 'text-promo-text'],
                                default => [$info['free'].' jam kosong', 'text-ok'],
                            };
                        @endphp
                        <button type="button" wire:click="selectCourt({{ $c->id }})" wire:key="court-card-{{ $c->id }}"
                            aria-pressed="{{ $on ? 'true' : 'false' }}"
                            @class([
                                'relative w-[128px] shrink-0 snap-start rounded-[14px] p-2 text-left ring-inset transition-shadow',
                                'bg-surface2 ring-2 ring-brand-hover' => $on,
                                'bg-surface ring-1 ring-line hover:ring-brand-border' => ! $on,
                            ])>
                            <span aria-hidden="true" class="relative block h-11 overflow-hidden rounded-[10px]" style="background: {{ $c->sport->color() }}">
                                <span class="absolute inset-1.5 rounded-[3px] border-2 border-white/50"></span>
                                <span class="absolute inset-y-1.5 left-1/2 border-l-2 border-white/50"></span>
                            </span>
                            @if ($on)
                                <span aria-hidden="true" class="absolute right-1 top-1 flex size-[22px] items-center justify-center rounded-full bg-brand-hover text-white">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><path d="M5 12l5 5 9-10"/></svg>
                                </span>
                            @endif
                            <span class="mt-2 block truncate text-[13px] font-semibold">{{ $c->name }}</span>
                            <span class="block truncate text-[11px] text-muted">{{ $c->surface ?: $c->sport->label() }}</span>
                            <span class="mt-1 block text-[11px] font-semibold {{ $tone }}">{{ $status }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Papan slot: jam di kiri, status + harga di kanan --}}
        <div class="px-5 pt-5">
            <div class="flex items-baseline justify-between gap-3">
                <h3 class="min-w-0 truncate font-display text-base font-semibold">{{ $court->name }} · {{ IndoDate::short($day) }}</h3>
                @if ($slots->isNotEmpty())
                    <span class="shrink-0 text-xs text-muted">{{ $freeCount ? $freeCount.' jam kosong' : 'Penuh' }}</span>
                @endif
            </div>

            @if ($notice)
                <div role="alert" class="mt-2.5 rounded-xl border border-promo-line bg-promo-bg px-3 py-2.5 text-[13px] text-promo-text">{{ $notice }}</div>
            @endif

            @if ($this->grid === [])
                <p class="mt-3 rounded-xl border border-line bg-surface p-4 text-sm text-muted">Lapangan ini tutup di {{ IndoDate::dayLong($day) }}. Coba tanggal lain.</p>
            @elseif ($slots->isEmpty())
                <p class="mt-3 rounded-xl border border-line bg-surface p-4 text-sm text-muted">Semua jam hari ini sudah lewat. Coba tanggal lain.</p>
            @else
                <ul class="mt-2.5 overflow-hidden rounded-lg border border-line bg-surface" aria-label="Pilih jam">
                    @foreach ($slots as $slot)
                        @php
                            $hour = $slot['hour'];
                            $label = sprintf('%02d:00–%02d:00', $hour, $hour + 1);
                            $free = $slot['state'] === 'free';
                            $on = in_array($hour, $picked, true);
                            [$note, $tone] = match (true) {
                                $on => ['Dipilih', 'bg-brand-hover text-white'],
                                ! $free => ['Booked', 'bg-slot-booked text-slot-booked-text'],
                                (bool) $slot['promo'] => ['Promo', 'bg-badge-promo text-slot-promo-text'],
                                default => ['Kosong', 'bg-slot-free text-slot-free-text'],
                            };
                        @endphp
                        <li wire:key="slot-{{ $courtId }}-{{ $date }}-{{ $hour }}" class="border-t border-line first:border-t-0">
                            <button type="button" wire:click="pickHour({{ $hour }})" @disabled(! $free) aria-pressed="{{ $on ? 'true' : 'false' }}"
                                aria-label="{{ $label }}, {{ $note }}{{ $free ? ', '.Money::rupiah($slot['final']) : '' }}{{ $slot['promo'] && $free ? ', diskon '.$slot['promo'].' persen' : '' }}"
                                @class(['group grid w-full grid-cols-[108px_minmax(0,1fr)] text-left text-[13px] disabled:cursor-not-allowed', 'bg-surface2' => $on])>
                                <span @class(['flex items-center whitespace-nowrap border-r border-line pl-3 font-mono text-xs', 'text-muted' => ! $free])>{{ $label }}</span>
                                <span class="block px-2 py-[5px]">
                                    <span class="flex h-9 items-center justify-between gap-2 rounded-sm px-3 font-semibold {{ $tone }}">
                                        <span class="flex items-center gap-1.5">
                                            @unless ($free)
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                                            @endunless
                                            {{ $note }}
                                            @if ($free && $slot['promo'])
                                                <span class="font-mono text-xs">-{{ $slot['promo'] }}%</span>
                                            @endif
                                        </span>
                                        @if ($free)
                                            <span class="flex items-center gap-1.5 whitespace-nowrap font-bold">
                                                {{ Money::rupiah($slot['final']) }}
                                                @if ($on)
                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg>
                                                @endif
                                            </span>
                                        @endif
                                    </span>
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif

            <p class="mt-3 text-xs leading-normal text-muted">
                Pilih sampai {{ config('booking.max_hours') }} jam berurutan. Slot yang kamu pilih dikunci {{ config('booking.hold_minutes') }} menit selama pembayaran, jadi tidak bisa dibooking orang lain.
            </p>
        </div>
    @endif

    {{-- Kartu nominal mengambang: ringkasan + lanjut --}}
    @if ($quote && ! $checkout)
        <div data-booking-bar class="fixed inset-x-0 bottom-[calc(68px+12px)] z-30 mx-auto w-full max-w-[480px] px-3">
            <div class="flex items-center gap-3 rounded-[20px] border border-brand-border bg-surface py-3 pl-[18px] pr-3 shadow-[0_12px_32px_rgba(76,59,176,0.22)]">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs text-muted">{{ count($picked) }} jam · {{ $range }} · {{ $court->name }}</p>
                    <p class="mt-0.5 flex flex-wrap items-baseline gap-x-1.5 font-display text-[22px] font-bold leading-tight text-soft">
                        {{ Money::rupiah($quote['court_price'] - $quote['discount']) }}
                        @if ($quote['discount'])
                            <s class="text-xs font-normal text-muted">{{ Money::rupiah($quote['court_price']) }}</s>
                        @endif
                    </p>
                </div>
                <button type="button" wire:click="openCheckout" class="flex h-12 shrink-0 items-center gap-1.5 rounded-[14px] bg-brand-hover px-5 font-display text-base font-semibold text-white transition-colors hover:bg-soft">
                    Lanjut
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                </button>
            </div>
        </div>
    @endif

    {{-- Data & cek: halaman penuh dengan ringkasan berbentuk tiket --}}
    @if ($checkout && $quote)
        <div class="fixed inset-0 z-40 flex justify-center bg-[#0E0A1F]/60" x-data x-on:keydown.escape.window="$wire.closeCheckout()">
            <form wire:submit="book" role="dialog" aria-modal="true" aria-labelledby="checkout-title"
                class="flex h-dvh w-full max-w-[480px] flex-col overflow-y-auto overscroll-contain bg-bg">
                <div class="shrink-0 bg-soft px-5 pb-24 pt-4 text-white">
                    <div class="flex items-center gap-3">
                        <button type="button" wire:click="closeCheckout" aria-label="Kembali pilih jam" class="flex size-11 shrink-0 items-center justify-center rounded-md border border-white/30 text-white hover:bg-white/10">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
                        </button>
                        <h2 id="checkout-title" class="font-display text-xl font-semibold">Tiket kamu hampir jadi</h2>
                    </div>
                </div>

                <div class="relative mx-4 -mt-20 shrink-0 rounded-[20px] border border-line bg-surface">
                    <div class="px-[18px] pb-3.5 pt-4">
                        <p class="eyebrow">{{ $court->sport->label() }} · {{ $court->name }}</p>
                        <p class="mt-1 font-display text-lg font-semibold">{{ $court->venue->name }}</p>
                        <dl class="mt-3 grid grid-cols-[1fr_1.3fr_auto] gap-2 text-sm">
                            <div><dt class="text-[11px] text-muted">Tanggal</dt><dd class="mt-0.5 font-semibold">{{ IndoDate::short($day) }}</dd></div>
                            <div><dt class="text-[11px] text-muted">Jam</dt><dd class="mt-0.5 whitespace-nowrap font-mono text-[13px] leading-5">{{ $range }}</dd></div>
                            <div><dt class="text-[11px] text-muted">Durasi</dt><dd class="mt-0.5 font-semibold">{{ count($picked) }} jam</dd></div>
                        </dl>
                    </div>
                    <div aria-hidden="true" class="relative mx-4 border-t-2 border-dashed border-line2">
                        <span class="absolute -left-[27px] -top-[11px] size-5 rounded-full border border-line bg-bg [clip-path:inset(0_0_0_50%)]"></span>
                        <span class="absolute -right-[27px] -top-[11px] size-5 rounded-full border border-line bg-bg [clip-path:inset(0_50%_0_0)]"></span>
                    </div>
                    <dl class="flex flex-col gap-1.5 px-[18px] pb-4 pt-3.5 text-[13px]">
                        <div class="flex justify-between"><dt class="text-muted">Sewa lapangan {{ count($picked) }} jam</dt><dd>{{ Money::rupiah($quote['court_price']) }}</dd></div>
                        @if ($quote['discount'])
                            <div class="flex justify-between text-promo"><dt>Promo jam sepi</dt><dd>-{{ Money::rupiah($quote['discount']) }}</dd></div>
                        @endif
                        @if ($quote['code_discount'])
                            <div class="flex justify-between text-promo"><dt>Kode {{ $promoCode }}</dt><dd>-{{ Money::rupiah($quote['code_discount']) }}</dd></div>
                        @endif
                        <div class="flex justify-between"><dt class="text-muted">Biaya layanan</dt><dd>{{ Money::rupiah($quote['service_fee']) }}</dd></div>
                        <div class="mt-1 flex items-baseline justify-between">
                            <dt class="font-semibold">Total bayar</dt>
                            <dd class="font-display text-[22px] font-bold">{{ Money::rupiah($quote['total']) }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="flex flex-1 flex-col gap-3.5 px-5 pb-5 pt-[18px]">
                    <div>
                        <div class="overflow-hidden rounded-2xl border border-line bg-surface">
                            <label for="name" class="block border-b border-line px-3.5 pb-2 pt-2.5 focus-within:bg-surface2">
                                <span class="block text-[11px] font-semibold text-muted">Nama pemesan</span>
                                <input id="name" type="text" wire:model="name" autocomplete="name" placeholder="Nama kamu atau tim" @error('name') aria-invalid="true" @enderror
                                    class="w-full bg-transparent pt-1 text-base outline-none placeholder:text-muted">
                            </label>
                            <label for="phone" class="block px-3.5 pb-2 pt-2.5 focus-within:bg-surface2">
                                <span class="block text-[11px] font-semibold text-muted">WhatsApp, untuk e-tiket</span>
                                <input id="phone" type="tel" inputmode="tel" wire:model="phone" autocomplete="tel" placeholder="0812 3456 7890" @error('phone') aria-invalid="true" @enderror
                                    class="w-full bg-transparent pt-1 text-base outline-none placeholder:text-muted">
                            </label>
                        </div>
                        @error('name') <p class="mt-1.5 text-xs text-danger">{{ $message }}</p> @enderror
                        @error('phone') <p class="mt-1.5 text-xs text-danger">{{ $message }}</p> @enderror
                        <p class="mt-1.5 text-xs text-muted">{{ $player ? 'Booking otomatis tersimpan di akunmu.' : 'Tidak perlu daftar akun.' }}</p>
                    </div>

                    @if ($promoCode)
                        <div class="flex items-center justify-between gap-3 rounded-[14px] bg-promo-bg py-1 pl-3.5 pr-1 text-[13px] text-promo-text">
                            <span>Kode <b class="font-mono">{{ $promoCode }}</b> dipakai</span>
                            <button type="button" wire:click="removePromo" class="h-11 px-3 font-semibold underline">Hapus</button>
                        </div>
                    @else
                        <div>
                            <label for="promo" class="text-[13px] font-semibold">Kode promo komunitas <span class="font-normal text-muted">(opsional)</span></label>
                            <div class="mt-1.5 flex gap-2">
                                <input id="promo" type="text" wire:model="promoInput" wire:keydown.enter.prevent="applyPromo" autocomplete="off" placeholder="Contoh: FUTSALITS"
                                    class="h-12 min-w-0 flex-1 rounded-xl border border-line2 bg-surface px-3.5 font-mono text-base uppercase outline-none placeholder:text-muted focus:border-brand-hover">
                                <button type="button" wire:click="applyPromo" class="btn-secondary h-12 shrink-0 bg-surface px-4 text-sm" wire:loading.attr="disabled" wire:target="applyPromo">Pakai</button>
                            </div>
                            @if ($promoError) <p class="mt-1 text-xs text-danger">{{ $promoError }}</p> @endif
                        </div>
                    @endif

                    @if (\App\Support\PaymentMethods::both())
                        <fieldset>
                            <legend class="text-[13px] font-semibold">Bayar pakai</legend>
                            <div class="mt-2 grid grid-cols-2 gap-1 rounded-[14px] bg-surface2 p-1">
                                @foreach (['gateway' => ['QRIS otomatis', 'Langsung lunas'], 'manual' => ['Transfer manual', 'Upload bukti']] as $value => [$title, $hint])
                                    <label @class([
                                        'relative flex min-h-[52px] cursor-pointer flex-col items-center justify-center rounded-[10px] text-center has-focus-visible:outline-2 has-focus-visible:outline-brand-hover',
                                        'bg-surface text-ink shadow-[0_1px_3px_rgba(20,14,46,0.12)]' => $method === $value,
                                        'text-muted' => $method !== $value,
                                    ])>
                                        <input type="radio" wire:model.live="method" value="{{ $value }}" class="sr-only">
                                        <span class="text-sm font-semibold">{{ $title }}</span>
                                        <span class="text-[11px]">{{ $hint }}{{ $value === 'gateway' ? ' · Disarankan' : '' }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif
                </div>

                <div class="sticky bottom-0 shrink-0 border-t border-line bg-bar px-4 pb-[calc(12px+env(safe-area-inset-bottom))] pt-3">
                    <button type="submit" class="flex h-[54px] w-full items-center justify-center rounded-2xl bg-brand-hover px-4 font-display text-base font-semibold text-white transition-colors hover:bg-soft disabled:opacity-60" wire:loading.attr="disabled" wire:target="book">
                        <span wire:loading.remove wire:target="book">Kunci slot & bayar {{ Money::rupiah($quote['total']) }}</span>
                        <span wire:loading wire:target="book">Mengunci slot…</span>
                    </button>
                    <p class="mt-2 text-center text-xs text-muted">Slot dikunci {{ config('booking.hold_minutes') }} menit selama kamu bayar.@if ($method === 'manual') Nominal transfer ditambah kode unik 3 digit.@endif</p>
                </div>
            </form>
        </div>
    @endif
</section>
