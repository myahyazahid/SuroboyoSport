<?php

namespace App\Filament\Mitra\Resources\Bookings;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Filament\Mitra\Resources\Bookings\Pages\ListBookings;
use App\Models\Booking;
use App\Services\VenueBookingService;
use App\Support\Money;
use App\Support\Phone;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

/** Menu "Booking": semua booking venue (online & offline), bisa difilter dan ditandai datang. */
class BookingResource extends Resource
{
    protected static ?string $model = Booking::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?string $navigationLabel = 'Booking';

    protected static ?string $modelLabel = 'booking';

    protected static ?string $pluralModelLabel = 'booking';

    protected static ?int $navigationSort = 20;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('venue_id', auth()->user()?->venue_id)
            ->where('status', '!=', BookingStatus::Blocked);
    }

    public static function canAccess(): bool
    {
        return filled(auth()->user()?->venue_id);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('court'))
            ->defaultSort(fn (Builder $query) => $query->orderBy('date')->orderBy('start_hour'))
            ->columns([
                TextColumn::make('date')->label('Jadwal')->sortable()
                    ->formatStateUsing(fn (Booking $record) => $record->day()->translatedFormat('D, d M'))
                    ->description(fn (Booking $record) => $record->timeLabel()),
                TextColumn::make('court.name')->label('Lapangan'),
                TextColumn::make('customer_name')->label('Pemesan')->searchable(['customer_name', 'code', 'customer_phone'])
                    ->description(fn (Booking $record) => $record->customer_phone ? Phone::display($record->customer_phone) : null),
                TextColumn::make('code')->label('Kode')->fontFamily('mono')->copyable(),
                TextColumn::make('source')->label('Sumber')->badge()->color('gray')
                    ->formatStateUsing(fn (BookingSource $state) => $state->label()),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (BookingStatus $state) => $state->label())
                    ->color(fn (BookingStatus $state) => match ($state) {
                        BookingStatus::Paid => 'success',
                        BookingStatus::AwaitingPayment, BookingStatus::AwaitingVerification => 'warning',
                        BookingStatus::Rejected => 'danger',
                        default => 'gray',
                    }),
                IconColumn::make('checked_in_at')->label('Datang')->boolean()
                    ->state(fn (Booking $record) => $record->checked_in_at !== null)
                    ->tooltip(fn (Booking $record) => $record->checked_in_at?->format('H:i')),
                TextColumn::make('venue_amount')->label('Untuk venue')
                    ->state(fn (Booking $record) => $record->source === BookingSource::Offline
                        ? 'Bayar di tempat'
                        : Money::rupiah($record->court_price - $record->discount - $record->commission))
                    ->description(fn (Booking $record) => $record->discount ? 'Promo -'.Money::rupiah($record->discount) : null),
            ])
            ->filters([
                Filter::make('date')
                    ->schema([
                        DatePicker::make('from')->label('Dari tanggal')->default(today())->native(false),
                        DatePicker::make('until')->label('Sampai tanggal')->native(false),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('date', '>=', $d))
                        ->when($data['until'] ?? null, fn (Builder $q, $d) => $q->whereDate('date', '<=', $d)))
                    ->indicateUsing(fn (array $data) => array_filter([
                        ($data['from'] ?? null) ? 'Dari '.Carbon::parse($data['from'])->translatedFormat('d M') : null,
                        ($data['until'] ?? null) ? 'Sampai '.Carbon::parse($data['until'])->translatedFormat('d M') : null,
                    ])),
                SelectFilter::make('status')->label('Status')
                    ->options(collect(BookingStatus::options())->except(BookingStatus::Blocked->value)->all())
                    ->default(BookingStatus::Paid->value),
                SelectFilter::make('source')->label('Sumber')->options(collect(BookingSource::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()),
            ])
            ->recordActions([
                Action::make('checkIn')->label('Tandai datang')->icon('heroicon-o-check-badge')->color('success')
                    ->button()->size('sm')
                    ->visible(fn (Booking $record) => $record->canCheckIn())
                    ->action(function (Booking $record, VenueBookingService $service): void {
                        try {
                            $service->checkIn(auth()->user(), $record);
                            Notification::make()->title("{$record->customer_name} sudah datang")->success()->send();
                        } catch (InvalidArgumentException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
            ])
            ->emptyStateHeading('Belum ada booking')
            ->emptyStateDescription('Booking dari aplikasi dan booking offline dari papan jadwal muncul di sini.');
    }

    public static function getPages(): array
    {
        return ['index' => ListBookings::route('/')];
    }
}
