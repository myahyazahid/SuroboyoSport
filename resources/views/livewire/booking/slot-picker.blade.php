@php
    use App\Support\IndoDate;
    use App\Support\Money;
    $day = $this->day();
    $court = $this->court;
    $quote = $this->quote;
    $availability = $this->availability;
    // Jam yang sudah lewat tidak ditampilkan supaya timeline hari ini langsung mulai dari jam yang relevan.
    $slots = collect($this->grid)->where('state', '!=', 'past')->values();
    $freeCount = $slots->where('state', 'free')->count();
    $range = $picked ? sprintf('%02d:00 – %02d:00', min($picked), max($picked) + 1) : null;
    $canExtend = $picked && count($picked) < (int) config('booking.max_hours');
@endphp
<section class="pt-6" id="jadwal" wire:poll.10s="refreshSlots">
    @if ($this->courts->isEmpty())
        <div class="px-5">
            <h2 class="font-display text-lg font-semibold">Jadwal & booking</h2>
            <p class="mt-3 text-sm text-muted">Venue ini belum menambahkan lapangan.</p>
        </div>
    @else
        {{-- Pita ungu + kartu tanggal mengambang (14 hari, digeser) --}}
        <div class="bg-soft px-5 pb-[52px] pt-5 text-white">
            <p class="font-mono text-[11px] font-medium uppercase tracking-[0.08em] text-lavender">Booking lapangan{{ $this->courts->count() > 1 ? ' · '.$this->courts->count().' lapangan' : '' }}</p>
            <h2 class="mt-1 font-display text-xl font-semibold">Pilih jadwal main</h2>
        </div>
        <div class="relative mx-3 -mt-9 overflow-hidden rounded-[18px] border border-line bg-surface shadow-[0_8px_20px_rgba(20,14,46,0.08)]">
            <div class="flex snap-x gap-1.5 overflow-x-auto p-2.5 [scrollbar-width:none]" role="group" aria-label="Pilih tanggal">
                @foreach ($this->days() as $d)
                    @php $active = $d->isSameDay($day); @endphp
                    <button type="button" wire:click="selectDate('{{ $d->toDateString() }}')" wire:key="day-{{ $d->toDateString() }}"
                        aria-pressed="{{ $active ? 'true' : 'false' }}" aria-label="{{ IndoDate::long($d) }}"
                        @class([
                            'h-14 w-[50px] shrink-0 snap-start rounded-md border text-center transition-colors',
                            'border-brand-hover bg-brand-hover text-white' => $active,
                            'border-line bg-surface text-ink hover:border-brand-border' => ! $active,
                        ])>
                        <span @class(['block whitespace-nowrap text-[11px]', 'text-muted' => ! $active && ! $d->isToday(), 'font-semibold text-label' => ! $active && $d->isToday()])>{{ $d->isToday() ? 'Hari ini' : IndoDate::dayShort($d) }}</span>
                        <span class="block font-display text-lg font-semibold leading-tight">{{ $d->day }}</span>
                    </button>
                @endforeach
            </div>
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
                                default => [$info['free'].' jam kosong', 'text-free'],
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

        {{-- Timeline jam --}}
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
                <ul class="mt-2.5 flex flex-col gap-1.5" aria-label="Pilih jam">
                    @foreach ($slots as $slot)
                        @php
                            $hour = $slot['hour'];
                            $on = in_array($hour, $picked, true);
                            $label = sprintf('%02d:00', $hour);
                            $free = $slot['state'] === 'free';
                            $extends = $canExtend && ($hour === min($picked) - 1 || $hour === max($picked) + 1);
                            $note = match (true) {
                                ! $free => 'Terisi',
                                $extends => $slot['promo'] ? '+ 1 jam' : '+ Tambah 1 jam',
                                (bool) $slot['promo'] => 'Promo',
                                default => 'Kosong',
                            };
                        @endphp
                        @if ($on)
                            {{-- Semua jam terpilih digambar sebagai satu blok, di baris jam pertamanya. --}}
                            @continue($hour !== min($picked))
                            <li class="flex gap-3" wire:key="picked-{{ $courtId }}-{{ $date }}">
                                <div class="w-[46px] shrink-0 font-mono text-[13px] text-label" aria-hidden="true">
                                    @foreach ($picked as $h)
                                        <span @class(['flex h-11 items-center', 'mt-1.5' => ! $loop->first])>{{ sprintf('%02d:00', $h) }}</span>
                                    @endforeach
                                </div>
                                <div class="flex min-w-0 flex-1 flex-col justify-between gap-1 rounded-[14px] bg-brand-hover py-1.5 pl-3.5 pr-1.5 text-white">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="text-[13px] font-semibold">Pilihanmu · {{ count($picked) }} jam</p>
                                            <p class="font-display text-xl font-bold leading-tight">{{ $range }}</p>
                                        </div>
                                        <button type="button" wire:click="clearPicked" aria-label="Hapus pilihan jam" class="flex size-11 shrink-0 items-center justify-center rounded-[10px] text-white hover:bg-white/15">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                                        </button>
                                    </div>
                                    @if (count($picked) > 1)
                                        <button type="button" wire:click="pickHour({{ max($picked) }})" class="h-9 self-start rounded-[10px] text-xs font-semibold text-white underline underline-offset-2">Kurangi 1 jam</button>
                                    @endif
                                </div>
                            </li>
                        @else
                            <li class="flex gap-3" wire:key="slot-{{ $courtId }}-{{ $date }}-{{ $hour }}">
                                <span class="flex h-11 w-[46px] shrink-0 items-center font-mono text-[13px] text-muted" aria-hidden="true">{{ $label }}</span>
                                <button type="button" wire:click="pickHour({{ $hour }})" @disabled(! $free)
                                    aria-label="{{ $label }}, {{ $note }}{{ $free ? ', '.Money::rupiah($slot['final']) : '' }}{{ $slot['promo'] && $free ? ', diskon '.$slot['promo'].' persen' : '' }}"
                                    @class([
                                        'flex h-11 min-w-0 flex-1 items-center justify-between gap-2 rounded-md border px-3.5 text-[13px] transition-colors',
                                        'cursor-not-allowed border-off bg-off text-muted' => ! $free,
                                        'border-dashed border-brand-border bg-surface text-soft hover:border-brand-hover' => $free && $extends,
                                        'border-promo-line bg-promo-bg text-promo-text hover:border-promo' => $free && ! $extends && $slot['promo'],
                                        'border-free-line bg-free-bg text-free hover:border-cyan' => $free && ! $extends && ! $slot['promo'],
                                    ])>
                                    <span class="flex min-w-0 items-center gap-1.5">
                                        <span @class(['truncate', 'font-semibold' => $free])>{{ $note }}</span>
                                        @if ($free && $slot['promo'])
                                            <span aria-hidden="true" class="shrink-0 rounded-full bg-badge-promo px-1.5 py-px font-mono text-[11px] font-semibold text-[#1A1206]">-{{ $slot['promo'] }}%</span>
                                        @endif
                                    </span>
                                    @if ($free)
                                        <span class="flex shrink-0 items-baseline gap-1.5">
                                            @if ($slot['promo'])
                                                <s class="text-xs">{{ Money::rupiah($slot['price']) }}</s>
                                            @endif
                                            <b>{{ Money::rupiah($slot['final']) }}</b>
                                        </span>
                                    @endif
                                </button>
                            </li>
                        @endif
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
                    <p class="truncate text-xs text-muted">{{ count($picked) }} jam · {{ IndoDate::short($day) }} · {{ $court->name }}</p>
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
