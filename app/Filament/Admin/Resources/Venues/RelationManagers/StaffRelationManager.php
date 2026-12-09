<?php

namespace App\Filament\Admin\Resources\Venues\RelationManagers;

use App\Enums\UserRole;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Akun staf/pemilik venue. Staf login di /mitra dan hanya melihat data venue-nya sendiri.
 */
class StaffRelationManager extends RelationManager
{
    protected static string $relationship = 'staff';

    protected static ?string $title = 'Akun staf';

    protected static ?string $modelLabel = 'staf';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama')->required(),
            TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
            TextInput::make('password')
                ->label('Kata sandi')
                ->password()
                ->revealable()
                ->minLength(8)
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->helperText(fn (string $operation): ?string => $operation === 'edit' ? 'Kosongkan kalau tidak diganti.' : null),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')->label('Nama'),
                TextColumn::make('email'),
                TextColumn::make('created_at')->label('Dibuat')->since(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah staf')
                    ->mutateDataUsing(fn (array $data): array => [...$data, 'role' => UserRole::Partner]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
