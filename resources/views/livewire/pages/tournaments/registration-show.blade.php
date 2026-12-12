@php
    use App\Enums\RegistrationStatus as S;
    use App\Support\Money;
    use App\Support\Phone;
    $r = $registration;
    $t = $r->tournament;
    $waiting = $r->isHoldActive();
    $payment = $r->payment;
    $qrActive = $waiting && $payment?->hasActiveQr();
    $chip = match ($r->status->color()) { 'success' => 'bg-ok-bg text-ok', 'danger' => 'bg-danger-bg text-danger', 'warning' => 'bg-promo-bg text-promo-text', default => 'bg-surface2 text-muted' };
@endphp
<div @if ($qrActive) wire:poll.5s="refreshStatus" @elseif (in_array($r->status, [S::AwaitingPayment, S::AwaitingVerification], true)) wire:poll.15s="refreshStatus" @endif>
    <header class="flex items-center gap-3 px-5 pt-5">
        <a href="{{ route('tournaments.show', $t) }}" wire:navigate aria-label="Kembali ke turnamen" class="flex size-11 items-center justify-center rounded-md border border-line bg-surface text-ink">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
        </a>
        <h1 class="flex-1 font-display text-lg font-semibold">Pendaftaran {{ $r->code }}</h1>
    </header>

    <section class="px-5 pt-5">
        <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $chip }}">{{ $r->status->label() }}</span>

        @if ($waiting)
            <div class="card mt-3 p-4" wire:key="countdown-{{ $r->expires_at->timestamp }}"
                x-data="{ t: null, end: {{ $r->expires_at->getTimestampMs() }}, left: 0, tick() { this.left = Math.max(0, Math.floor((this.end - Date.now()) / 1000)); if (this.left === 0) { clearInterval(this.t); $wire.refreshStatus(); } } }"
                x-init="tick(); t = setInterval(() => tick(), 1000)">
                <p class="text-sm text-muted">Selesaikan pembayaran dalam</p>
                <p class="mt-1 font-mono text-[32px] font-medium tabular-nums text-brand" x-text="String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0')">--:--</p>
                <p class="mt-1 text-xs text-muted">Slot peserta dikunci untukmu sampai {{ $r->expires_at->format('H:i') }} WIB. Lewat dari itu, slot dilepas otomatis.</p>
            </div>
        @elseif ($r->status === S::AwaitingVerification)
            <div class="card mt-3 p-4">
                <p class="font-semibold">Bukti transfer sudah kami terima</p>
                <p class="mt-1 text-sm text-muted">Admin sedang mencocokkan pembayaranmu. Slot peserta tetap aman selama menunggu. Halaman ini berubah otomatis.</p>
            </div>
        @elseif ($r->status === S::Confirmed)
            <div class="mt-3 rounded-xl bg-ok-bg p-4 text-ok">
                <p class="font-semibold">{{ $r->team_name }} resmi terdaftar 🏆</p>
                <p class="mt-1 text-sm">Jadwal pertandingan dikirim ke WhatsApp kapten setelah pendaftaran ditutup dan bagan dibuat panitia.</p>
            </div>
        @elseif ($r->status === S::AwaitingApproval)
            <div class="mt-3 rounded-xl bg-promo-bg p-4 text-promo-text">
                <p class="font-semibold">Pembayaran diterima, menunggu persetujuan panitia</p>
                <p class="mt-1 text-sm">Panitia meninjau setiap pendaftar. Kalau tidak disetujui, uangmu dikembalikan penuh.</p>
            </div>
        @elseif ($r->status === S::Rejected)
            <div class="mt-3 rounded-xl bg-danger-bg p-4 text-danger">
                <p class="font-semibold">Pembayaran ditolak</p>
                @if ($payment?->reject_reason)<p class="mt-1 text-sm">Alasan: {{ $payment->reject_reason }}</p>@endif
                <p class="mt-1 text-sm">Slot dilepas. Kalau yakin sudah transfer, hubungi admin dengan menyebut kode {{ $r->code }}.</p>
            </div>
        @elseif ($r->status === S::Declined)
            <div class="mt-3 rounded-xl bg-danger-bg p-4 text-danger">
                <p class="font-semibold">Tidak disetujui panitia</p>
                <p class="mt-1 text-sm">Alasan: {{ $r->decline_reason }}</p>
                @if ($r->paid_at && $r->total)<p class="mt-1 text-sm">Uang pendaftaran dikembalikan penuh{{ $r->refunded_at ? ' (sudah ditransfer)' : '; admin akan menghubungimu' }}.</p>@endif
            </div>
        @elseif ($r->status === S::NeedsRefund)
            <div class="mt-3 rounded-xl bg-promo-bg p-4 text-promo-text">
                <p class="font-semibold">{{ $r->tournament->status === \App\Enums\TournamentStatus::Cancelled ? 'Turnamen dibatalkan' : 'Pembayaran diterima, tapi slot sudah tidak tersedia' }}</p>
                <p class="mt-1 text-sm">Uangmu dikembalikan penuh. Admin akan menghubungimu lewat WhatsApp.</p>
            </div>
        @elseif ($r->status === S::Refunded)
            <p class="mt-3 rounded-xl border border-line bg-surface p-4 text-sm text-muted">Pendaftaran ini sudah direfund{{ $r->refund_amount ? ' sebesar '.Money::rupiah($r->refund_amount) : '' }}.</p>
        @elseif ($r->status === S::Expired)
            <p class="mt-3 rounded-xl border border-line bg-surface p-4 text-sm text-muted">Waktu pembayaran habis dan slot dilepas. Kamu bisa daftar ulang selama kuota masih ada.</p>
        @elseif ($r->status === S::Cancelled)
            <p class="mt-3 rounded-xl border border-line bg-surface p-4 text-sm text-muted">Pendaftaran ini sudah kamu batalkan.</p>
        @endif
    </section>

    <section class="px-5 pt-5">
        <div class="card p-4">
            <p class="eyebrow">{{ $t->sport->label() }} · {{ $t->dateLabel() }}</p>
            <a href="{{ route('tournaments.show', $t) }}" wire:navigate class="mt-1.5 block font-display text-lg font-semibold">{{ $t->title }}</a>
            <p class="text-sm text-muted">{{ $t->venue->name }}</p>
            <dl class="mt-3 grid grid-cols-2 gap-3 text-sm">
                <div><dt class="text-xs text-muted">{{ $t->participant_type->value === 'single' ? 'Peserta' : 'Nama tim' }}</dt><dd class="mt-0.5 font-semibold">{{ $r->team_name }}</dd></div>
                <div><dt class="text-xs text-muted">Kapten</dt><dd class="mt-0.5 font-semibold">{{ $r->captain_name }}</dd></div>
                <div class="col-span-2"><dt class="text-xs text-muted">WhatsApp kapten</dt><dd class="mt-0.5 font-semibold">{{ Phone::display($r->captain_phone) }}</dd></div>
                @if (count($r->memberNames()) > 1)
                    <div class="col-span-2"><dt class="text-xs text-muted">Pemain ({{ count($r->memberNames()) }})</dt><dd class="mt-0.5">{{ implode(', ', $r->memberNames()) }}</dd></div>
                @endif
            </dl>
        </div>
    </section>

    @if ($r->total > 0)
        <section class="px-5 pt-4">
            <dl class="card flex flex-col gap-2 p-4 text-sm">
                <div class="flex justify-between"><dt class="text-muted">Biaya pendaftaran</dt><dd>{{ Money::rupiah($r->entry_fee) }}</dd></div>
                <div class="flex justify-between"><dt class="text-muted">Biaya layanan</dt><dd>{{ Money::rupiah($r->service_fee) }}</dd></div>
                @if ($payment?->unique_code && ! $payment->isGateway())
                    <div class="flex justify-between"><dt class="text-muted">Kode unik</dt><dd>{{ Money::rupiah($payment->unique_code) }}</dd></div>
                @endif
                <div class="mt-1 flex items-baseline justify-between border-t border-line pt-3">
                    <dt class="font-semibold">Total bayar</dt>
                    <dd class="font-display text-xl font-semibold">{{ Money::rupiah($payment?->amount ?? $r->total) }}</dd>
                </div>
            </dl>
        </section>
    @endif

    @if ($waiting && $payment)
        <section class="px-5 pt-4" id="bayar">
            <h2 class="font-display text-lg font-semibold">Cara bayar</h2>
            @include('livewire.pages.partials.pay-methods', ['payment' => $payment, 'qrActive' => $qrActive, 'code' => $r->code])
            <button type="button" wire:click="cancel" wire:confirm="Batalkan pendaftaran ini? Slot peserta akan dilepas."
                class="mt-4 h-11 w-full text-sm text-muted underline">Batalkan pendaftaran</button>
        </section>
    @elseif ($error)
        <p class="px-5 pt-3 text-sm text-danger">{{ $error }}</p>
    @endif

    <p class="px-5 pb-6 pt-5 text-center text-xs text-muted">
        <a href="{{ route('bookings.index', ['tab' => 'turnamen']) }}" wire:navigate class="underline">Lihat semua pendaftaran turnamen saya</a>
    </p>
</div>
