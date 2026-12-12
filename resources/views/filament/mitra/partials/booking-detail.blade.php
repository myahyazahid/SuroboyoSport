@php
    use App\Enums\BookingSource;
    use App\Enums\BookingStatus;
    use App\Support\IndoDate;
    use App\Support\Money;
    use App\Support\Phone;
    $b = $booking;
@endphp
@if (! $b)
    <p class="ss-muted">Booking tidak ditemukan.</p>
@elseif ($b->isBlock() && $b->tournament)
    <dl class="ss-detail">
        <div class="ss-detail-full"><dt>Turnamen</dt><dd>{{ $b->tournament->title }}</dd></div>
        <div><dt>Penyelenggara</dt><dd>{{ $b->tournament->organizerName() }}</dd></div>
        <div><dt>Status</dt><dd>{{ $b->tournament->status->label() }}</dd></div>
        <div><dt>Lapangan</dt><dd>{{ $b->court->name }}</dd></div>
        <div><dt>Jadwal</dt><dd>{{ IndoDate::long($b->day()) }}, {{ $b->timeLabel() }}</dd></div>
    </dl>
@elseif ($b->isBlock())
    <dl class="ss-detail">
        <div><dt>Lapangan</dt><dd>{{ $b->court->name }}</dd></div>
        <div><dt>Jadwal</dt><dd>{{ IndoDate::long($b->day()) }}, {{ $b->timeLabel() }}</dd></div>
        <div class="ss-detail-full"><dt>Alasan</dt><dd>{{ $b->note ?: '–' }}</dd></div>
    </dl>
@else
    <div class="ss-detail-badges">
        <span @class(['ss-chip', 'ss-chip-ok' => $b->status === BookingStatus::Paid, 'ss-chip-promo' => $b->status !== BookingStatus::Paid])>{{ $b->status->label() }}</span>
        <span class="ss-chip">{{ $b->source->label() }}</span>
        @if ($b->checked_in_at)
            <span class="ss-chip ss-chip-ok">Datang {{ $b->checked_in_at->format('H:i') }}</span>
        @endif
    </div>
    <dl class="ss-detail">
        <div><dt>Pemesan</dt><dd>{{ $b->customer_name }}</dd></div>
        <div><dt>WhatsApp</dt><dd>
            @if ($b->customer_phone)
                <a href="https://wa.me/{{ $b->customer_phone }}" target="_blank" rel="noopener" class="ss-link">{{ Phone::display($b->customer_phone) }}</a>
            @else
                –
            @endif
        </dd></div>
        <div><dt>Lapangan</dt><dd>{{ $b->court->name }}</dd></div>
        <div><dt>Jadwal</dt><dd>{{ IndoDate::short($b->day()) }}, {{ $b->timeLabel() }}</dd></div>
        <div><dt>Harga sewa</dt><dd>{{ Money::rupiah($b->court_price - $b->discount) }}</dd></div>
        <div><dt>Diterima venue</dt><dd>
            @if ($b->source === BookingSource::Offline)
                Dibayar di tempat
            @else
                {{ Money::rupiah($b->court_price - $b->discount - $b->commission) }}
            @endif
        </dd></div>
        @if ($b->discount)
            <div class="ss-detail-full"><dt>Promo jam sepi</dt><dd>-{{ Money::rupiah($b->discount) }}</dd></div>
        @endif
        @if ($b->note)
            <div class="ss-detail-full"><dt>Catatan</dt><dd>{{ $b->note }}</dd></div>
        @endif
    </dl>
    @if ($b->status === BookingStatus::AwaitingPayment || $b->status === BookingStatus::AwaitingVerification)
        <p class="ss-muted" style="margin-top: 12px">Slot dipegang sementara sambil menunggu pembayaran pemain. Kalau tidak dibayar, slot lepas otomatis.</p>
    @endif
@endif
