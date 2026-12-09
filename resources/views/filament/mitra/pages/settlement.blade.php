@php
    use App\Support\Money;
    use App\Support\VenueSettlement;
    $current = $weeks[0];
@endphp
<x-filament-panels::page>
    <div class="ss-dash">
        <section class="ss-kpi-grid">
            <div class="ss-kpi">
                <p class="ss-kpi-label">Minggu ini · berjalan</p>
                <p class="ss-kpi-value">{{ Money::rupiah($current['net']) }}</p>
                <p class="ss-kpi-note">{{ VenueSettlement::label($current['start'], $current['end']) }} · {{ $current['bookings'] }} booking</p>
            </div>
            <div class="ss-kpi">
                <p class="ss-kpi-label">Ditransfer ke</p>
                <p class="ss-kpi-value" style="font-size: 20px">{{ $venue->bank_name ?: '–' }} {{ $venue->bank_account_number }}</p>
                <p class="ss-kpi-note">{{ $venue->bank_account_name ? 'a.n. '.$venue->bank_account_name : 'Rekening diatur admin Suroboyo Sport' }}</p>
            </div>
        </section>

        <div class="ss-board-wrap">
            <table class="ss-table">
                <thead>
                    <tr>
                        <th scope="col">Periode</th>
                        <th scope="col" class="ss-num">Booking</th>
                        <th scope="col" class="ss-num">Sewa</th>
                        <th scope="col" class="ss-num">Promo</th>
                        <th scope="col" class="ss-num">Komisi 5%</th>
                        <th scope="col" class="ss-num">Untuk venue</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($weeks as $i => $w)
                        <tr>
                            <td>{{ VenueSettlement::label($w['start'], $w['end']) }}</td>
                            <td class="ss-num">{{ $w['bookings'] }}</td>
                            <td class="ss-num">{{ Money::rupiah($w['gross']) }}</td>
                            <td class="ss-num">{{ $w['discount'] ? '-'.Money::rupiah($w['discount']) : '–' }}</td>
                            <td class="ss-num">{{ $w['commission'] ? '-'.Money::rupiah($w['commission']) : '–' }}</td>
                            <td class="ss-num"><b>{{ Money::rupiah($w['net']) }}</b></td>
                            <td>
                                @if ($i === 0)
                                    <span class="ss-chip ss-chip-promo">Berjalan</span>
                                @elseif ($w['bookings'] === 0)
                                    <span class="ss-chip">Tidak ada</span>
                                @else
                                    <span class="ss-chip">Diproses admin</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="ss-muted">Komisi 5% hanya untuk pelanggan baru dari aplikasi. Booking lewat link khusus venue (pelanggan lama) komisinya 0%. Booking offline dibayar langsung ke venue sehingga tidak masuk settlement. Bukti transfer dari admin akan tampil di sini.</p>
    </div>
</x-filament-panels::page>
