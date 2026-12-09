@php
    use App\Support\Money;
    use App\Support\VenueSettlement;
    $lastPaid = $settlements->firstWhere('status', \App\Models\Settlement::TRANSFERRED);
@endphp
<x-filament-panels::page>
    <div class="ss-dash">
        <section class="ss-kpi-grid">
            <div class="ss-kpi">
                <p class="ss-kpi-label">Minggu ini · berjalan</p>
                <p class="ss-kpi-value">{{ Money::rupiah($current['net']) }}</p>
                <p class="ss-kpi-note">{{ VenueSettlement::label($current['start'], $current['end']) }} · {{ $current['bookings'] }} booking · ditransfer Senin depan</p>
            </div>
            <div class="ss-kpi">
                <p class="ss-kpi-label">Transfer terakhir</p>
                <p class="ss-kpi-value">{{ $lastPaid ? Money::rupiah($lastPaid->net) : '–' }}</p>
                <p class="ss-kpi-note">{{ $lastPaid ? $lastPaid->transferred_at->translatedFormat('d M Y').' · periode '.$lastPaid->periodLabel() : 'Belum ada transfer' }}</p>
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
                        <th scope="col">Periode main</th>
                        <th scope="col" class="ss-num">Booking</th>
                        <th scope="col" class="ss-num">Sewa</th>
                        <th scope="col" class="ss-num">Promo</th>
                        <th scope="col" class="ss-num">Komisi</th>
                        <th scope="col" class="ss-num">Untuk venue</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td data-label="Periode main">{{ VenueSettlement::label($current['start'], $current['end']) }}</td>
                        <td data-label="Booking" class="ss-num">{{ $current['bookings'] }}</td>
                        <td data-label="Sewa" class="ss-num">{{ Money::rupiah($current['gross']) }}</td>
                        <td data-label="Promo" class="ss-num">{{ $current['discount'] ? '-'.Money::rupiah($current['discount']) : '–' }}</td>
                        <td data-label="Komisi" class="ss-num">{{ $current['commission'] ? '-'.Money::rupiah($current['commission']) : '–' }}</td>
                        <td data-label="Untuk venue" class="ss-num"><b>{{ Money::rupiah($current['net']) }}</b></td>
                        <td data-label="Status"><span class="ss-chip">Berjalan</span></td>
                    </tr>
                    @foreach ($settlements as $s)
                        <tr wire:key="settlement-{{ $s->id }}">
                            <td data-label="Periode main">{{ $s->periodLabel() }}</td>
                            <td data-label="Booking" class="ss-num">{{ $s->bookings_count }}</td>
                            <td data-label="Sewa" class="ss-num">{{ Money::rupiah($s->gross) }}</td>
                            <td data-label="Promo" class="ss-num">{{ $s->discount ? '-'.Money::rupiah($s->discount) : '–' }}</td>
                            <td data-label="Komisi" class="ss-num">{{ $s->commission ? '-'.Money::rupiah($s->commission) : '–' }}</td>
                            <td data-label="Untuk venue" class="ss-num"><b>{{ Money::rupiah($s->net) }}</b></td>
                            <td data-label="Status">
                                @if ($s->isTransferred())
                                    <span class="ss-chip ss-chip-ok">Ditransfer {{ $s->transferred_at->translatedFormat('d M') }}</span>
                                    @if ($s->proofUrl())
                                        <a href="{{ $s->proofUrl() }}" target="_blank" rel="noopener" class="ss-link" style="margin-left: 8px; font-size: 13px">Bukti</a>
                                    @endif
                                @else
                                    <span class="ss-chip ss-chip-promo">Menunggu transfer</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="ss-muted">Komisi 5% hanya untuk pelanggan baru dari aplikasi. Booking lewat link khusus venue (pelanggan lama) komisinya 0%. Booking offline dibayar langsung ke venue sehingga tidak masuk settlement. Potongan kode promo komunitas ditanggung Suroboyo Sport.</p>
    </div>
</x-filament-panels::page>
