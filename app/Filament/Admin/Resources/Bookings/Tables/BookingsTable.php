<?php

namespace App\Filament\Admin\Resources\Bookings\Tables;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Filament\Admin\Resources\Bookings\VerificationActions;
use App\Models\Booking;
use App\Support\IndoDate;
use App\Support\Money;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class BookingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['venue', 'court', 'payment']))
            ->defaultSort('created_at', 'desc')
            ->recordUrl(fn (Booking $record): string => route('filament.admin.resources.bookings.view', $record))
            ->columns([
                TextColumn::make('code')->label('Kode')->fontFamily('mono')->searchable()->copyable()
                    ->description(fn (Booking $record): ?string => $record->payment?->submitted_at?->diffForHumans()),
                TextColumn::make('venue.name')->label('Venue')
                    ->description(fn (Booking $record): string => $record->court->name)->searchable(),
                TextColumn::make('date')->label('Main')
                    ->formatStateUsing(fn (Booking $record): string => IndoDate::short($record->day()))
                    ->description(fn (Booking $record): string => $record->timeLabel())->sortable(),
                TextColumn::make('customer_name')->label('Pemesan')
                    ->description(fn (Booking $record): string => \App\Support\Phone::display($record->customer_phone))
                    ->searchable(['customer_name', 'customer_phone']),
                TextColumn::make('payment.amount')->label('Nominal transfer')
                    ->formatStateUsing(fn ($state): string => Money::rupiah($state))
                    ->description(fn (Booking $record): string => 'kode unik '.$record->payment?->unique_code)
                    ->fontFamily('mono')->searchable(),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (BookingStatus $state): string => $state->label())
                    ->color(fn (BookingStatus $state): string => match ($state) {
                        BookingStatus::AwaitingPayment, BookingStatus::AwaitingVerification => 'warning',
                        BookingStatus::Paid => 'success',
                        BookingStatus::Rejected => 'danger',
                        default => 'gray',
                    })
                    ->description(fn (Booking $record): ?string => $record->isVerificationOverdue() ? 'Lewat batas verifikasi' : null),
                TextColumn::make('payment.submitted_at')->label('Bukti masuk')->since()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('source')->label('Sumber')
                    ->formatStateUsing(fn (BookingSource $state): string => $state->label())->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('venue_id')->label('Venue')->relationship('venue', 'name')->searchable()->preload(),
                SelectFilter::make('source')->label('Sumber')
                    ->options(collect(BookingSource::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()),
            ])
            ->recordActions([
                VerificationActions::approve()->iconButton()->tooltip('Approve'),
                VerificationActions::reject()->iconButton()->tooltip('Tolak'),
                ViewAction::make()->iconButton()->tooltip('Detail'),
            ])
            ->emptyStateHeading('Tidak ada booking di sini')
            ->emptyStateDescription('Bukti transfer baru akan muncul di tab "Perlu verifikasi".');
    }
}
