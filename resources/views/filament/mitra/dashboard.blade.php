@php
    use App\Enums\BookingSource;
    use App\Enums\BookingStatus;
    use App\Support\IndoDate;
    use App\Support\Money;
    use App\Support\VenueSettlement;
@endphp
<div class="ss-dash">
    @if (! $venue)
        <section class="ss-callout">
            <h2 class="ss-callout-title">Akun belum terhubung ke venue</h2>
            <p class="ss-callout-body">Minta admin Suroboyo Sport menghubungkan akunmu ke venue supaya jadwal dan booking muncul.</p>
        </section>
    @else
        <section class="ss-kpi-grid">
            <div class="ss-kpi">
                <p class="ss-kpi-label">Booking hari ini</p>
                <p class="ss-kpi-value">{{ $paidToday->count() }}</p>
                <p class="ss-kpi-note">{{ $checkedIn }} sudah datang · {{ $onlineToday }} dari aplikasi</p>
            </div>
            <div class="ss-kpi">
                <p class="ss-kpi-label">Okupansi hari ini</p>
                <p class="ss-kpi-value">{{ $occupancy['open'] ? round($occupancy['booked'] / $occupancy['open'] * 100) : 0 }}%</p>
                <p class="ss-kpi-note">{{ $occupancy['booked'] }} dari {{ $occupancy['open'] }} jam terisi</p>
            </div>
            <a class="ss-kpi" href="{{ \App\Filament\Mitra\Pages\Settlement::getUrl() }}">
                <p class="ss-kpi-label">Estimasi settlement</p>
                <p class="ss-kpi-value">{{ Money::rupiah($settlement['net']) }}</p>
                <p class="ss-kpi-note">{{ VenueSettlement::label($settlement['start'], $settlement['end']) }}</p>
            </a>
            <a class="ss-kpi ss-kpi-promo" href="{{ \App\Filament\Mitra\Resources\Promos\PromoResource::getUrl() }}">
                <p class="ss-kpi-label">Terisi lewat promo</p>
                <p class="ss-kpi-value">{{ $promoHours }} jam</p>
                <p class="ss-kpi-note">Slot jam sepi terjual minggu ini</p>
            </a>
        </section>

        <div class="ss-dash-cols">
            <section class="ss-panel">
                <div class="ss-panel-head">
                    <div>
                        <p class="ss-eyebrow">// Hari ini</p>
                        <h2 class="ss-panel-title">Jadwal main</h2>
                    </div>
                    <x-filament::button tag="a" color="gray" size="sm" :href="\App\Filament\Mitra\Pages\Schedule::getUrl()">Buka papan jadwal</x-filament::button>
                </div>
                @if ($bookings->isEmpty())
                    <p class="ss-muted">Belum ada booking untuk hari ini.</p>
                @else
                    <ul class="ss-list">
                        @foreach ($bookings as $b)
                            <li>
                                <button type="button" class="ss-list-row" wire:click="mountAction('bookingDetail', { booking: {{ $b->id }} })">
                                    <span class="ss-list-time">{{ $b->timeLabel() }}</span>
                                    <span class="ss-list-main">
                                        <span class="ss-list-name">{{ $b->customer_name }}</span>
                                        <span class="ss-list-meta">{{ $b->court->name }} · {{ $b->source->label() }}</span>
                                    </span>
                                    @if ($b->checked_in_at)
                                        <span class="ss-chip ss-chip-ok">Datang {{ $b->checked_in_at->format('H:i') }}</span>
                                    @elseif ($b->status === BookingStatus::Paid)
                                        <span class="ss-chip">Belum datang</span>
                                    @else
                                        <span class="ss-chip ss-chip-promo">{{ $b->status->label() }}</span>
                                    @endif
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="ss-panel">
                <div class="ss-panel-head">
                    <div>
                        <p class="ss-eyebrow">// 7 hari terakhir</p>
                        <h2 class="ss-panel-title">Okupansi</h2>
                    </div>
                </div>
                <div class="ss-bars" role="img" aria-label="Grafik okupansi 7 hari: {{ $week->map(fn ($d) => IndoDate::dayShort($d['day']).' '.$d['pct'].'%')->implode(', ') }}">
                    @foreach ($week as $d)
                        <div class="ss-bar-col" title="{{ IndoDate::long($d['day']) }}: {{ $d['booked'] }} dari {{ $d['open'] }} jam">
                            <span class="ss-bar-value">{{ $d['pct'] }}%</span>
                            <span class="ss-bar-track"><span @class(['ss-bar-fill', 'ss-bar-today' => $d['day']->isToday()]) style="height: {{ max(2, $d['pct']) }}%"></span></span>
                            <span class="ss-bar-label">{{ $d['day']->isToday() ? 'Hari ini' : IndoDate::dayShort($d['day']) }}</span>
                        </div>
                    @endforeach
                </div>
                <p class="ss-muted" style="margin-top: 12px">Persentase jam terisi (online + offline) dibanding jam buka semua lapangan.</p>
            </section>
        </div>
    @endif
</div>
