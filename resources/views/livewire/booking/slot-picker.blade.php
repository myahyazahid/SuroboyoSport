@php
    use App\Support\IndoDate;
    use App\Support\Money;
    $day = $this->day();
    $court = $this->court;
    $slots = $this->grid;
    $quote = $this->quote;
    $prices = collect($slots)->pluck('price')->unique();
@endphp
<section class="px-5 pt-6" id="jadwal" wire:poll.10s="refreshSlots">
    <h2 class="font-display text-lg font-semibold">Jadwal & booking</h2>

    @if ($this->courts->isEmpty())
        <p class="mt-3 text-sm text-muted">Venue ini belum menambahkan lapangan.</p>
    @else
        {{-- Tab lapangan --}}
        <div role="tablist" aria-label="Pilih lapangan" class="mt-3 flex gap-1.5 overflow-x-auto rounded-[14px] bg-surface p-1">
            @foreach ($this->courts as $c)
                <button type="button" role="tab" aria-selected="{{ $c->id === $courtId ? 'true' : 'false' }}"
                    wire:click="selectCourt({{ $c->id }})" wire:key="tab-{{ $c->id }}"
                    @class([
                        'h-11 min-w-[140px] flex-1 shrink-0 rounded-[10px] px-3 text-sm font-semibold whitespace-nowrap',
                        'bg-brand text-on-brand' => $c->id === $courtId,
                        'text-muted' => $c->id !== $courtId,
                    ])>
                    {{ $c->name }}{{ $c->surface ? ' · '.$c->surface : '' }}
                </button>
            @endforeach
        </div>

        {{-- Pilih tanggal (14 hari) --}}
        <div class="-mx-5 mt-3.5 flex gap-2 overflow-x-auto px-5 pb-1" aria-label="Pilih tanggal">
            @foreach ($this->days() as $d)
                @php $active = $d->isSameDay($day); @endphp
                <button type="button" wire:click="selectDate('{{ $d->toDateString() }}')" wire:key="day-{{ $d->toDateString() }}"
                    aria-pressed="{{ $active ? 'true' : 'false' }}" aria-label="{{ IndoDate::long($d) }}"
                    @class([
                        'h-[60px] w-[58px] shrink-0 rounded-xl border text-center',
                        'border-ink bg-ink text-bg' => $active,
                        'border-line2 text-soft' => ! $active,
                    ])>
                    <span class="block text-[11px] opacity-80">{{ $d->isToday() ? 'Hari ini' : IndoDate::dayShort($d) }}</span>
                    <span class="mt-0.5 block font-display text-lg font-semibold">{{ $d->day }}</span>
                </button>
            @endforeach
        </div>

        <div class="mt-5 flex items-baseline justify-between">
            <h3 class="font-display text-lg font-semibold">Pilih jam</h3>
            @if ($prices->isNotEmpty())
                <span class="text-xs text-muted">
                    {{ $prices->count() > 1 ? Money::rupiah($prices->min()).'–'.Money::rupiah($prices->max()) : Money::rupiah($prices->first()) }}/jam
                </span>
            @endif
        </div>

        @if ($notice)
            <div role="alert" class="mt-2.5 rounded-xl border border-promo-line bg-promo-bg px-3 py-2.5 text-[13px] text-promo-text">{{ $notice }}</div>
        @endif

        @if ($slots === [])
            <p class="mt-3 rounded-xl border border-line bg-surface p-4 text-sm text-muted">Lapangan ini tutup di {{ IndoDate::dayLong($day) }}. Coba tanggal lain.</p>
        @else
            <div class="mt-3 grid grid-cols-3 gap-2">
                @foreach ($slots as $slot)
                    @php
                        $on = in_array($slot['hour'], $picked, true);
                        $label = sprintf('%02d:00', $slot['hour']);
                        $promo = $slot['state'] === 'free' && $slot['promo'];
                        $note = match (true) {
                            $slot['state'] === 'taken' => 'Terisi',
                            $slot['state'] === 'past' => 'Lewat',
                            $on => 'Dipilih',
                            default => Money::rupiah($slot['final']),
                        };
                    @endphp
                    <button type="button" wire:key="slot-{{ $courtId }}-{{ $date }}-{{ $slot['hour'] }}"
                        wire:click="pickHour({{ $slot['hour'] }})"
                        @disabled($slot['state'] !== 'free')
                        aria-pressed="{{ $on ? 'true' : 'false' }}"
                        aria-label="{{ $label }}, {{ $note }}{{ $promo ? ', promo jam sepi diskon '.$slot['promo'].' persen' : '' }}"
                        @class([
                            'relative h-[52px] rounded-xl border text-center transition-colors',
                            'cursor-not-allowed border-off bg-off text-muted2 line-through' => $slot['state'] !== 'free',
                            'border-[#B4A6FC] bg-brand text-on-brand' => $on,
                            'border-promo-line bg-promo-bg text-promo-text hover:border-promo' => $promo && ! $on,
                            'border-free-line bg-free-bg text-free hover:border-cyan' => $slot['state'] === 'free' && ! $on && ! $promo,
                        ])>
                        @if ($promo)
                            <span aria-hidden="true" @class(['absolute -right-1 -top-1.5 rounded-full px-1.5 py-px font-mono text-[10px] font-semibold', 'bg-badge-promo text-[#1A1206]' => ! $on, 'bg-white text-brand' => $on])>-{{ $slot['promo'] }}%</span>
                        @endif
                        <span class="block font-mono text-[13px]">{{ $label }}</span>
                        <span class="mt-0.5 block text-[11px] opacity-85">{{ $note }}</span>
                    </button>
                @endforeach
            </div>
        @endif

        <p class="mt-3 text-xs leading-normal text-muted">
            Pilih sampai {{ config('booking.max_hours') }} jam berurutan. Slot yang kamu pilih dikunci {{ config('booking.hold_minutes') }} menit selama pembayaran, jadi tidak bisa dibooking orang lain.
        </p>
    @endif

    {{-- Bar bawah: ringkasan + lanjut --}}
    @if ($quote)
        <div class="fixed inset-x-0 bottom-[68px] z-30 mx-auto flex w-full max-w-[480px] items-center gap-3.5 border-t border-line bg-bar px-5 py-3.5">
            <div class="min-w-0 flex-1">
                <p class="truncate text-xs text-muted">{{ count($picked) }} jam · {{ $court->name }} · {{ IndoDate::short($day) }} · {{ sprintf('%02d:00–%02d:00', min($picked), max($picked) + 1) }}</p>
                <p class="mt-0.5 font-display text-xl font-semibold">
                    {{ Money::rupiah($quote['court_price'] - $quote['discount']) }}
                    @if ($quote['discount'])
                        <span class="ml-1 text-sm font-normal text-muted line-through">{{ Money::rupiah($quote['court_price']) }}</span>
                    @endif
                </p>
            </div>
            <button type="button" wire:click="openCheckout" class="btn-primary h-[52px] px-[22px] font-display text-base">Lanjut bayar</button>
        </div>
        <div class="h-[84px]" aria-hidden="true"></div>
    @endif

    {{-- Lembar checkout: nama + WA --}}
    @if ($checkout && $quote)
        <div class="fixed inset-0 z-40 flex items-end justify-center bg-[#0E0A1F]/60" wire:click.self="closeCheckout">
            <form wire:submit="book" role="dialog" aria-modal="true" aria-labelledby="checkout-title"
                class="max-h-[92dvh] w-full max-w-[480px] overflow-y-auto rounded-t-[20px] border-t border-line bg-bg px-5 pb-[calc(20px+env(safe-area-inset-bottom))] pt-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="eyebrow">Konfirmasi booking</p>
                        <h2 id="checkout-title" class="mt-1.5 font-display text-xl font-semibold">{{ $court->name }}</h2>
                        <p class="mt-0.5 text-sm text-muted">{{ IndoDate::short($day) }} · {{ sprintf('%02d:00–%02d:00', min($picked), max($picked) + 1) }} ({{ count($picked) }} jam)</p>
                    </div>
                    <button type="button" wire:click="closeCheckout" aria-label="Tutup" class="flex size-11 shrink-0 items-center justify-center rounded-md border border-line text-ink">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>

                <div class="mt-5 flex flex-col gap-3.5">
                    <div>
                        <label for="name" class="text-sm font-semibold">Nama pemesan</label>
                        <input id="name" type="text" wire:model="name" autocomplete="name" placeholder="Nama kamu atau tim"
                            class="mt-1.5 h-12 w-full rounded-xl border border-line2 bg-surface px-3.5 text-[15px] outline-none focus:border-brand">
                        @error('name') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="phone" class="text-sm font-semibold">Nomor WhatsApp</label>
                        <input id="phone" type="tel" inputmode="tel" wire:model="phone" autocomplete="tel" placeholder="0812 3456 7890"
                            class="mt-1.5 h-12 w-full rounded-xl border border-line2 bg-surface px-3.5 text-[15px] outline-none focus:border-brand">
                        <p class="mt-1 text-xs text-muted">Konfirmasi booking dikirim ke nomor ini. {{ $player ? 'Booking otomatis tersimpan di akunmu.' : 'Tidak perlu daftar akun.' }}</p>
                        @error('phone') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mt-3.5">
                    @if ($promoCode)
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-promo-line bg-promo-bg px-3.5 py-2.5 text-sm text-promo-text">
                            <span>Kode <b class="font-mono">{{ $promoCode }}</b> dipakai</span>
                            <button type="button" wire:click="removePromo" class="text-xs underline">Hapus</button>
                        </div>
                    @else
                        <label for="promo" class="text-sm font-semibold">Kode promo komunitas <span class="font-normal text-muted">(opsional)</span></label>
                        <div class="mt-1.5 flex gap-2">
                            <input id="promo" type="text" wire:model="promoInput" wire:keydown.enter.prevent="applyPromo" autocomplete="off" placeholder="Contoh: FUTSALITS"
                                class="h-12 min-w-0 flex-1 rounded-xl border border-line2 bg-surface px-3.5 font-mono text-[15px] uppercase outline-none focus:border-brand">
                            <button type="button" wire:click="applyPromo" class="btn-secondary h-12 shrink-0 px-4 text-sm" wire:loading.attr="disabled" wire:target="applyPromo">Pakai</button>
                        </div>
                        @if ($promoError) <p class="mt-1 text-xs text-danger">{{ $promoError }}</p> @endif
                    @endif
                </div>

                @if (\App\Support\PaymentMethods::both())
                    <fieldset class="mt-5">
                        <legend class="text-sm font-semibold">Metode bayar</legend>
                        <div class="mt-1.5 grid grid-cols-2 gap-2">
                            @foreach (['gateway' => ['QRIS otomatis', 'Lunas otomatis dalam hitungan detik'], 'manual' => ['Transfer manual', 'Upload bukti, dicek admin']] as $value => [$title, $hint])
                                <label @class([
                                    'relative flex cursor-pointer flex-col gap-0.5 rounded-xl border p-3 text-left',
                                    'border-brand bg-surface2 ring-1 ring-brand' => $method === $value,
                                    'border-line2 bg-surface' => $method !== $value,
                                ])>
                                    <input type="radio" wire:model.live="method" value="{{ $value }}" class="sr-only">
                                    @if ($value === 'gateway')
                                        <span class="absolute -top-2 right-2 rounded-full bg-brand px-1.5 py-px font-mono text-[10px] uppercase tracking-[0.06em] text-on-brand">Disarankan</span>
                                    @endif
                                    <span class="text-sm font-semibold">{{ $title }}</span>
                                    <span class="text-xs text-muted">{{ $hint }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endif

                <dl class="mt-5 flex flex-col gap-2 rounded-xl border border-line bg-surface p-4 text-sm">
                    <div class="flex justify-between"><dt class="text-muted">Sewa lapangan {{ count($picked) }} jam</dt><dd>{{ Money::rupiah($quote['court_price']) }}</dd></div>
                    @if ($quote['discount'])
                        <div class="flex justify-between text-promo"><dt>Promo jam sepi</dt><dd>-{{ Money::rupiah($quote['discount']) }}</dd></div>
                    @endif
                    @if ($quote['code_discount'])
                        <div class="flex justify-between text-promo"><dt>Kode {{ $promoCode }}</dt><dd>-{{ Money::rupiah($quote['code_discount']) }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-muted">Biaya layanan</dt><dd>{{ Money::rupiah($quote['service_fee']) }}</dd></div>
                    <div class="mt-1 flex items-baseline justify-between border-t border-line pt-3">
                        <dt class="font-semibold">Total bayar</dt>
                        <dd class="font-display text-xl font-semibold">{{ Money::rupiah($quote['total']) }}</dd>
                    </div>
                </dl>

                <button type="submit" class="btn-primary mt-5 h-[52px] w-full font-display text-base" wire:loading.attr="disabled" wire:target="book">
                    <span wire:loading.remove wire:target="book">Kunci slot & lanjut bayar</span>
                    <span wire:loading wire:target="book">Mengunci slot…</span>
                </button>
                <p class="mt-2.5 text-center text-xs text-muted">Kamu punya {{ config('booking.hold_minutes') }} menit untuk membayar sebelum slot dilepas.@if ($method === 'manual') Nominal transfer ditambah kode unik 3 digit.@else Scan QRIS pakai e-wallet atau m-banking apa saja.@endif</p>
            </form>
        </div>
    @endif
</section>
