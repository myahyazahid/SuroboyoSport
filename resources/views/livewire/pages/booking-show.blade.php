@php
    use App\Enums\BookingStatus;
    use App\Support\IndoDate;
    use App\Support\Money;
    use App\Support\Phone;
    use App\Support\PaymentMethods;
    use App\Support\PlatformPayment;
    $b = $booking;
    $waiting = $b->isHoldActive();
    $payment = $b->payment;
    $qrActive = $waiting && $payment?->hasActiveQr();
@endphp
<div @if ($qrActive) wire:poll.5s="refreshStatus" @else wire:poll.15s="refreshStatus" @endif>
    <header @class(['flex items-center gap-3 px-5', 'border-b border-line bg-surface py-3' => $waiting, 'pt-5' => ! $waiting])>
        <a href="{{ route('venues.show', $b->venue) }}" wire:navigate aria-label="Kembali ke venue" class="flex size-11 items-center justify-center rounded-md border border-line bg-surface text-ink">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
        </a>
        <h1 class="flex-1 font-display text-lg font-semibold">{{ $waiting ? 'Pembayaran' : 'Booking '.$b->code }}</h1>
        @if ($waiting)
            <span class="font-mono text-xs text-muted">{{ $b->code }}</span>
        @endif
    </header>

    @if ($waiting)
        {{-- Total & batas waktu di paling atas, lalu cara bayar. Detail booking menyusul di bawah. --}}
        <section class="border-b-8 border-off bg-surface px-5 py-4" wire:key="countdown-{{ $b->expires_at->timestamp }}"
            x-data="{ t: null, end: {{ $b->expires_at->getTimestampMs() }}, left: 0, tick() { this.left = Math.max(0, Math.floor((this.end - Date.now()) / 1000)); if (this.left === 0) { clearInterval(this.t); $wire.refreshStatus(); } }, destroy() { clearInterval(this.t) } }"
            x-init="t = setInterval(() => tick(), 1000); tick()">
            <x-booking-status :status="$b->status" />
            <div class="mt-3 flex items-end justify-between gap-3">
                <div>
                    <p class="text-[13px] text-muted">Total pembayaran</p>
                    <p class="font-display text-[28px] font-bold leading-tight tracking-[-0.01em] text-label">{{ Money::rupiah($payment?->amount ?? $b->total) }}</p>
                </div>
                <div class="text-right">
                    <p class="text-xs text-muted">Bayar dalam</p>
                    <p class="font-mono text-xl font-medium tabular-nums text-promo" x-text="String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0')">
                        {{ sprintf('%02d:%02d', intdiv(max(0, (int) now()->diffInSeconds($b->expires_at, false)), 60), max(0, (int) now()->diffInSeconds($b->expires_at, false)) % 60) }}
                    </p>
                </div>
            </div>
            <p class="mt-2 text-xs text-muted">Jatuh tempo {{ IndoDate::short($b->expires_at) }} · {{ $b->expires_at->format('H:i') }} WIB. Lewat dari itu, slot dilepas otomatis.</p>
        </section>

        @if ($payment)
        <section class="border-b-8 border-off bg-surface px-5 pb-5 pt-2" id="bayar" aria-label="Cara bayar">
            @if (session('payment_notice'))
                <p role="alert" class="mt-3 rounded-xl border border-promo-line bg-promo-bg p-3 text-sm text-promo-text">{{ session('payment_notice') }}</p>
            @endif

            @include('livewire.pages.partials.pay-methods', ['payment' => $payment, 'qrActive' => $qrActive, 'code' => $b->code, 'merchant' => 'Suroboyo Sport · '.$b->venue->name])
        </section>
        @endif
    @endif

    @unless ($waiting)
    <section class="px-5 pt-5">
        <x-booking-status :status="$b->status" />

        @if ($b->status === BookingStatus::AwaitingVerification)
            <div class="card mt-3 p-4">
                <p class="font-semibold">Bukti transfer sudah kami terima</p>
                <p class="mt-1 text-sm text-muted">Admin sedang mencocokkan pembayaranmu, biasanya kurang dari {{ config('booking.verification_minutes') }} menit. Slot tetap aman untukmu selama menunggu. Halaman ini berubah otomatis begitu lunas.</p>
            </div>
        @elseif ($b->status === BookingStatus::Paid)
            <div class="mt-3 rounded-xl bg-ok-bg p-4 text-ok">
                <p class="font-semibold">Pembayaran lunas. Sampai ketemu di lapangan!</p>
                <p class="mt-1 text-sm">Tunjukkan e-tiket atau kode booking <b class="font-mono">{{ $b->code }}</b> ke penjaga venue saat datang. Link e-tiket juga kami kirim ke WhatsApp-mu.</p>
            </div>
            {{-- E-tiket selalu tersedia di sini, walau WA gagal terkirim. --}}
            <a href="{{ $b->ticketUrl() }}" wire:navigate class="card mt-3 flex items-center gap-4 p-4">
                <div class="w-[88px] shrink-0 rounded-lg bg-white p-1.5 [&_svg]:block [&_svg]:h-auto [&_svg]:w-full">{!! \App\Support\QrCode::svg($b->ticketUrl()) !!}</div>
                <div class="min-w-0 flex-1">
                    <p class="font-semibold">E-tiket kamu</p>
                    <p class="mt-0.5 text-sm text-muted">Buka untuk ditunjukkan ke penjaga venue.</p>
                    <span class="mt-2 inline-flex items-center gap-1 text-sm font-semibold text-brand">Buka e-tiket
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                    </span>
                </div>
            </a>
        @elseif ($b->status === BookingStatus::Rejected)
            <div class="mt-3 rounded-xl bg-danger-bg p-4 text-danger">
                <p class="font-semibold">Pembayaran ditolak</p>
                @if ($payment?->reject_reason)
                    <p class="mt-1 text-sm">Alasan: {{ $payment->reject_reason }}</p>
                @endif
                <p class="mt-1 text-sm">Slot sudah dilepas. Kalau kamu yakin sudah transfer, hubungi admin dengan menyebut kode {{ $b->code }}.</p>
            </div>
        @elseif ($b->status === BookingStatus::NeedsRefund)
            <div class="mt-3 rounded-xl bg-promo-bg p-4 text-promo-text">
                <p class="font-semibold">Pembayaran diterima, tapi slot sudah tidak tersedia</p>
                <p class="mt-1 text-sm">Pembayaran QRIS masuk setelah batas waktu dan jam ini sudah dibooking orang lain. Uangmu dikembalikan <b>penuh</b>; admin akan menghubungimu lewat WhatsApp untuk tujuan refund.</p>
            </div>
        @elseif ($b->status === BookingStatus::Refunded)
            <p class="mt-3 rounded-xl border border-line bg-surface p-4 text-sm text-muted">Booking ini sudah direfund{{ $b->refund_amount ? ' sebesar '.Money::rupiah($b->refund_amount) : '' }}.</p>
        @elseif ($b->status === BookingStatus::Expired)
            <p class="mt-3 rounded-xl border border-line bg-surface p-4 text-sm text-muted">Waktu pembayaran habis dan slot sudah dilepas. Kamu bisa booking ulang kalau jamnya masih kosong.</p>
        @elseif ($b->status === BookingStatus::Cancelled)
            <p class="mt-3 rounded-xl border border-line bg-surface p-4 text-sm text-muted">Booking ini sudah kamu batalkan.</p>
        @endif
    </section>
    @endunless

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
                <div class="flex justify-between text-promo"><dt>Promo jam sepi</dt><dd>-{{ Money::rupiah($b->discount) }}</dd></div>
            @endif
            @if ($b->code_discount)
                <div class="flex justify-between text-promo"><dt>Kode promo</dt><dd>-{{ Money::rupiah($b->code_discount) }}</dd></div>
            @endif
            <div class="flex justify-between"><dt class="text-muted">Biaya layanan</dt><dd>{{ Money::rupiah($b->service_fee) }}</dd></div>
            @if ($payment?->unique_code && ! $payment->isGateway())
                <div class="flex justify-between"><dt class="text-muted">Kode unik</dt><dd>{{ Money::rupiah($payment->unique_code) }}</dd></div>
            @endif
            <div class="mt-1 flex items-baseline justify-between border-t border-line pt-3">
                <dt class="font-semibold">Total bayar</dt>
                <dd class="font-display text-xl font-semibold">{{ Money::rupiah($payment?->amount ?? $b->total) }}</dd>
            </div>
        </dl>
    </section>

    @if ($waiting)
        <div class="px-5 pt-3">
            <button type="button" wire:click="cancel" wire:confirm="Batalkan booking ini? Slot akan dilepas."
                class="h-11 w-full text-sm text-muted underline">Batalkan booking</button>
        </div>
    @endif

    @if ($qrActive)
        {{-- Tombol tetap di atas menu bawah --}}
        <div class="fixed inset-x-0 bottom-[68px] z-30 mx-auto w-full max-w-[480px] border-t border-line bg-bar px-5 py-3">
            @if ($statusNotice)
                <p role="status" class="mb-2 text-center text-xs text-promo-text">{{ $statusNotice }}</p>
            @endif
            <button type="button" wire:click="checkStatus" wire:loading.attr="disabled" wire:target="checkStatus"
                class="flex h-[50px] w-full items-center justify-center rounded-[14px] bg-brand-hover font-display text-base font-semibold text-white transition-colors hover:bg-soft disabled:opacity-60">
                <span wire:loading.remove wire:target="checkStatus">Cek status pembayaran</span>
                <span wire:loading wire:target="checkStatus">Mengecek…</span>
            </button>
        </div>
    @endif

    <p class="px-5 pb-6 pt-5 text-center text-xs text-muted">
        <a href="{{ route('bookings.index') }}" wire:navigate class="underline">Lihat semua booking saya</a>
    </p>
    @if ($qrActive)
        <div class="h-[76px]" aria-hidden="true"></div>
    @endif
</div>
