@php
    use App\Enums\BookingStatus;
    use App\Models\Booking;
    use App\Models\Venue;
    $activeVenues = Venue::where('is_active', true)->count();
    $paidThisMonth = Booking::where('status', BookingStatus::Paid)->where('paid_at', '>=', now()->startOfMonth())->count();
    $waiting = Booking::where('status', BookingStatus::AwaitingVerification)->count();
    $pendingSettlement = \App\Models\Settlement::where('status', \App\Models\Settlement::PENDING);
    $pendingCount = (clone $pendingSettlement)->where('net', '>', 0)->count();
    $pendingTotal = (int) $pendingSettlement->sum('net');
    $overdue = Booking::where('status', BookingStatus::AwaitingVerification)->where('expires_at', '<', now())->count();
@endphp
<div class="ss-dash">
    <section class="ss-kpi-grid">
        <div class="ss-kpi">
            <p class="ss-kpi-label">Venue mitra aktif</p>
            <p class="ss-kpi-value">{{ $activeVenues }}</p>
            <p class="ss-kpi-note">Target pilot: 5 venue</p>
        </div>
        <div class="ss-kpi">
            <p class="ss-kpi-label">Booking lunas bulan ini</p>
            <p class="ss-kpi-value">{{ $paidThisMonth }}</p>
            <p class="ss-kpi-note">Titik impas: 79 booking/bulan</p>
        </div>
        <a class="ss-kpi ss-kpi-promo" href="{{ route('filament.admin.resources.bookings.index') }}">
            <p class="ss-kpi-label">Menunggu verifikasi</p>
            <p class="ss-kpi-value">{{ $waiting }}</p>
            <p class="ss-kpi-note">{{ $overdue ? $overdue.' lewat batas, cek sekarang' : 'Bukti transfer yang perlu dicek' }}</p>
        </a>
        <a class="ss-kpi" href="{{ route('filament.admin.resources.settlements.index') }}">
            <p class="ss-kpi-label">Settlement belum ditransfer</p>
            <p class="ss-kpi-value">{{ \App\Support\Money::rupiah($pendingTotal) }}</p>
            <p class="ss-kpi-note">{{ $pendingCount ? $pendingCount.' venue menunggu transfer' : 'Dibuat otomatis tiap Senin' }}</p>
        </a>
    </section>
</div>
