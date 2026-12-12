@php
    use App\Enums\BookingStatus;
    use App\Support\IndoDate;
    use App\Support\Money;

    $tabs = ['aktif' => 'Aktif', 'selesai' => 'Selesai', 'batal' => 'Batal'];
    $time = fn ($b) => sprintf('%02d.00–%02d.00', $b->start_hour, $b->end_hour);
    $dayLabel = fn ($b) => $b->day()->isToday() ? 'Hari ini' : ($b->day()->isTomorrow() ? 'Besok' : IndoDate::short($b->day()));
    $chip = 'shrink-0 rounded-xs px-[7px] py-[5px] font-mono text-[10.5px] font-bold uppercase leading-none';
    $badge = function ($b) use ($tab) {
        if ($tab === 'selesai') {
            return ['Selesai', 'bg-off text-muted'];
        }

        return match ($b->status) {
            BookingStatus::AwaitingPayment => ['Bayar', 'bg-badge-promo text-[#1A1206]'],
            BookingStatus::AwaitingVerification => ['Dicek', 'bg-surface2 text-label'],
            BookingStatus::Paid => ['Lunas', 'bg-ok-bg text-ok'],
            BookingStatus::Rejected => ['Ditolak', 'bg-danger-bg text-danger'],
            BookingStatus::NeedsRefund => ['Refund', 'bg-promo-bg text-promo-text'],
            BookingStatus::Refunded => ['Refund', 'bg-off text-muted'],
            BookingStatus::Expired => ['Lewat', 'bg-off text-muted'],
            BookingStatus::Cancelled => ['Batal', 'bg-off text-muted'],
            default => [$b->status->label(), 'bg-off text-muted'],
        };
    };
@endphp
<div>
    <x-page-header eyebrow="Booking" title="Booking saya">
        <div class="mt-3.5 flex gap-2">
            @foreach ($tabs as $key => $label)
                <x-header-tab wire:click="setTab('{{ $key }}')" :active="$tab === $key" :count="$key === 'aktif' ? $counts['aktif'] : null">{{ $label }}</x-header-tab>
            @endforeach
            @if ($registrations->isNotEmpty())
                <x-header-tab wire:click="setTab('turnamen')" :active="$tab === 'turnamen'">Turnamen</x-header-tab>
            @endif
        </div>
    </x-page-header>

    @if ($tab === 'turnamen')
        @include('livewire.pages.partials.my-registrations')
    @else
    @if ($next)
        @php $mapsQuery = $next->venue->latitude && $next->venue->longitude ? $next->venue->latitude.','.$next->venue->longitude : $next->venue->name.' '.$next->venue->address; @endphp
        <section class="relative mx-3.5 mt-3.5 overflow-hidden rounded-xl border border-line bg-surface" wire:key="next-{{ $next->id }}">
            <div class="flex items-center gap-3 bg-surface2 px-4 py-3.5">
                <div class="min-w-0 flex-1">
                    <p class="font-mono text-[10.5px] font-semibold uppercase leading-none tracking-[0.08em] text-label">Main berikutnya</p>
                    <p class="mt-1.5 font-display text-xl font-bold leading-[1.15]">{{ $dayLabel($next) }}, {{ $time($next) }}</p>
                    <p class="mt-1 truncate text-[13px] text-muted">{{ $next->venue->name }} · {{ $next->court->name }}</p>
                </div>
                <x-sport-icon :sport="$next->court->sport" :size="52" class="shrink-0" />
            </div>
            <div aria-hidden="true" class="relative h-0 border-t-2 border-dashed border-line">
                <span class="absolute -left-2.5 -top-2.5 size-[18px] rounded-full border border-line bg-bg"></span>
                <span class="absolute -right-2.5 -top-2.5 size-[18px] rounded-full border border-line bg-bg"></span>
            </div>
            <div class="flex items-center gap-3.5 px-4 py-3.5">
                <div class="size-16 shrink-0 [&_svg]:block [&_svg]:size-full">{!! $qr !!}</div>
                <div class="min-w-0 flex-1">
                    <p class="text-[11.5px] text-muted">Kode booking</p>
                    <p class="mt-0.5 font-mono text-base font-bold tracking-[0.04em]">{{ $next->code }}</p>
                    <div class="mt-2 flex gap-1.5">
                        <span class="{{ $chip }} bg-ok-bg text-ok">Lunas</span>
                        <span class="{{ $chip }} bg-free-bg text-free">{{ $next->hours() }} jam</span>
                    </div>
                </div>
            </div>
            <div class="flex gap-2 px-4 pb-4">
                <a href="{{ $next->ticketUrl() }}" wire:navigate class="flex h-[42px] flex-1 items-center justify-center rounded-md bg-brand text-[13.5px] font-bold text-white transition hover:bg-brand-hover">Buka e-tiket</a>
                <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($mapsQuery) }}" target="_blank" rel="noopener"
                   class="flex h-[42px] flex-1 items-center justify-center gap-1.5 rounded-md border border-line text-[13.5px] font-semibold text-ink transition hover:border-brand-border">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s7-6 7-11a7 7 0 1 0-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
                    Rute ke venue
                </a>
            </div>
        </section>
    @endif

    @if ($list->isNotEmpty())
        @if ($next)
            <p class="mx-4 mt-[18px] text-[13px] font-bold text-muted">Lainnya</p>
        @endif
        <section @class(['flex flex-col gap-2 px-3.5', 'pt-2' => $next, 'pt-3.5' => ! $next])>
            @foreach ($list as $b)
                @php [$badgeLabel, $badgeClass] = $badge($b); @endphp
                <a href="{{ route('bookings.show', $b) }}" wire:navigate wire:key="b-{{ $b->id }}" @class(['block rounded-lg border border-line bg-surface p-3 transition hover:border-brand-border', 'opacity-80' => $tab === 'batal'])>
                    <div class="flex items-center gap-3">
                        <span class="flex size-[46px] shrink-0 items-center justify-center rounded-[14px] bg-surface2"><x-sport-icon :sport="$b->court->sport" :size="32" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-display text-[14.5px] font-semibold leading-tight">{{ $b->venue->name }}</p>
                            <p class="mt-[3px] truncate text-xs text-muted">{{ IndoDate::short($b->day()) }} · {{ $time($b) }} · {{ Money::rupiah($b->total) }}</p>
                        </div>
                        <span class="{{ $chip }} {{ $badgeClass }}">{{ $badgeLabel }}</span>
                    </div>
                    @if ($b->isHoldActive())
                        <div class="mt-2.5 flex items-center gap-2 rounded-sm bg-promo-bg px-2.5 py-2 text-xs text-promo-text" wire:key="hold-{{ $b->id }}-{{ $b->expires_at->timestamp }}"
                             x-data="{ end: {{ $b->expires_at->getTimestampMs() }}, left: '', t: null, tick() { const s = Math.max(0, Math.floor((this.end - Date.now()) / 1000)); this.left = String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0'); if (s === 0) clearInterval(this.t); } }"
                             x-init="tick(); t = setInterval(() => tick(), 1000)">
                            <span class="min-w-0 flex-1">Bayar dalam <b class="font-mono" x-text="left">{{ now()->diff($b->expires_at)->format('%I:%S') }}</b> biar slot nggak lepas</span>
                            <b class="shrink-0">Bayar ›</b>
                        </div>
                    @elseif ($b->status === BookingStatus::AwaitingVerification)
                        <p class="mt-2.5 rounded-sm bg-surface2 px-2.5 py-2 text-xs text-soft">Admin lagi cek pembayaran <span class="font-mono font-semibold">{{ $b->code }}</span>.</p>
                    @endif
                </a>
            @endforeach
        </section>
    @elseif (! $next)
        <section class="px-[26px] pt-7 text-center">
            <div aria-hidden="true" class="relative mx-auto h-[170px] w-[200px]">
                <div class="absolute left-[30px] top-3 size-[140px] rounded-full bg-surface2"></div>
                <div class="absolute left-[52px] top-[30px] h-[100px] w-24 overflow-hidden rounded-lg border-2 border-line bg-surface">
                    <div class="h-[26px] bg-brand"></div>
                    <div class="grid grid-cols-4 gap-1.5 p-2.5">
                        @foreach (['bg-surface2', 'bg-surface2', 'bg-badge-promo', 'bg-surface2', 'bg-surface2', 'bg-[#22B8DC]', 'bg-surface2', 'bg-surface2'] as $cell)
                            <span class="h-2.5 rounded-[3px] {{ $cell }}"></span>
                        @endforeach
                    </div>
                </div>
                <div class="absolute left-[66px] top-[22px] h-4 w-1.5 rounded-[3px] bg-label"></div>
                <div class="absolute left-32 top-[22px] h-4 w-1.5 rounded-[3px] bg-label"></div>
                <div class="absolute bottom-1.5 right-[18px]"><x-sport-icon :sport="\App\Enums\Sport::Futsal" :size="62" /></div>
                <div class="absolute left-3.5 top-[50px] size-2.5 rounded-full bg-badge-promo"></div>
                <div class="absolute right-[22px] top-[26px] size-3 rotate-[25deg] rounded-[3px] bg-[#22B8DC]"></div>
            </div>
            @if ($tab === 'aktif')
                <h2 class="mt-4 font-display text-[21px] font-bold leading-tight">Belum ada jadwal main</h2>
                <p class="mx-auto mt-2 max-w-[290px] text-sm leading-normal text-muted">Pilih lapangan, ambil slot kosong, bayar QRIS. Booking kamu langsung muncul di sini.</p>
                <a href="{{ route('venues.index') }}" wire:navigate class="mt-4 inline-flex h-[46px] items-center rounded-md bg-brand px-6 text-sm font-bold text-white transition hover:bg-brand-hover">Cari lapangan</a>
            @else
                <h2 class="mt-4 font-display text-[21px] font-bold leading-tight">{{ $tab === 'selesai' ? 'Belum ada yang selesai' : 'Tidak ada booking batal' }}</h2>
                <p class="mx-auto mt-2 max-w-[290px] text-sm leading-normal text-muted">{{ $tab === 'selesai' ? 'Booking yang sudah lewat jam mainnya pindah ke sini.' : 'Booking yang kedaluwarsa, dibatalkan, atau direfund muncul di sini.' }}</p>
            @endif
        </section>
    @endif

    @if (! $player && ! auth()->check())
        <div class="mx-3.5 mb-6 mt-6 rounded-[18px] border border-line bg-surface p-4">
            <div class="flex items-center gap-3">
                <x-color-icon name="phone" :size="40" class="shrink-0" />
                <div>
                    <p class="text-sm font-bold">Biar riwayat nggak hilang</p>
                    <p class="mt-[3px] text-[12.5px] leading-[1.4] text-muted">Masuk supaya booking bisa dibuka dari HP mana pun.</p>
                </div>
            </div>
            @if ($googleEnabled)
                <x-google-button :back="route('bookings.index', absolute: false)" class="mt-3 !h-11 !rounded-md !text-sm" />
            @else
                <a href="{{ route('account') }}" wire:navigate class="mt-3 flex h-11 items-center justify-center rounded-md border border-line2 text-sm font-semibold text-ink transition hover:border-brand">Masuk</a>
            @endif
        </div>
    @else
        <div class="h-6"></div>
    @endif
    @endif
</div>
