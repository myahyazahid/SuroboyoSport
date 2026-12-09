<?php

namespace App\Filament\Admin\Resources\Venues\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class VenueForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Profil venue')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')->label('Nama venue')->required()->maxLength(255),
                        TextInput::make('slug')
                            ->label('Slug link venue')
                            ->helperText('Dipakai untuk link khusus venue. Kosongkan untuk dibuat otomatis dari nama.')
                            ->alphaDash()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        TextInput::make('address')->label('Alamat')->required()->columnSpanFull(),
                        TextInput::make('district')->label('Kecamatan'),
                        TextInput::make('whatsapp')->label('No. WhatsApp venue')->tel()->placeholder('0812xxxxxxx'),
                        TextInput::make('latitude')->numeric()->minValue(-90)->maxValue(90),
                        TextInput::make('longitude')->numeric()->minValue(-180)->maxValue(180),
                        TextInput::make('instagram')->prefix('@'),
                        TagsInput::make('facilities')->label('Fasilitas')->placeholder('Parkir, Musala, Kantin'),
                        Textarea::make('description')->label('Deskripsi')->rows(3)->columnSpanFull(),
                        FileUpload::make('photo_path')
                            ->label('Foto venue')
                            ->image()
                            ->disk('public')
                            ->directory('venues')
                            ->maxSize(2048)
                            ->columnSpanFull(),
                        Toggle::make('is_active')->label('Tampil di aplikasi pemain')->default(true),
                    ]),
                Section::make('Rekening settlement')
                    ->description('Tujuan transfer settlement mingguan.')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('bank_name')->label('Bank'),
                        TextInput::make('bank_account_number')->label('No. rekening'),
                        TextInput::make('bank_account_name')->label('Atas nama'),
                    ]),
            ]);
    }
}
