<?php

namespace App\Filament\Admin\Resources\Bookings\Schemas;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\WaMessageStatus;
use App\Enums\WaMessageType;
use App\Models\Booking;
use App\Support\IndoDate;
use App\Support\Money;
use App\Support\Phone;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BookingInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Section::make('Pembayaran')
                    ->columnSpan(['lg' => 2])
                    ->columns(2)
                    ->schema([
                        TextEntry::make('payment.amount')->label('Nominal yang harus masuk')
                            ->formatStateUsing(fn ($state) => Money::rupiah($state))
                            ->size('lg')->weight('bold')->fontFamily('mono')->copyable(),
                        TextEntry::make('status')->label('Status')->badge()
                            ->formatStateUsing(fn (BookingStatus $state) => $state->label())
                            ->color(fn (BookingStatus $state): string => match ($state) {
                                BookingStatus::AwaitingPayment, BookingStatus::AwaitingVerification => 'warning',
                                BookingStatus::Paid => 'success',
                                BookingStatus::Rejected, BookingStatus::NeedsRefund => 'danger',
                                default => 'gray',
                            }),
                        TextEntry::make('payment.method')->label('Metode')
                            ->formatStateUsing(fn (PaymentMethod $state) => $state->label())
                            ->helperText(fn (Booking $record) => $record->payment?->gateway_reference
                                ? 'Order '.$record->payment->gateway_reference.' · '.$record->payment->gateway : null),
                        TextEntry::make('payment.unique_code')->label('Kode unik')
                            ->visible(fn (Booking $record) => ! $record->payment?->isGateway()),
                        TextEntry::make('payment.paid_at')->label('Dibayar (gateway)')->dateTime('d M Y H:i:s')
                            ->visible(fn (Booking $record) => $record->payment?->isGateway()),
                        TextEntry::make('refund_due')->label('Perlu dikembalikan')->color('danger')->weight('bold')->columnSpanFull()
                            ->state(fn (Booking $record) => Money::rupiah((int) $record->payments()->where('status', PaymentStatus::RefundDue)->sum('amount')))
                            ->helperText(fn (Booking $record) => $record->status === BookingStatus::NeedsRefund
                                ? 'QRIS dibayar setelah slot dilepas dan slotnya sudah diambil orang lain. Transfer balik ke pemain, lalu klik "Tandai refund".'
                                : 'Booking ini dibayar dua kali. Kembalikan kelebihannya, lalu klik "Kembalikan bayar dobel".')
                            ->visible(fn (Booking $record) => $record->hasRefundDue()),
                        TextEntry::make('payment.submitted_at')->label('Bukti diunggah')
                            ->dateTime('d M Y H:i')->placeholder('Belum ada')
                            ->visible(fn (Booking $record) => ! $record->payment?->isGateway()),
                        TextEntry::make('expires_at')->label('Batas')
                            ->dateTime('d M Y H:i')
                            ->color(fn (Booking $record) => $record->isVerificationOverdue() ? 'danger' : null)
                            ->helperText(fn (Booking $record) => $record->isVerificationOverdue() ? 'Lewat batas verifikasi, pemain menunggu.' : null)
                            ->placeholder('–'),
                        TextEntry::make('payment.verifier.name')->label('Diverifikasi oleh')
                            ->placeholder(fn (Booking $record) => $record->payment?->isGateway() && $record->payment->paid_at ? 'Otomatis (webhook QRIS)' : '–')
                            ->helperText(fn (Booking $record) => $record->payment?->verified_at?->format('d M Y H:i')),
                        TextEntry::make('payment.reject_reason')->label('Alasan ditolak')->color('danger')
                            ->columnSpanFull()->visible(fn (Booking $record) => filled($record->payment?->reject_reason)),
                        TextEntry::make('refund_amount')->label('Refund')->color('danger')
                            ->formatStateUsing(fn ($state) => Money::rupiah($state))
                            ->helperText(fn (Booking $record) => trim(($record->refunded_at?->format('d M Y H:i') ?? '').' · '.$record->refund_note, ' ·'))
                            ->columnSpanFull()->visible(fn (Booking $record) => $record->refunded_at !== null),
                        ImageEntry::make('proof')->label('Bukti transfer')->columnSpanFull()
                            ->visible(fn (Booking $record) => ! $record->payment?->isGateway())
                            ->state(fn (Booking $record) => $record->payment?->proofUrl())
                            ->imageHeight(420)
                            ->url(fn (Booking $record) => $record->payment?->proofUrl(), shouldOpenInNewTab: true)
                            ->placeholder('Pemain belum mengunggah bukti.'),
                    ]),
                Section::make('Rincian booking')
                    ->columnSpan(1)
                    ->schema([
                        TextEntry::make('venue.name')->label('Venue')
                            ->helperText(fn (Booking $record) => $record->court->name),
                        TextEntry::make('date')->label('Jadwal main')
                            ->formatStateUsing(fn (Booking $record) => IndoDate::long($record->day()).', '.$record->timeLabel()),
                        TextEntry::make('customer_name')->label('Pemesan')
                            ->helperText(fn (Booking $record) => Phone::display($record->customer_phone)),
                        TextEntry::make('source')->label('Sumber')
                            ->formatStateUsing(fn (BookingSource $state) => $state->label()),
                        TextEntry::make('court_price')->label('Sewa lapangan')->formatStateUsing(fn ($state) => Money::rupiah($state)),
                        TextEntry::make('discount')->label('Promo jam sepi (venue)')->formatStateUsing(fn ($state) => Money::rupiah($state))
                            ->visible(fn (Booking $record) => $record->discount > 0),
                        TextEntry::make('code_discount')->label('Kode promo (platform)')
                            ->formatStateUsing(fn ($state, Booking $record) => $record->promoCode?->code.' · -'.Money::rupiah($state))
                            ->visible(fn (Booking $record) => $record->code_discount > 0),
                        TextEntry::make('service_fee')->label('Biaya layanan')->formatStateUsing(fn ($state) => Money::rupiah($state)),
                        TextEntry::make('commission')->label('Komisi platform')->formatStateUsing(fn ($state) => Money::rupiah($state)),
                        TextEntry::make('created_at')->label('Dibuat')->dateTime('d M Y H:i'),
                    ]),
                Section::make('Notifikasi WhatsApp')
                    ->description('WA yang dikirim ke pemain, venue, dan admin untuk booking ini.')
                    ->columnSpanFull()
                    ->collapsible()
                    ->schema([
                        RepeatableEntry::make('waMessages')->hiddenLabel()
                            ->placeholder('Belum ada WA untuk booking ini.')
                            ->columns(4)
                            ->schema([
                                TextEntry::make('type')->label('Pesan')
                                    ->formatStateUsing(fn (WaMessageType $state) => $state->label()),
                                TextEntry::make('recipient')->label('Tujuan')->fontFamily('mono'),
                                TextEntry::make('status')->label('Status')->badge()
                                    ->formatStateUsing(fn (WaMessageStatus $state) => $state->label())
                                    ->color(fn (WaMessageStatus $state) => $state->color()),
                                TextEntry::make('sent_at')->label('Terkirim')->dateTime('d M Y H:i')
                                    ->placeholder(fn ($record) => $record->attempts ? "{$record->attempts}x dicoba" : '–'),
                                TextEntry::make('error')->label('Error')->color('danger')->columnSpanFull()
                                    ->visible(fn ($record) => filled($record->error)),
                            ]),
                    ]),
            ]),
        ]);
    }
}
