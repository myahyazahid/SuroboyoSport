<?php

namespace App\Filament\Admin\Resources\Bookings\Tables;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Filament\Admin\Resources\Bookings\VerificationActions;
use App\Models\Booking;
use App\Support\IndoDate;
use App\Support\Money;
use App\Support\Phone;
use Carbon\Carbon;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BookingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['venue', 'court', 'payment', 'promoCode']))
            ->defaultSort('created_at', 'desc')
            ->recordUrl(fn (Booking $record): string => route('filament.admin.resources.bookings.view', $record))
            ->columns([
                TextColumn::make('code')->label('Kode')->fontFamily('mono')->searchable()->copyable()
                    ->description(fn (Booking $record): ?string => $record->payment?->submitted_at?->diffForHumans()),
                TextColumn::make('venue.name')->label('Venue')
                    ->description(fn (Booking $record): string => $record->court->name)->searchable()->wrap(),
                TextColumn::make('date')->label('Main')
                    ->formatStateUsing(fn (Booking $record): string => IndoDate::short($record->day()))
                    ->description(fn (Booking $record): string => $record->timeLabel())->sortable(),
                TextColumn::make('customer_name')->label('Pemesan')
                    ->description(fn (Booking $record): string => Phone::display($record->customer_phone))
                    ->searchable(['customer_name', 'customer_phone'])->wrap(),
                TextColumn::make('payment.amount')->label('Nominal transfer')
                    ->formatStateUsing(fn ($state): string => Money::rupiah($state))
                    ->description(fn (Booking $record): string => $record->payment?->isGateway() ? 'QRIS otomatis' : 'kode unik '.$record->payment?->unique_code)
                    ->fontFamily('mono')->searchable(),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (BookingStatus $state): string => $state->label())
                    ->color(fn (BookingStatus $state): string => match ($state) {
                        BookingStatus::AwaitingPayment, BookingStatus::AwaitingVerification => 'warning',
                        BookingStatus::Paid => 'success',
                        BookingStatus::Rejected, BookingStatus::Refunded, BookingStatus::NeedsRefund => 'danger',
                        default => 'gray',
                    })
                    ->description(fn (Booking $record): ?string => match (true) {
                        $record->status === BookingStatus::NeedsRefund => 'QRIS masuk telat, slot sudah diambil',
                        $record->isVerificationOverdue() => 'Lewat batas verifikasi',
                        $record->status === BookingStatus::Refunded => 'Dikembalikan '.Money::rupiah($record->refund_amount),
                        default => null,
                    }),
                TextColumn::make('code_discount')->label('Kode promo')
                    ->formatStateUsing(fn ($state, Booking $record) => $state ? $record->promoCode?->code.' -'.Money::rupiah($state) : null)
                    ->placeholder('–')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('payment.submitted_at')->label('Bukti masuk')->since()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('source')->label('Sumber')
                    ->formatStateUsing(fn (BookingSource $state): string => $state->label())->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('venue_id')->label('Venue')->relationship('venue', 'name')->searchable()->preload(),
                SelectFilter::make('source')->label('Sumber')
                    ->options(collect(BookingSource::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()),
                Filter::make('date')->label('Tanggal main')
                    ->schema([
                        DatePicker::make('from')->label('Main dari')->native(false),
                        DatePicker::make('until')->label('Main sampai')->native(false),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $query, $d) => $query->whereDate('date', '>=', $d))
                        ->when($data['until'] ?? null, fn (Builder $query, $d) => $query->whereDate('date', '<=', $d)))
                    ->indicateUsing(fn (array $data) => array_values(array_filter([
                        ($data['from'] ?? null) ? 'Main dari '.Carbon::parse($data['from'])->translatedFormat('d M Y') : null,
                        ($data['until'] ?? null) ? 'Main sampai '.Carbon::parse($data['until'])->translatedFormat('d M Y') : null,
                    ]))),
                SelectFilter::make('promo_code_id')->label('Kode promo')->relationship('promoCode', 'code'),
            ])
            ->filtersFormColumns(2)
            ->recordActions([
                VerificationActions::approve()->iconButton()->tooltip('Approve'),
                VerificationActions::reject()->iconButton()->tooltip('Tolak'),
                VerificationActions::refund()->iconButton()->tooltip('Tandai refund'),
                ViewAction::make()->iconButton()->tooltip('Detail'),
            ])
            ->emptyStateHeading('Tidak ada booking di sini')
            ->emptyStateDescription('Bukti transfer baru akan muncul di tab "Perlu verifikasi".');
    }
}
