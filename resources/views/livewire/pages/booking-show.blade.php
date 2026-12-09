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
        @elseif ($b->status === BookingStatus::AwaitingVerification)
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

    @if ($waiting && $payment)
        <section class="px-5 pt-4" id="bayar">
            <h2 class="font-display text-lg font-semibold">Cara bayar</h2>

            @if (session('payment_notice'))
                <p role="alert" class="mt-3 rounded-xl border border-promo-line bg-promo-bg p-3 text-sm text-promo-text">{{ session('payment_notice') }}</p>
            @endif

            @if ($qrActive)
                <div class="card mt-3 p-4 text-center" wire:key="qr-{{ $payment->id }}">
                    <p class="eyebrow text-left">QRIS otomatis · semua e-wallet & m-banking</p>
                    <div class="mx-auto mt-3 w-full max-w-[260px] rounded-xl bg-white p-2 [&_svg]:block [&_svg]:h-auto [&_svg]:w-full">
                        @if ($payment->qr_string)
                            {!! \App\Support\QrCode::svg($payment->qr_string) !!}
                        @else
                            <img src="{{ $payment->qr_url }}" alt="Kode QRIS pembayaran booking {{ $b->code }}" class="w-full">
                        @endif
                    </div>
                    <p class="mt-3 text-sm text-muted">Total bayar</p>
                    <p class="font-display text-[28px] font-semibold tracking-[-0.01em]">{{ Money::rupiah($payment->amount) }}</p>
                    <ol class="mt-3 space-y-1 text-left text-sm text-muted">
                        <li>1. Buka GoPay, OVO, DANA, ShopeePay, atau m-banking.</li>
                        <li>2. Pilih bayar / scan QRIS, arahkan ke kode di atas. Bisa juga screenshot lalu unggah dari galeri.</li>
                        <li>3. Bayar. Nominal sudah terisi otomatis.</li>
                    </ol>
                    <p class="mt-3 flex items-center justify-center gap-2 rounded-lg bg-surface2 px-3 py-2 text-sm">
                        <span class="relative flex size-2.5" aria-hidden="true"><span class="absolute inline-flex size-full animate-ping rounded-full bg-brand opacity-60"></span><span class="relative inline-flex size-2.5 rounded-full bg-brand"></span></span>
                        Menunggu pembayaran. Halaman ini berubah sendiri begitu lunas.
                    </p>
                    @if (PaymentMethods::canSimulate())
                        <button type="button" wire:click="simulatePaid" class="btn-secondary mt-3 h-11 w-full text-sm">Simulasikan bayar (mode uji)</button>
                    @endif
                </div>
                @if ($error) <p class="mt-2 text-xs text-danger">{{ $error }}</p> @endif
                @if (PaymentMethods::manualEnabled())
                    <button type="button" wire:click="payManually" class="mt-3 h-11 w-full text-sm font-semibold text-brand underline">Bayar dengan transfer manual saja</button>
                @endif
            @else
            @if (PaymentMethods::qrisEnabled())
                <div class="card mt-3 flex items-center gap-3 p-4">
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold">Bayar pakai QRIS otomatis</p>
                        <p class="mt-0.5 text-xs text-muted">Lunas dalam hitungan detik, tanpa upload bukti.</p>
                    </div>
                    <button type="button" wire:click="payWithQris" class="btn-primary h-11 shrink-0 px-4 text-sm" wire:loading.attr="disabled" wire:target="payWithQris">
                        <span wire:loading.remove wire:target="payWithQris">Tampilkan QRIS</span>
                        <span wire:loading wire:target="payWithQris">Membuat…</span>
                    </button>
                </div>
                @if ($error && ! PaymentMethods::manualEnabled()) <p class="mt-2 text-xs text-danger">{{ $error }}</p> @endif
            @endif

            @if (PaymentMethods::manualEnabled() && ! $payment->isGateway())
            <div class="card mt-3 p-4" x-data="{ copied: null, copy(v, k) { navigator.clipboard?.writeText(v); this.copied = k; setTimeout(() => this.copied = null, 1500) } }">
                <p class="text-sm text-muted">Transfer <b class="text-ink">tepat</b> sebesar</p>
                <div class="mt-1 flex items-center justify-between gap-3">
                    <p class="font-display text-[28px] font-semibold tracking-[-0.01em]">
                        @php $fmt = Money::rupiah($payment->amount); @endphp
                        {{ substr($fmt, 0, -3) }}<span class="rounded bg-promo-bg px-0.5 text-promo">{{ substr($fmt, -3) }}</span>
                    </p>
                    <button type="button" class="btn-secondary h-10 shrink-0 px-3 text-sm" x-on:click="copy('{{ $payment->amount }}', 'amount')">
                        <span x-text="copied === 'amount' ? 'Tersalin' : 'Salin'">Salin</span>
                    </button>
                </div>
                <p class="mt-1 text-xs text-muted">3 digit terakhir adalah kode unik supaya pembayaranmu cepat dikenali. Nominal berbeda bisa membuat verifikasi lebih lama.</p>

                @if (PlatformPayment::hasBank())
                    <div class="mt-4 flex items-center justify-between gap-3 border-t border-line pt-4">
                        <div class="min-w-0">
                            <p class="eyebrow">Transfer bank · {{ PlatformPayment::bankName() }}</p>
                            <p class="mt-1 font-mono text-lg">{{ PlatformPayment::accountNumber() }}</p>
                            <p class="text-xs text-muted">a.n. {{ PlatformPayment::accountName() }}</p>
                        </div>
                        <button type="button" class="btn-secondary h-10 shrink-0 px-3 text-sm" x-on:click="copy('{{ preg_replace('/\D/', '', PlatformPayment::accountNumber()) }}', 'rek')">
                            <span x-text="copied === 'rek' ? 'Tersalin' : 'Salin'">Salin</span>
                        </button>
                    </div>
                @endif

                @if (PlatformPayment::qrisUrl())
                    <div class="mt-4 border-t border-line pt-4 text-center">
                        <p class="eyebrow text-left">QRIS · semua e-wallet & m-banking</p>
                        <img src="{{ PlatformPayment::qrisUrl() }}" alt="Kode QRIS pembayaran Suroboyo Sport" class="mx-auto mt-3 w-full max-w-[260px] rounded-lg bg-white p-2">
                        <p class="mt-2 text-xs text-muted">Scan, lalu ketik nominal persis {{ Money::rupiah($payment->amount) }}.</p>
                    </div>
                @endif

                @unless (PlatformPayment::isConfigured())
                    <p class="mt-4 rounded-lg bg-promo-bg p-3 text-sm text-promo-text">Info rekening sedang disiapkan admin. Hubungi admin dengan kode booking {{ $b->code }}.</p>
                @endunless

                @if (PlatformPayment::note())
                    <p class="mt-3 text-xs text-muted">{{ PlatformPayment::note() }}</p>
                @endif
            </div>

            <form wire:submit="submitProof" class="card mt-3 p-4">
                <label for="proof" class="font-semibold">Unggah bukti transfer</label>
                <p class="mt-0.5 text-xs text-muted">Screenshot dari m-banking atau e-wallet. JPG/PNG, maks 5 MB.</p>

                <label for="proof" class="mt-3 flex min-h-[120px] cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border border-dashed border-line2 bg-bg p-3 text-center text-sm text-muted">
                    @if ($proof && $proof->isPreviewable() && ! $errors->has('proof'))
                        <img src="{{ $proof->temporaryUrl() }}" alt="Pratinjau bukti transfer" class="max-h-[220px] rounded-lg">
                        <span class="text-xs">Ketuk untuk ganti gambar</span>
                    @else
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5M4 20h16"/></svg>
                        <span wire:loading.remove wire:target="proof">Pilih gambar bukti transfer</span>
                        <span wire:loading wire:target="proof">Mengunggah…</span>
                    @endif
                </label>
                <input id="proof" type="file" accept="image/png,image/jpeg,image/webp" wire:model="proof" class="sr-only">
                @error('proof') <p class="mt-1.5 text-xs text-danger">{{ $message }}</p> @enderror
                @if ($error) <p class="mt-1.5 text-xs text-danger">{{ $error }}</p> @endif

                <button type="submit" class="btn-primary mt-3 h-12 w-full" @disabled(! $proof) wire:loading.attr="disabled" wire:target="proof,submitProof">
                    <span wire:loading.remove wire:target="submitProof">Kirim bukti transfer</span>
                    <span wire:loading wire:target="submitProof">Mengirim…</span>
                </button>
            </form>
            @elseif (PaymentMethods::manualEnabled())
                <button type="button" wire:click="payManually" class="mt-3 h-11 w-full text-sm font-semibold text-brand underline">Bayar dengan transfer manual</button>
            @endif
            @endif

            <button type="button" wire:click="cancel" wire:confirm="Batalkan booking ini? Slot akan dilepas."
                class="mt-4 h-11 w-full text-sm text-muted underline">Batalkan booking</button>
        </section>
    @endif

    <p class="px-5 pb-6 pt-5 text-center text-xs text-muted">
        <a href="{{ route('bookings.index') }}" wire:navigate class="underline">Lihat semua booking saya</a>
    </p>
</div>
