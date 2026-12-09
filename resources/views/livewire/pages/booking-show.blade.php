@php
    use App\Enums\BookingStatus;
    use App\Support\IndoDate;
    use App\Support\Money;
    use App\Support\Phone;
    $b = $booking;
    $waiting = $b->isHoldActive();
@endphp
<div wire:poll.15s="refreshStatus">
    <header class="flex items-center gap-3 px-5 pt-5">
        <a href="{{ route('venues.show', $b->venue) }}" wire:navigate aria-label="Kembali ke venue" class="flex size-11 items-center justify-center rounded-md border border-line bg-surface text-ink">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
        </a>
        <h1 class="flex-1 font-display text-lg font-semibold">Booking {{ $b->code }}</h1>
        <x-theme-toggle />
    </header>

    <section class="px-5 pt-5">
        <x-booking-status :status="$b->status" />

        @if ($waiting)
            <div class="card mt-3 p-4" wire:key="countdown-{{ $b->expires_at->timestamp }}"
                x-data="{ t: null, end: {{ $b->expires_at->getTimestampMs() }}, left: 0, tick() { this.left = Math.max(0, Math.floor((this.end - Date.now()) / 1000)); if (this.left === 0) { clearInterval(this.t); $wire.refreshStatus(); } } }"
                x-init="tick(); t = setInterval(() => tick(), 1000)">
                <p class="text-sm text-muted">Selesaikan pembayaran dalam</p>
                <p class="mt-1 font-mono text-[32px] font-medium tabular-nums text-brand" x-text="String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0')">
                    {{ sprintf('%02d:%02d', intdiv(max(0, now()->diffInSeconds($b->expires_at, false)), 60), max(0, (int) now()->diffInSeconds($b->expires_at, false)) % 60) }}
                </p>
                <p class="mt-1 text-xs text-muted">Slot dikunci untukmu sampai {{ $b->expires_at->format('H:i') }} WIB. Lewat dari itu, slot dilepas otomatis.</p>
            </div>
        @elseif ($b->status === BookingStatus::Expired)
            <p class="mt-3 rounded-xl border border-line bg-surface p-4 text-sm text-muted">Waktu pembayaran habis dan slot sudah dilepas. Kamu bisa booking ulang kalau jamnya masih kosong.</p>
        @elseif ($b->status === BookingStatus::Cancelled)
            <p class="mt-3 rounded-xl border border-line bg-surface p-4 text-sm text-muted">Booking ini sudah kamu batalkan.</p>
        @endif
    </section>

    <section class="px-5 pt-5">
        <div class="card p-4">
            <p class="eyebrow">{{ $b->court->sport->label() }} · {{ $b->venue->district ?: 'Surabaya' }}</p>
            <p class="mt-1.5 font-display text-lg font-semibold">{{ $b->venue->name }}</p>
            <p class="text-sm text-muted">{{ $b->court->name }}</p>
            <dl class="mt-3 grid grid-cols-2 gap-3 text-sm">
                <div><dt class="text-xs text-muted">Tanggal</dt><dd class="mt-0.5 font-semibold">{{ IndoDate::long($b->day()) }}</dd></div>
                <div><dt class="text-xs text-muted">Jam</dt><dd class="mt-0.5 font-semibold">{{ $b->timeLabel() }} ({{ $b->hours() }} jam)</dd></div>
                <div><dt class="text-xs text-muted">Pemesan</dt><dd class="mt-0.5 font-semibold">{{ $b->customer_name }}</dd></div>
                <div><dt class="text-xs text-muted">WhatsApp</dt><dd class="mt-0.5 font-semibold">{{ Phone::display($b->customer_phone) }}</dd></div>
            </dl>
        </div>
    </section>

    <section class="px-5 pt-4">
        <dl class="card flex flex-col gap-2 p-4 text-sm">
            <div class="flex justify-between"><dt class="text-muted">Sewa lapangan {{ $b->hours() }} jam</dt><dd>{{ Money::rupiah($b->court_price) }}</dd></div>
            @if ($b->discount)
                <div class="flex justify-between text-promo"><dt>Diskon</dt><dd>-{{ Money::rupiah($b->discount) }}</dd></div>
            @endif
            <div class="flex justify-between"><dt class="text-muted">Biaya layanan</dt><dd>{{ Money::rupiah($b->service_fee) }}</dd></div>
            <div class="mt-1 flex items-baseline justify-between border-t border-line pt-3">
                <dt class="font-semibold">Total bayar</dt>
                <dd class="font-display text-xl font-semibold">{{ Money::rupiah($b->total) }}</dd>
            </div>
        </dl>
    </section>

    @if ($waiting)
        <section class="px-5 pt-4">
            <div class="rounded-xl border border-dashed border-line2 p-4 text-sm text-muted">
                <p class="font-semibold text-ink">Cara bayar</p>
                <p class="mt-1">Instruksi pembayaran (QRIS / transfer) tampil di sini. Simpan kode booking <b class="font-mono text-ink">{{ $b->code }}</b> untuk cek status.</p>
            </div>
            <button type="button" wire:click="cancel" wire:confirm="Batalkan booking ini? Slot akan dilepas."
                class="btn-secondary mt-4 h-12 w-full">Batalkan booking</button>
        </section>
    @endif

    <p class="px-5 pb-6 pt-5 text-center text-xs text-muted">
        <a href="{{ route('bookings.index') }}" wire:navigate class="underline">Lihat semua booking saya</a>
    </p>
</div>
