@php
    use App\Support\IndoDate;
    use App\Support\Phone;
    $b = $booking;
@endphp
<div>
    <header class="flex items-center gap-3 px-5 pt-5">
        <a href="{{ route('bookings.show', $b) }}" wire:navigate aria-label="Lihat detail booking" class="flex size-11 items-center justify-center rounded-md border border-line bg-surface text-ink">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
        </a>
        <h1 class="flex-1 font-display text-lg font-semibold">E-tiket</h1>
        <x-theme-toggle />
    </header>

    <section class="px-5 pt-5">
        @if ($valid)
            <article class="card overflow-hidden p-0">
                <div class="flex items-center justify-between gap-3 px-5 pt-5">
                    <div class="flex items-center gap-2">
                        <x-logo-mark class="size-6" />
                        <span class="font-display text-sm font-semibold">Suroboyo Sport</span>
                    </div>
                    @if ($finished)
                        <span class="inline-flex items-center rounded-full border border-line2 bg-off px-2.5 py-1 font-mono text-[11px] uppercase tracking-[0.06em] text-muted">Sudah dipakai</span>
                    @else
                        <span class="inline-flex items-center rounded-full bg-ok-bg px-2.5 py-1 font-mono text-[11px] uppercase tracking-[0.06em] text-ok">Lunas · berlaku</span>
                    @endif
                </div>

                <div class="px-5 pt-5 text-center">
                    <div @class(['mx-auto w-full max-w-[240px] rounded-xl bg-white p-3 [&_svg]:block [&_svg]:h-auto [&_svg]:w-full', 'opacity-40' => $finished])>
                        {!! $qr !!}
                    </div>
                    <p class="mt-4 text-xs text-muted">Kode booking</p>
                    <p class="font-mono text-[28px] font-medium tracking-[0.12em]">{{ $b->code }}</p>
                </div>

                <div class="relative my-5 border-t border-dashed border-line2" aria-hidden="true">
                    <span class="absolute -left-3 -top-3 size-6 rounded-full border border-line bg-bg"></span>
                    <span class="absolute -right-3 -top-3 size-6 rounded-full border border-line bg-bg"></span>
                </div>

                <div class="px-5 pb-5">
                    <p class="eyebrow">{{ $b->court->sport->label() }} · {{ $b->venue->district ?: 'Surabaya' }}</p>
                    <p class="mt-1.5 font-display text-lg font-semibold">{{ $b->venue->name }}</p>
                    <p class="text-sm text-muted">{{ $b->court->name }}</p>
                    <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                        <div><dt class="text-xs text-muted">Tanggal</dt><dd class="mt-0.5 font-semibold">{{ IndoDate::long($b->day()) }}</dd></div>
                        <div><dt class="text-xs text-muted">Jam</dt><dd class="mt-0.5 font-semibold">{{ $b->timeLabel() }}</dd></div>
                        <div><dt class="text-xs text-muted">Pemesan</dt><dd class="mt-0.5 font-semibold">{{ $b->customer_name }}</dd></div>
                        <div><dt class="text-xs text-muted">WhatsApp</dt><dd class="mt-0.5 font-semibold">{{ Phone::display($b->customer_phone) }}</dd></div>
                    </dl>
                    @if ($b->venue->address)
                        <p class="mt-4 text-xs text-muted">{{ $b->venue->address }}</p>
                    @endif
                </div>
            </article>

            @if ($this->isVenueStaff())
                <div class="card mt-4 border-brand p-4">
                    <p class="eyebrow">Mode penjaga venue</p>
                    @if ($b->checked_in_at)
                        <p class="mt-1.5 font-semibold text-ok">Sudah datang jam {{ $b->checked_in_at->format('H:i') }}</p>
                    @else
                        <p class="mt-1.5 text-sm text-muted">Cocokkan nama & jadwal, lalu tandai pemain sudah datang.</p>
                        <button type="button" wire:click="checkIn" class="btn-primary mt-3 h-12 w-full" wire:loading.attr="disabled">Tandai sudah datang</button>
                    @endif
                    @if ($staffMessage)
                        <p class="mt-2 text-sm text-danger">{{ $staffMessage }}</p>
                    @endif
                </div>
            @elseif ($b->checked_in_at)
                <p class="mt-4 text-center text-sm font-semibold text-ok">Sudah check-in jam {{ $b->checked_in_at->format('H:i') }}</p>
            @endif

            <p class="mt-4 text-center text-sm text-muted">
                @if ($finished)
                    Jadwal main untuk tiket ini sudah lewat.
                @else
                    Tunjukkan halaman ini ke penjaga venue saat datang. Simpan atau screenshot supaya mudah dibuka tanpa sinyal.
                @endif
            </p>
        @else
            <div class="card p-5 text-center">
                <x-booking-status :status="$b->status" />
                <p class="mt-3 font-display text-lg font-semibold">E-tiket belum aktif</p>
                <p class="mt-1 text-sm text-muted">E-tiket hanya berlaku untuk booking yang sudah lunas. Cek status booking {{ $b->code }} untuk detailnya.</p>
                <a href="{{ route('bookings.show', $b) }}" wire:navigate class="btn-primary mt-4 inline-flex h-11 items-center justify-center px-5">Lihat booking</a>
            </div>
        @endif
    </section>
</div>
