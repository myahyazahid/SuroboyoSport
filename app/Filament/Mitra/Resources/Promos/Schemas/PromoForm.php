<?php

namespace App\Filament\Mitra\Resources\Promos\Schemas;

use App\Filament\Mitra\Resources\Courts\Schemas\CourtForm;
use App\Models\Court;
use App\Models\OperatingHour;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PromoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Promo')
                ->columns(2)
                ->schema([
                    TextInput::make('name')->label('Nama promo')->required()->maxLength(60)
                        ->placeholder('Contoh: Main siang hemat'),
                    TextInput::make('discount_percent')->label('Diskon')->suffix('%')->numeric()->integer()
                        ->required()->minValue(5)->maxValue(70)->default(20)
                        ->helperText('Dipotong dari harga sewa per jam. Ditanggung venue.'),
                    Toggle::make('is_active')->label('Aktif')->default(true)->columnSpanFull(),
                ]),
            Section::make('Kapan berlaku')
                ->columns(2)
                ->schema([
                    CheckboxList::make('days')->label('Hari')->options(OperatingHour::DAYS)
                        ->columns(4)->required()->columnSpanFull()
                        ->default([1, 2, 3, 4, 5])
                        ->bulkToggleable(),
                    Select::make('start_hour')->label('Dari jam')->options(CourtForm::hourOptions(0, 23))->required()->default(10),
                    Select::make('end_hour')->label('Sampai jam')->options(CourtForm::hourOptions(1, 24))->required()->default(15)
                        ->rule(fn (Get $get) => function (string $attribute, $value, $fail) use ($get): void {
                            if ((int) $value <= (int) $get('start_hour')) {
                                $fail('Jam selesai harus setelah jam mulai.');
                            }
                        }),
                    DatePicker::make('starts_on')->label('Mulai tanggal')->required()->default(today())->native(false)->displayFormat('d M Y'),
                    DatePicker::make('ends_on')->label('Sampai tanggal')->native(false)->displayFormat('d M Y')
                        ->afterOrEqual('starts_on')->helperText('Kosongkan kalau berlaku terus.'),
                ]),
            Section::make('Lapangan')
                ->schema([
                    CheckboxList::make('court_ids')->hiddenLabel()
                        ->options(fn () => Court::where('venue_id', auth()->user()?->venue_id)->orderBy('sort')->pluck('name', 'id')->all())
                        ->columns(3)
                        ->helperText('Kosongkan untuk semua lapangan.'),
                ]),
        ]);
    }
}
