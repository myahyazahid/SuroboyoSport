<?php

namespace App\Filament\Admin\Resources\Bookings\Pages;

use App\Enums\BookingStatus;
use App\Enums\WaMessageStatus;
use App\Filament\Admin\Resources\Bookings\BookingResource;
use App\Filament\Admin\Resources\Bookings\VerificationActions;
use App\Services\BookingNotifier;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewBooking extends ViewRecord
{
    protected static string $resource = BookingResource::class;

    public function getTitle(): string
    {
        return 'Booking '.$this->record->code;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('ticket')
                ->label('Lihat e-tiket')
                ->icon('heroicon-o-ticket')
                ->color('gray')
                ->visible(fn (): bool => $this->record->status === BookingStatus::Paid)
                ->url(fn (): string => $this->record->ticketUrl(), shouldOpenInNewTab: true),
            Action::make('resendWa')
                ->label('Kirim ulang WA gagal')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->visible(fn (): bool => $this->record->waMessages()->where('status', WaMessageStatus::Failed)->exists())
                ->requiresConfirmation()
                ->action(function (BookingNotifier $notifier): void {
                    $failed = $this->record->waMessages()->where('status', WaMessageStatus::Failed)->get();
                    $failed->each(fn ($message) => $notifier->retry($message));
                    Notification::make()->title("{$failed->count()} WA dikirim ulang")->success()->send();
                    $this->refreshFormData([]);
                }),
            VerificationActions::refund()->after(fn () => $this->refreshFormData([])),
            VerificationActions::resolveDuplicate()->after(fn () => $this->refreshFormData([])),
            VerificationActions::reject()->after(fn () => $this->refreshFormData([])),
            VerificationActions::approve()->after(fn () => $this->refreshFormData([])),
        ];
    }
}
