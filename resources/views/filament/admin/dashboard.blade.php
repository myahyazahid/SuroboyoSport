@php
    use App\Enums\BookingStatus;
    use App\Models\Booking;
    use App\Models\Venue;
    $activeVenues = Venue::where('is_active', true)->count();
    $paidThisMonth = Booking::where('status', BookingStatus::Paid)->where('paid_at', '>=', now()->startOfMonth())->count();
    $waiting = Booking::where('status', BookingStatus::AwaitingVerification)->count();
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
        <div class="ss-kpi">
            <p class="ss-kpi-label">Settlement minggu ini</p>
            <p class="ss-kpi-value">Rp0</p>
            <p class="ss-kpi-note">Dibuat otomatis tiap Senin</p>
        </div>
    </section>
</div>
