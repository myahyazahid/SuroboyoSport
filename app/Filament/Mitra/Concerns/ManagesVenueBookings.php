<?php

namespace App\Filament\Mitra\Concerns;

use App\Enums\BookingSource;
use App\Models\Booking;
use App\Services\VenueBookingService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use InvalidArgumentException;

/**
 * Modal detail booking + tombol "Tandai datang" / "Batalkan", dipakai di Jadwal, Beranda, dan Booking.
 * Panggil dengan wire:click="mountAction('bookingDetail', { booking: ID })".
 */
trait ManagesVenueBookings
{
    public function bookingDetailAction(): Action
    {
        return Action::make('bookingDetail')
            ->modalHeading(fn (array $arguments) => $this->venueBooking($arguments)?->tournament_id ? 'Dipakai turnamen' : ($this->venueBooking($arguments)?->isBlock() ? 'Slot diblokir' : 'Booking '.$this->venueBooking($arguments)?->code))
            ->modalWidth('md')
            ->modalContent(fn (array $arguments) => view('filament.mitra.partials.booking-detail', ['booking' => $this->venueBooking($arguments)]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup')
            ->extraModalFooterActions(fn (Action $action, array $arguments): array => array_filter([
                $this->venueBooking($arguments)?->canCheckIn()
                    ? $action->makeModalSubmitAction('checkIn', ['do' => 'checkIn'])->label('Tandai sudah datang')->icon('heroicon-o-check-badge')->color('success')
                    : null,
                $this->canCancelVenueBooking($this->venueBooking($arguments))
                    ? $action->makeModalSubmitAction('cancelOffline', ['do' => 'cancel'])
                        ->label($this->venueBooking($arguments)->isBlock() ? 'Buka blokir' : 'Batalkan booking offline')
                        ->icon('heroicon-o-x-mark')->color('danger')
                    : null,
            ]))
            ->action(function (array $arguments, VenueBookingService $service): void {
                $booking = $this->venueBooking($arguments);
                if (! $booking) {
                    return;
                }

                try {
                    match ($arguments['do'] ?? null) {
                        'checkIn' => $service->checkIn(auth()->user(), $booking),
                        'cancel' => $service->cancel(auth()->user(), $booking),
                        default => null,
                    };
                } catch (InvalidArgumentException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();

                    return;
                }

                match ($arguments['do'] ?? null) {
                    'checkIn' => Notification::make()->title("{$booking->customer_name} sudah datang")->body("Booking {$booking->code} · {$booking->timeLabel()}")->success()->send(),
                    'cancel' => Notification::make()->title($booking->isBlock() ? 'Blokir dibuka' : "Booking {$booking->code} dibatalkan")->success()->send(),
                    default => null,
                };
            });
    }

    /** @param array<string, mixed> $arguments */
    protected function venueBooking(array $arguments): ?Booking
    {
        $id = (int) ($arguments['booking'] ?? 0);

        return Booking::with(['court', 'payment'])->where('venue_id', auth()->user()?->venue_id)->find($id);
    }

    protected function canCancelVenueBooking(?Booking $booking): bool
    {
        return $booking
            && $booking->source === BookingSource::Offline
            && $booking->tournament_id === null
            && $booking->checked_in_at === null
            && $booking->status->holdsSlots();
    }
}
