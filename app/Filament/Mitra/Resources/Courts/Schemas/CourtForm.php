<?php

namespace App\Filament\Mitra\Resources\Courts\Schemas;

use App\Enums\Sport;
use App\Models\OperatingHour;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class CourtForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Data lapangan')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->label('Nama lapangan')->placeholder('Lapangan A')->required()->maxLength(100),
                        Select::make('sport')->label('Cabang olahraga')->options(Sport::options())->required()->native(false),
                        TextInput::make('surface')->label('Jenis lantai')->placeholder('Vinyl, rumput sintetis, ...'),
                        TextInput::make('base_price')
                            ->label('Harga dasar per jam')
                            ->helperText('Dipakai untuk jam yang tidak punya aturan harga khusus.')
                            ->numeric()->minValue(0)->step(1000)->prefix('Rp')->required(),
                        Toggle::make('is_indoor')->label('Indoor')->default(true),
                        Toggle::make('is_active')->label('Bisa dibooking')->default(true),
                    ]),

                Section::make('Jam buka')
                    ->description('Slot dibuat per jam. Contoh buka 08 tutup 23 berarti slot 08:00 sampai 22:00. Hapus hari yang tutup.')
                    ->schema([
                        Repeater::make('operatingHours')
                            ->hiddenLabel()
                            ->relationship()
                            ->columns(3)
                            ->default(collect(OperatingHour::DAYS)->keys()->map(fn (int $day) => [
                                'day_of_week' => $day, 'open_hour' => 8, 'close_hour' => 23,
                            ])->all())
                            ->orderColumn(false)
                            ->addActionLabel('Tambah hari')
                            ->schema([
                                Select::make('day_of_week')->label('Hari')->options(OperatingHour::DAYS)->required()
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems(),
                                Select::make('open_hour')->label('Buka')->options(self::hourOptions(0, 23))->required(),
                                Select::make('close_hour')->label('Tutup')->options(self::hourOptions(1, 24))->required()
                                    ->rule(fn (Get $get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                                        if ((int) $value <= (int) $get('open_hour')) {
                                            $fail('Jam tutup harus setelah jam buka.');
                                        }
                                    }),
                            ]),
                    ]),

                Section::make('Aturan harga')
                    ->description('Opsional. Contoh: off-peak Senin–Jumat 08–16 Rp80.000, peak 16–23 Rp120.000, akhir pekan Rp130.000.')
                    ->schema([
                        Repeater::make('priceRules')
                            ->hiddenLabel()
                            ->relationship()
                            ->columns(4)
                            ->defaultItems(0)
                            ->orderColumn(false)
                            ->addActionLabel('Tambah aturan harga')
                            ->schema([
                                TextInput::make('label')->label('Nama')->placeholder('Peak'),
                                Select::make('start_hour')->label('Dari jam')->options(self::hourOptions(0, 23))->required(),
                                Select::make('end_hour')->label('Sampai jam')->options(self::hourOptions(1, 24))->required()
                                    ->rule(fn (Get $get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                                        if ((int) $value <= (int) $get('start_hour')) {
                                            $fail('Jam selesai harus setelah jam mulai.');
                                        }
                                    }),
                                TextInput::make('price')->label('Harga per jam')->numeric()->minValue(0)->step(1000)->prefix('Rp')->required(),
                                CheckboxList::make('days')->label('Berlaku hari')->options(OperatingHour::DAYS)
                                    ->columns(7)->required()->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }

    /** @return array<int, string> */
    public static function hourOptions(int $from, int $to): array
    {
        return collect(range($from, $to))->mapWithKeys(fn (int $h) => [$h => sprintf('%02d:00', $h)])->all();
    }
}
