<?php

namespace App\Filament\Admin\Resources\Bookings;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\PaymentService;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use InvalidArgumentException;

/** Tombol Approve / Tolak, dipakai di tabel antrean dan halaman detail booking. */
class VerificationActions
{
    public const REJECT_REASONS = [
        'Nominal transfer tidak sesuai',
        'Transfer belum masuk ke rekening',
        'Bukti transfer tidak jelas / bukan bukti transfer',
        'Bukti transfer sudah dipakai untuk booking lain',
    ];

    public static function approve(): Action
    {
        return Action::make('approve')
            ->label('Approve')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(fn (Booking $record): bool => $record->status === BookingStatus::AwaitingVerification)
            ->requiresConfirmation()
            ->modalHeading(fn (Booking $record): string => "Approve booking {$record->code}?")
            ->modalDescription(fn (Booking $record): string => 'Pastikan mutasi rekening menunjukkan transfer sebesar '
                .Money::rupiah($record->payment?->amount).'. Booking akan berstatus lunas, lalu pemain menerima WA berisi e-tiket.')
            ->modalSubmitActionLabel('Ya, sudah masuk')
            ->action(function (Booking $record, PaymentService $payments): void {
                try {
                    $payments->approve($record, auth()->user());
                    Notification::make()->title("Booking {$record->code} lunas")->success()->send();
                } catch (InvalidArgumentException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });
    }

    public static function refund(): Action
    {
        return Action::make('refund')
            ->label('Tandai refund')
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('gray')
            ->visible(fn (Booking $record): bool => $record->status === BookingStatus::Paid && $record->source->isOnline())
            ->modalHeading(fn (Booking $record): string => "Refund booking {$record->code}")
            ->modalDescription('Kembalikan uang ke pemain secara manual (transfer), lalu catat di sini. Slot dilepas dan booking dikeluarkan dari settlement venue.')
            ->schema(fn (Booking $record): array => [
                TextInput::make('amount')->label('Nominal dikembalikan')->prefix('Rp')->numeric()->integer()->required()
                    ->default($record->payment?->amount ?? $record->total)
                    ->minValue(1)->maxValue($record->payment?->amount ?? $record->total),
                Textarea::make('note')->label('Alasan / catatan')->required()->rows(2)
                    ->placeholder('Contoh: lapangan tergenang, venue batalkan jadwal. Ditransfer ke BCA 123 a.n. Budi.'),
            ])
            ->modalSubmitActionLabel('Simpan refund')
            ->action(function (Booking $record, array $data, PaymentService $payments): void {
                try {
                    $payments->refund($record, auth()->user(), (int) $data['amount'], $data['note']);
                    Notification::make()->title("Booking {$record->code} ditandai refund")->success()->send();
                } catch (InvalidArgumentException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });
    }

    public static function reject(): Action
    {
        return Action::make('reject')
            ->label('Tolak')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(fn (Booking $record): bool => $record->status === BookingStatus::AwaitingVerification)
            ->modalHeading(fn (Booking $record): string => "Tolak pembayaran {$record->code}")
            ->modalDescription('Slot akan dilepas dan pemain menerima alasan ini lewat WA dan di halaman booking-nya.')
            ->schema([
                Select::make('preset')->label('Alasan')
                    ->options(array_combine(self::REJECT_REASONS, self::REJECT_REASONS) + ['lainnya' => 'Lainnya…'])
                    ->required()->live(),
                Textarea::make('detail')->label('Keterangan')->rows(2)->maxLength(200)
                    ->required(fn ($get) => $get('preset') === 'lainnya'),
            ])
            ->modalSubmitActionLabel('Tolak pembayaran')
            ->action(function (Booking $record, array $data, PaymentService $payments): void {
                $reason = $data['preset'] === 'lainnya'
                    ? trim($data['detail'])
                    : trim($data['preset'].(filled($data['detail'] ?? null) ? '. '.$data['detail'] : ''));

                try {
                    $payments->reject($record, auth()->user(), $reason);
                    Notification::make()->title("Pembayaran {$record->code} ditolak")->success()->send();
                } catch (InvalidArgumentException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });
    }
}
