<?php

namespace App\Filament\Admin\Resources\Settlements;

use App\Filament\Admin\Resources\Settlements\Pages\ListSettlements;
use App\Filament\Admin\Resources\Settlements\Pages\ViewSettlement;
use App\Models\Booking;
use App\Models\Settlement;
use App\Services\SettlementService;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use InvalidArgumentException;

/** Settlement mingguan ke venue: dibuat otomatis tiap Senin, admin menandai sudah ditransfer. */
class SettlementResource extends Resource
{
    protected static ?string $model = Settlement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $navigationLabel = 'Settlement';

    protected static ?string $modelLabel = 'settlement';

    protected static ?string $pluralModelLabel = 'settlement';

    protected static ?int $navigationSort = 20;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Settlement::where('status', Settlement::PENDING)->where('net', '>', 0)->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Belum ditransfer ke venue';
    }

    public static function markTransferredAction(): Action
    {
        return Action::make('markTransferred')
            ->label('Tandai sudah ditransfer')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(fn (Settlement $record) => ! $record->isTransferred())
            ->modalHeading(fn (Settlement $record) => 'Transfer ke '.$record->venue->name)
            ->modalDescription(fn (Settlement $record) => 'Transfer '.Money::rupiah($record->net).' ke '
                .trim(($record->venue->bank_name ?? '').' '.($record->venue->bank_account_number ?? '').' a.n. '.($record->venue->bank_account_name ?? '-'))
                .', lalu unggah bukti transfernya. Venue akan melihat status ini dan menerima WA.')
            ->schema([
                FileUpload::make('proof_path')->label('Bukti transfer')->image()->required()
                    ->disk(Settlement::PROOF_DISK)->directory('settlement-proofs')->visibility('private')->maxSize(5120),
                TextInput::make('note')->label('Catatan (opsional)')->maxLength(200),
            ])
            ->modalSubmitActionLabel('Simpan')
            ->action(function (Settlement $record, array $data, SettlementService $service): void {
                try {
                    $service->markTransferred($record, auth()->user(), $data['proof_path'], $data['note'] ?? null);
                    Notification::make()->title('Settlement ditandai sudah ditransfer')->success()->send();
                } catch (InvalidArgumentException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('venue'))
            ->defaultSort('period_start', 'desc')
            ->columns([
                TextColumn::make('period_start')->label('Periode main')->sortable()->wrap()
                    ->formatStateUsing(fn (Settlement $record) => $record->periodLabel()),
                TextColumn::make('venue.name')->label('Venue')->searchable()
                    ->wrap()
                    ->description(fn (Settlement $record) => trim(($record->venue->bank_name ?? '').' '.($record->venue->bank_account_number ?? '')) ?: 'Rekening belum diisi'),
                TextColumn::make('gross')->label('Sewa')->formatStateUsing(fn ($state) => Money::rupiah($state))->wrap()
                    ->description(fn (Settlement $record) => $record->bookings_count.' booking · komisi '.Money::rupiah($record->commission)),
                TextColumn::make('net')->label('Transfer ke venue')->weight('bold')->formatStateUsing(fn ($state) => Money::rupiah($state)),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (Settlement $record) => $record->statusLabel())
                    ->color(fn (Settlement $record) => $record->isTransferred() ? 'success' : 'warning')
                    ->description(fn (Settlement $record) => $record->transferred_at?->format('d M Y H:i')),
            ])
            ->filters([
                SelectFilter::make('status')->options([Settlement::PENDING => 'Menunggu transfer', Settlement::TRANSFERRED => 'Sudah ditransfer']),
                SelectFilter::make('venue_id')->label('Venue')->relationship('venue', 'name')->searchable()->preload(),
            ])
            ->recordActions([
                self::markTransferredAction()->label('Tandai ditransfer')->button()->size('sm'),
                ViewAction::make()->iconButton(),
            ])
            ->emptyStateHeading('Belum ada settlement')
            ->emptyStateDescription('Settlement dibuat otomatis setiap Senin pukul 01.00 untuk periode Senin–Minggu sebelumnya.');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Ringkasan')->columns(4)->columnSpanFull()->schema([
                TextEntry::make('venue.name')->label('Venue'),
                TextEntry::make('period_start')->label('Periode main')->formatStateUsing(fn (Settlement $record) => $record->periodLabel()),
                TextEntry::make('net')->label('Transfer ke venue')->formatStateUsing(fn ($state) => Money::rupiah($state))->weight('bold')->size('lg'),
                TextEntry::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (Settlement $record) => $record->statusLabel())
                    ->color(fn (Settlement $record) => $record->isTransferred() ? 'success' : 'warning'),
                TextEntry::make('gross')->label('Sewa')->formatStateUsing(fn ($state) => Money::rupiah($state)),
                TextEntry::make('discount')->label('Promo jam sepi')->formatStateUsing(fn ($state) => '-'.Money::rupiah($state)),
                TextEntry::make('commission')->label('Komisi platform')->formatStateUsing(fn ($state) => '-'.Money::rupiah($state)),
                TextEntry::make('venue.bank_account_number')->label('Rekening venue')
                    ->formatStateUsing(fn (Settlement $record) => trim("{$record->venue->bank_name} {$record->venue->bank_account_number} a.n. {$record->venue->bank_account_name}"))
                    ->placeholder('Belum diisi')->copyable(),
                TextEntry::make('transferred_at')->label('Ditransfer')->dateTime('d M Y H:i')->placeholder('–')
                    ->helperText(fn (Settlement $record) => $record->transferrer?->name),
                TextEntry::make('note')->label('Catatan')->placeholder('–'),
                TextEntry::make('proof_path')->label('Bukti transfer')->placeholder('Belum ada')
                    ->formatStateUsing(fn () => 'Lihat bukti')->url(fn (Settlement $record) => $record->proofUrl(), shouldOpenInNewTab: true)->color('primary'),
            ]),
            Section::make('Booking')->columnSpanFull()->schema([
                RepeatableEntry::make('bookings')->hiddenLabel()->columns(5)->schema([
                    TextEntry::make('code')->label('Kode')->fontFamily('mono'),
                    TextEntry::make('date')->label('Main')->formatStateUsing(fn (Booking $record) => $record->day()->translatedFormat('D, d M').' '.$record->timeLabel()),
                    TextEntry::make('customer_name')->label('Pemesan'),
                    TextEntry::make('source')->label('Sumber')->formatStateUsing(fn ($state) => $state->label()),
                    TextEntry::make('venue_amount')->label('Untuk venue')->state(fn (Booking $record) => Money::rupiah($record->venueAmount())),
                ]),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSettlements::route('/'),
            'view' => ViewSettlement::route('/{record}'),
        ];
    }
}
