@php
    use App\Enums\BookingSource;
    use App\Enums\BookingStatus;
    use App\Support\IndoDate;
    use App\Support\Money;
    $s = $schedule;
    $day = $s->date;
@endphp
<x-filament-panels::page>
    <div class="ss-dash" wire:poll.30s>
        <div class="ss-toolbar">
            <div class="ss-daynav" role="group" aria-label="Pilih tanggal">
                <button type="button" class="ss-iconbtn" wire:click="shiftDay(-1)" aria-label="Hari sebelumnya">
                    <x-filament::icon icon="heroicon-m-chevron-left" class="size-5" />
                </button>
                <label class="ss-daypick">
                    <span class="ss-daypick-label">{{ $day->isToday() ? 'Hari ini' : IndoDate::dayLong($day) }}</span>
                    <span class="ss-daypick-date">{{ IndoDate::long($day) }}</span>
                    <input type="date" wire:model.live="date" min="{{ today()->toDateString() }}" max="{{ today()->addDays(config('booking.venue_days_ahead'))->toDateString() }}" class="ss-daypick-input" aria-label="Tanggal">
                </label>
                <button type="button" class="ss-iconbtn" wire:click="shiftDay(1)" aria-label="Hari berikutnya">
                    <x-filament::icon icon="heroicon-m-chevron-right" class="size-5" />
                </button>
                @unless ($day->isToday())
                    <x-filament::button color="gray" size="sm" wire:click="goToday">Hari ini</x-filament::button>
                @endunless
            </div>

            <form wire:submit="findBooking" class="ss-lookup">
                <x-filament::input.wrapper :valid="! $lookupError" prefix-icon="heroicon-m-qr-code">
                    <x-filament::input type="text" wire:model="lookup" placeholder="Cek kode booking, mis. SS4WYANN7" aria-label="Kode booking" autocomplete="off" />
                </x-filament::input.wrapper>
                <x-filament::button type="submit">Cek</x-filament::button>
            </form>
        </div>
        @if ($lookupError)
            <p class="ss-error">{{ $lookupError }}</p>
        @endif

        @if ($s->courts->isEmpty())
            <section class="ss-callout">
                <h2 class="ss-callout-title">Belum ada lapangan aktif</h2>
                <p class="ss-callout-body">Tambahkan lapangan dan jam buka di menu Lapangan & Harga supaya jadwal muncul di sini.</p>
            </section>
        @elseif ($s->hours === [])
            <section class="ss-callout">
                <h2 class="ss-callout-title">Semua lapangan tutup di {{ IndoDate::dayLong($day) }}</h2>
                <p class="ss-callout-body">Atur jam buka di menu Lapangan & Harga kalau hari ini sebenarnya buka.</p>
            </section>
        @else
            <div class="ss-board-wrap">
                <table class="ss-board" style="--courts: {{ $s->courts->count() }}">
                    <thead>
                        <tr>
                            <th scope="col" class="ss-board-hour">Jam</th>
                            @foreach ($s->courts as $court)
                                <th scope="col">
                                    <span class="ss-board-court">{{ $court->name }}</span>
                                    <span class="ss-board-sport">{{ $court->sport->label() }}</span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($s->hours as $hour)
                            <tr wire:key="row-{{ $day->toDateString() }}-{{ $hour }}">
                                <th scope="row" class="ss-board-hour">{{ sprintf('%02d:00', $hour) }}</th>
                                @foreach ($s->courts as $court)
                                    @php $booking = $s->bookingAt($court, $hour); @endphp
                                    @if ($booking)
                                        @if ($booking->start_hour === $hour || $hour === $s->hours[0])
                                            @php
                                                $span = min($booking->end_hour, last($s->hours) + 1) - $hour;
                                                $kind = match (true) {
                                                    $booking->isBlock() && $booking->tournament_id => 'tournament',
                                                    $booking->isBlock() => 'block',
                                                    $booking->status !== BookingStatus::Paid => 'wait',
                                                    $booking->source === BookingSource::Offline => 'offline',
                                                    default => 'online',
                                                };
                                            @endphp
                                            <td rowspan="{{ $span }}" class="ss-cell-wrap">
                                                <button type="button" class="ss-cell ss-cell-{{ $kind }}" wire:click="mountAction('bookingDetail', { booking: {{ $booking->id }} })"
                                                    aria-label="{{ $booking->tournament_id ? 'Dipakai turnamen' : ($booking->isBlock() ? 'Slot diblokir' : 'Booking '.$booking->customer_name) }}, {{ $booking->timeLabel() }}">
                                                    @if ($kind === 'tournament')
                                                        <span class="ss-cell-title">Turnamen</span>
                                                        <span class="ss-cell-meta">{{ $booking->tournament?->title }}</span>
                                                    @elseif ($booking->isBlock())
                                                        <span class="ss-cell-title">Diblokir</span>
                                                        <span class="ss-cell-meta">{{ $booking->note }}</span>
                                                    @else
                                                        <span class="ss-cell-title">
                                                            @if ($booking->checked_in_at)
                                                                <x-filament::icon icon="heroicon-s-check-badge" class="ss-cell-check" />
                                                            @endif
                                                            {{ $booking->customer_name }}
                                                        </span>
                                                        <span class="ss-cell-meta">{{ $booking->timeLabel() }}</span>
                                                        <span class="ss-cell-tag">
                                                            {{ match ($kind) { 'wait' => $booking->status === BookingStatus::AwaitingVerification ? 'Cek bayar' : 'Menunggu bayar', 'offline' => 'Offline', default => 'Online · lunas' } }}
                                                        </span>
                                                    @endif
                                                </button>
                                            </td>
                                        @endif
                                    @elseif (! $s->isOpen($court, $hour))
                                        <td class="ss-cell-wrap"><span class="ss-cell ss-cell-closed" aria-label="Tutup">Tutup</span></td>
                                    @elseif ($s->isOver($hour))
                                        <td class="ss-cell-wrap"><span class="ss-cell ss-cell-past" aria-label="Sudah lewat"></span></td>
                                    @else
                                        @php $promo = $s->promoAt($court, $hour); @endphp
                                        <td class="ss-cell-wrap">
                                            <button type="button" @class(['ss-cell ss-cell-free', 'ss-cell-promo' => $promo])
                                                wire:click="mountAction('fillSlot', { court: {{ $court->id }}, hour: {{ $hour }} })"
                                                aria-label="Slot kosong {{ $court->name }} {{ sprintf('%02d:00', $hour) }}">
                                                <x-filament::icon icon="heroicon-m-plus" class="ss-cell-plus" />
                                                @php $price = $court->priceAt($day, $hour); @endphp
                                                <span class="ss-cell-meta">{{ Money::rupiah($promo ? $price - $promo->discountFor($price) : $price) }}</span>
                                                @if ($promo)
                                                    <span class="ss-cell-tag">Promo -{{ $promo->discount_percent }}%</span>
                                                @endif
                                            </button>
                                        </td>
                                    @endif
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="ss-legend">
                <span><i class="ss-dot ss-dot-online"></i> Online lunas</span>
                <span><i class="ss-dot ss-dot-wait"></i> Menunggu bayar</span>
                <span><i class="ss-dot ss-dot-offline"></i> Offline</span>
                <span><i class="ss-dot ss-dot-block"></i> Diblokir</span>
                <span><i class="ss-dot ss-dot-tournament"></i> Turnamen</span>
                <span><i class="ss-dot ss-dot-promo"></i> Kosong · promo jam sepi</span>
                <span><x-filament::icon icon="heroicon-s-check-badge" class="ss-legend-icon" /> Sudah datang</span>
            </div>
        @endif
    </div>
</x-filament-panels::page>
