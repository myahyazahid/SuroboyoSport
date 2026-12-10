<?php

namespace App\Livewire\Booking;

use App\Enums\BookingSource;
use App\Exceptions\InvalidPromoCodeException;
use App\Exceptions\SlotUnavailableException;
use App\Http\Controllers\VenueReferralController;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\Promo;
use App\Models\PromoCode;
use App\Models\Venue;
use App\Services\BookingService;
use App\Services\Payments\PaymentGatewayException;
use App\Services\PromoCodeService;
use App\Services\QrisPaymentService;
use App\Support\PaymentMethods;
use App\Support\Phone;
use App\Support\PlayerAuth;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Grid slot per lapangan & tanggal, pilih 1–4 jam berurutan, lalu isi nama + WA.
 * Grid di-refresh tiap 10 detik (wire:poll) supaya slot yang diambil orang lain cepat terlihat.
 */
class SlotPicker extends Component
{
    #[Locked]
    public int $venueId;

    #[Locked]
    public string $source;

    public ?int $courtId = null;

    public string $date = '';

    /** @var list<int> */
    public array $picked = [];

    public bool $checkout = false;

    public string $name = '';

    public string $phone = '';

    public ?string $notice = null;

    /** Kode promo komunitas yang diketik pemain di checkout. */
    public string $promoInput = '';

    public ?string $promoCode = null;

    public ?string $promoError = null;

    /** gateway = QRIS otomatis, manual = transfer + upload bukti. */
    public string $method = 'manual';

    public function mount(Venue $venue): void
    {
        $this->venueId = $venue->id;
        $this->source = request()->cookie(VenueReferralController::COOKIE_PREFIX.$venue->id)
            ? BookingSource::VenueLink->value
            : BookingSource::Platform->value;
        $this->courtId = $this->courts->first()?->id;
        $this->date = today()->toDateString();
        $player = PlayerAuth::player();
        $this->name = (string) session('customer.name', $player?->name ?? '');
        $this->phone = $player?->hasVerifiedPhone()
            ? Phone::display($player->phone)
            : (string) session('customer.phone_display', '');
        $this->method = PaymentMethods::qrisEnabled() ? 'gateway' : 'manual';
    }

    /** @return Collection<int, Court> */
    #[Computed]
    public function courts(): Collection
    {
        return Court::where('venue_id', $this->venueId)->where('is_active', true)
            ->with(['operatingHours', 'priceRules'])
            ->orderBy('sort')->orderBy('id')->get();
    }

    #[Computed]
    public function court(): ?Court
    {
        return $this->courts->firstWhere('id', $this->courtId);
    }

    public function day(): CarbonImmutable
    {
        $day = CarbonImmutable::parse($this->date ?: today());
        $last = today()->addDays((int) config('booking.days_ahead') - 1);

        return $day->lt(today()) || $day->gt($last) ? CarbonImmutable::today() : $day;
    }

    /** @return list<CarbonImmutable> */
    public function days(): array
    {
        return collect(range(0, (int) config('booking.days_ahead') - 1))
            ->map(fn (int $i) => CarbonImmutable::today()->addDays($i))->all();
    }

    /**
     * Status setiap jam: free, taken, past, plus diskon promo jam sepi kalau ada.
     *
     * @return list<array{hour: int, state: string, price: int, promo: int|null, final: int}>
     */
    #[Computed]
    public function grid(): array
    {
        $court = $this->court;
        if (! $court) {
            return [];
        }

        $service = app(BookingService::class);
        $service->releaseExpiredHolds();
        $day = $this->day();
        $taken = $service->takenHours($court, $day)->all();
        $promos = $service->promosOn($court, $day);

        return collect($court->slotHoursOn($day))->map(function (int $h) use ($court, $day, $taken, $service, $promos) {
            $price = $court->priceAt($day, $h);
            $promo = Promo::bestFor($promos, $court->id, $day, $h);

            return [
                'hour' => $h,
                'state' => in_array($h, $taken, true) ? 'taken' : ($service->isPast($day, $h) ? 'past' : 'free'),
                'price' => $price,
                'promo' => $promo?->discount_percent,
                'final' => $price - ($promo?->discountFor($price) ?? 0),
            ];
        })->all();
    }

    /**
     * Jumlah jam yang masih bisa dibooking per lapangan di tanggal terpilih, untuk kartu pilih lapangan.
     * Jam terisi & promo diambil sekali untuk semua lapangan supaya venue besar tidak menambah query.
     *
     * @return array<int, array{open: bool, free: int, promo: int|null}>
     */
    #[Computed]
    public function availability(): array
    {
        if ($this->courts->isEmpty()) {
            return [];
        }

        $service = app(BookingService::class);
        $service->releaseExpiredHolds();
        $day = $this->day();
        $promos = $service->promosOn($this->courts->first(), $day);
        $taken = BookingSlot::whereIn('court_id', $this->courts->pluck('id'))
            ->where('date', $day->toDateString())
            ->get(['court_id', 'start_hour'])
            ->groupBy('court_id');

        return $this->courts->mapWithKeys(function (Court $court) use ($service, $day, $promos, $taken) {
            $hours = $court->slotHoursOn($day);
            $free = collect($hours)
                ->diff($taken->get($court->id)?->pluck('start_hour') ?? [])
                ->reject(fn (int $h) => $service->isPast($day, $h));

            return [$court->id => [
                'open' => $hours !== [],
                'free' => $free->count(),
                'promo' => $free->map(fn (int $h) => Promo::bestFor($promos, $court->id, $day, $h)?->discount_percent)->max(),
            ]];
        })->all();
    }

    public function selectCourt(int $id): void
    {
        if ($this->courts->contains('id', $id)) {
            $this->courtId = $id;
            $this->resetSelection();
        }
    }

    public function selectDate(string $date): void
    {
        $this->date = CarbonImmutable::parse($date)->toDateString();
        $this->date = $this->day()->toDateString();
        $this->resetSelection();
    }

    /** Klik jam: tambah ke ujung rentang, kurangi dari ujung, atau mulai pilihan baru. */
    public function pickHour(int $hour): void
    {
        $slot = collect($this->grid)->firstWhere('hour', $hour);
        if (! $slot || $slot['state'] !== 'free') {
            return;
        }

        $this->notice = null;
        $picked = $this->picked;
        $max = (int) config('booking.max_hours');

        if (in_array($hour, $picked, true)) {
            $picked = ($hour === min($picked) || $hour === max($picked))
                ? array_values(array_diff($picked, [$hour]))
                : [$hour];
        } elseif ($picked && ($hour === min($picked) - 1 || $hour === max($picked) + 1)) {
            if (count($picked) >= $max) {
                $this->notice = "Maksimal $max jam per booking.";

                return;
            }
            $picked[] = $hour;
        } else {
            $picked = [$hour];
        }

        sort($picked);
        $this->picked = $picked;
    }

    public function clearPicked(): void
    {
        $this->notice = null;
        $this->resetSelection();
    }

    /** Dipanggil wire:poll: buang pilihan yang barusan diambil orang lain. */
    public function refreshSlots(): void
    {
        unset($this->grid, $this->availability);
        $free = collect($this->grid)->where('state', 'free')->pluck('hour')->all();

        if ($this->picked && array_diff($this->picked, $free)) {
            $this->resetSelection();
            $this->notice = 'Sebagian jam yang kamu pilih baru saja diambil orang lain. Pilih ulang ya.';
        }
    }

    /** @return array{slots: array<int, int>, court_price: int, discount: int, service_fee: int, total: int, commission: int}|null */
    #[Computed]
    public function quote(): ?array
    {
        if (! $this->picked || ! $this->court) {
            return null;
        }

        $code = $this->promoCode ? PromoCode::where('code', $this->promoCode)->first() : null;

        return app(BookingService::class)->quote($this->court, $this->day(), $this->picked, BookingSource::from($this->source), $code);
    }

    public function applyPromo(PromoCodeService $codes): void
    {
        $this->promoError = null;

        if (blank($this->promoInput)) {
            return;
        }

        try {
            $this->promoCode = $codes->validate($this->promoInput, Phone::normalize($this->phone))->code;
            $this->promoInput = '';
        } catch (InvalidPromoCodeException $e) {
            $this->promoCode = null;
            $this->promoError = $e->getMessage();
        }

        unset($this->quote);
    }

    public function removePromo(): void
    {
        $this->promoCode = null;
        $this->promoError = null;
        unset($this->quote);
    }

    public function openCheckout(): void
    {
        if ($this->picked) {
            $this->checkout = true;
        }
    }

    public function closeCheckout(): void
    {
        $this->checkout = false;
        $this->resetErrorBag();
    }

    public function book(BookingService $service, QrisPaymentService $qris)
    {
        $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'phone' => ['required', function (string $attr, $value, $fail): void {
                if (! Phone::normalize($value)) {
                    $fail('Nomor WhatsApp belum benar. Contoh: 0812 3456 7890.');
                }
            }],
        ], [
            'name.required' => 'Nama pemesan wajib diisi.',
            'name.min' => 'Nama minimal 2 huruf.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
        ]);

        $phone = Phone::normalize($this->phone);

        try {
            $booking = $service->create($this->court, $this->day(), $this->picked, trim($this->name), $phone, BookingSource::from($this->source), $this->promoCode, PlayerAuth::player()?->id);
        } catch (InvalidPromoCodeException $e) {
            $this->promoCode = null;
            $this->promoError = $e->getMessage();
            unset($this->quote);

            return null;
        } catch (SlotUnavailableException $e) {
            $this->checkout = false;
            $this->resetSelection();
            unset($this->grid, $this->availability);
            $this->notice = $e->getMessage();

            return null;
        }

        session([
            'customer.name' => trim($this->name),
            'customer.phone_display' => Phone::display($phone),
        ]);
        session()->push('bookings', $booking->code);

        $wantsQris = PaymentMethods::qrisEnabled() && ($this->method === 'gateway' || ! PaymentMethods::manualEnabled());
        if ($wantsQris) {
            try {
                $qris->start($booking);
            } catch (PaymentGatewayException|InvalidArgumentException) {
                // Booking tetap aman; pemain bisa coba buat QRIS lagi atau transfer manual di halaman bayar.
                session()->flash('payment_notice', 'QRIS otomatis sedang gangguan. Coba lagi sebentar, atau bayar dengan transfer manual.');
            }
        }

        return $this->redirectRoute('bookings.show', $booking, navigate: true);
    }

    private function resetSelection(): void
    {
        $this->picked = [];
        $this->checkout = false;
        unset($this->quote);
    }

    public function render(): View
    {
        return view('livewire.booking.slot-picker', ['player' => PlayerAuth::player()]);
    }
}
