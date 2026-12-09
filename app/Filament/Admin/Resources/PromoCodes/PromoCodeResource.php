<?php

namespace App\Filament\Admin\Resources\PromoCodes;

use App\Enums\BookingStatus;
use App\Filament\Admin\Resources\PromoCodes\Pages\ManagePromoCodes;
use App\Models\PromoCode;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

/** Kode promo komunitas untuk program rujukan / komunitas olahraga. */
class PromoCodeResource extends Resource
{
    protected static ?string $model = PromoCode::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static ?string $navigationLabel = 'Kode promo';

    protected static ?string $modelLabel = 'kode promo';

    protected static ?string $pluralModelLabel = 'kode promo';

    protected static ?string $slug = 'kode-promo';

    protected static ?int $navigationSort = 30;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('code')->label('Kode')->required()->maxLength(30)
                ->unique(ignoreRecord: true)
                ->regex('/^[A-Za-z0-9]+$/')->validationMessages(['regex' => 'Hanya huruf dan angka, tanpa spasi.'])
                ->extraInputAttributes(['style' => 'text-transform: uppercase'])
                ->placeholder('FUTSALITS'),
            TextInput::make('description')->label('Untuk siapa')->maxLength(120)->placeholder('Komunitas futsal ITS'),
            ToggleButtons::make('discount_type')->label('Jenis potongan')->inline()->live()->required()
                ->options([PromoCode::FIXED => 'Rupiah', PromoCode::PERCENT => 'Persen'])->default(PromoCode::FIXED),
            TextInput::make('discount_value')->label('Besar potongan')->numeric()->integer()->required()->minValue(1)
                ->prefix(fn (Get $get) => $get('discount_type') === PromoCode::PERCENT ? null : 'Rp')
                ->suffix(fn (Get $get) => $get('discount_type') === PromoCode::PERCENT ? '%' : null)
                ->maxValue(fn (Get $get) => $get('discount_type') === PromoCode::PERCENT ? 100 : null),
            TextInput::make('max_discount')->label('Potongan maksimal')->numeric()->integer()->prefix('Rp')
                ->visible(fn (Get $get) => $get('discount_type') === PromoCode::PERCENT),
            TextInput::make('quota')->label('Kuota total')->numeric()->integer()->minValue(1)
                ->helperText('Kosongkan untuk tanpa batas. Booking yang kedaluwarsa/batal mengembalikan kuota.'),
            TextInput::make('per_phone_limit')->label('Batas per nomor WA')->numeric()->integer()->minValue(1)->maxValue(50)->default(1)->required(),
            DatePicker::make('starts_on')->label('Mulai')->required()->default(today())->native(false)->displayFormat('d M Y'),
            DatePicker::make('ends_on')->label('Sampai')->native(false)->displayFormat('d M Y')->afterOrEqual('starts_on')
                ->helperText('Kosongkan kalau berlaku terus.'),
            Toggle::make('is_active')->label('Aktif')->default(true),
            Toggle::make('is_public')->label('Tampilkan di halaman Promo pemain')
                ->helperText('Matikan untuk kode khusus komunitas yang dibagikan sendiri.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('activeBookings')
                ->withSum(['bookings as total_code_discount' => fn ($q) => $q->where('status', BookingStatus::Paid)], 'code_discount'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('code')->label('Kode')->fontFamily('mono')->weight('bold')->copyable()->searchable()
                    ->description(fn (PromoCode $record) => $record->description),
                TextColumn::make('discount_value')->label('Potongan')->badge()->color('warning')
                    ->state(fn (PromoCode $record) => $record->label()),
                TextColumn::make('active_bookings_count')->label('Terpakai')
                    ->state(fn (PromoCode $record) => $record->active_bookings_count.($record->quota ? ' / '.$record->quota : ''))
                    ->description(fn (PromoCode $record) => "maks {$record->per_phone_limit}x per nomor"),
                TextColumn::make('total_code_discount')->label('Biaya promo')
                    ->formatStateUsing(fn ($state) => Money::rupiah((int) $state))->placeholder('Rp0'),
                TextColumn::make('starts_on')->label('Berlaku')
                    ->state(fn (PromoCode $record) => $record->starts_on->translatedFormat('d M Y').' – '.($record->ends_on?->translatedFormat('d M Y') ?? 'seterusnya')),
                ToggleColumn::make('is_active')->label('Aktif'),
                ToggleColumn::make('is_public')->label('Publik'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading('Belum ada kode promo')
            ->emptyStateDescription('Buat kode untuk komunitas olahraga. Potongannya ditanggung platform, bagian venue tidak berkurang.');
    }

    public static function getPages(): array
    {
        return ['index' => ManagePromoCodes::route('/')];
    }
}
