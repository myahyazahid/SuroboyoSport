<?php

namespace App\Filament\Admin\Resources\Organizers;

use App\Enums\OrganizerStatus;
use App\Filament\Admin\Resources\Organizers\Pages\EditOrganizer;
use App\Filament\Admin\Resources\Organizers\Pages\ListOrganizers;
use App\Filament\Admin\Resources\Organizers\Pages\ViewOrganizer;
use App\Models\Organizer;
use App\Services\TournamentService;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Komunitas / EO penyelenggara turnamen: admin memverifikasi sebelum mereka bisa mengajukan turnamen. */
class OrganizerResource extends Resource
{
    protected static ?string $model = Organizer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Turnamen';

    protected static ?string $navigationLabel = 'Penyelenggara';

    protected static ?string $modelLabel = 'penyelenggara';

    protected static ?string $pluralModelLabel = 'penyelenggara';

    protected static ?string $slug = 'penyelenggara';

    protected static ?int $navigationSort = 51;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Komunitas / EO')->columns(2)->schema([
                TextInput::make('name')->label('Nama')->required()->maxLength(80),
                TextInput::make('phone')->label('WhatsApp (62…)')->required()->maxLength(20),
                TextInput::make('instagram')->prefix('@')->maxLength(60),
                Textarea::make('description')->label('Tentang')->rows(2)->columnSpanFull(),
            ]),
            Section::make('Rekening pencairan')->columns(3)->schema([
                TextInput::make('bank_name')->label('Bank')->maxLength(40),
                TextInput::make('bank_account_number')->label('No. rekening')->maxLength(40),
                TextInput::make('bank_account_name')->label('Atas nama')->maxLength(80),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Komunitas / EO')->columns(['default' => 1, 'md' => 3])->columnSpanFull()->schema([
                TextEntry::make('name')->label('Nama')->weight('bold'),
                TextEntry::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (OrganizerStatus $state) => $state->label())
                    ->color(fn (OrganizerStatus $state) => $state->color()),
                TextEntry::make('rejection_note')->label('Alasan ditolak')->color('danger')
                    ->visible(fn (Organizer $record) => $record->status === OrganizerStatus::Rejected),
                TextEntry::make('phone')->label('WhatsApp')->formatStateUsing(fn ($state) => Phone::display($state))
                    ->url(fn (Organizer $record) => "https://wa.me/{$record->phone}", shouldOpenInNewTab: true),
                TextEntry::make('instagram')->label('Instagram')->prefix('@')->placeholder('-')
                    ->url(fn (Organizer $record) => $record->instagram ? "https://instagram.com/{$record->instagram}" : null, shouldOpenInNewTab: true),
                TextEntry::make('user.email')->label('Email akun')->copyable(),
                TextEntry::make('user.name')->label('Penanggung jawab'),
                TextEntry::make('created_at')->label('Mendaftar')->dateTime('d M Y H:i'),
                TextEntry::make('tournaments_count')->label('Turnamen')->state(fn (Organizer $record) => $record->tournaments()->count()),
                TextEntry::make('description')->label('Tentang')->placeholder('-')->columnSpanFull(),
            ]),
            Section::make('Rekening pencairan')->columns(['default' => 1, 'md' => 3])->columnSpanFull()->schema([
                TextEntry::make('bank_name')->label('Bank')->placeholder('Belum diisi'),
                TextEntry::make('bank_account_number')->label('No. rekening')->placeholder('-')->fontFamily('mono'),
                TextEntry::make('bank_account_name')->label('Atas nama')->placeholder('-'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('user')->withCount('tournaments'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('name')->label('Penyelenggara')->searchable()->weight('semibold')
                    ->description(fn (Organizer $record) => $record->user?->email),
                TextColumn::make('phone')->label('WhatsApp')->formatStateUsing(fn ($state) => Phone::display($state)),
                TextColumn::make('tournaments_count')->label('Turnamen'),
                TextColumn::make('created_at')->label('Mendaftar')->date('d M Y')->sortable(),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (OrganizerStatus $state) => $state->label())
                    ->color(fn (OrganizerStatus $state) => $state->color()),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(OrganizerStatus::options()),
            ])
            ->recordActions([ViewAction::make(), self::verifyAction(), EditAction::make()])
            ->emptyStateHeading('Belum ada penyelenggara')
            ->emptyStateDescription('Komunitas / EO mendaftar sendiri di halaman /penyelenggara/register.');
    }

    public static function verifyAction(): Action
    {
        return Action::make('verify')
            ->label('Verifikasi')
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->visible(fn (Organizer $record) => $record->status !== OrganizerStatus::Verified)
            ->requiresConfirmation()
            ->modalHeading(fn (Organizer $record) => "Verifikasi {$record->name}?")
            ->modalDescription('Pastikan komunitas ini nyata (cek WhatsApp / Instagram). Setelah terverifikasi mereka bisa mengajukan turnamen.')
            ->modalSubmitActionLabel('Ya, verifikasi')
            ->action(function (Organizer $record, TournamentService $service): void {
                $service->verifyOrganizer(auth()->user(), $record);
                Notification::make()->title("{$record->name} terverifikasi")->success()->send();
            });
    }

    public static function rejectAction(): Action
    {
        return Action::make('rejectOrganizer')
            ->label('Tolak')
            ->icon('heroicon-o-x-mark')
            ->color('danger')
            ->visible(fn (Organizer $record) => $record->status === OrganizerStatus::Pending)
            ->schema([
                Textarea::make('reason')->label('Alasan')->required()->rows(2)->maxLength(250)
                    ->placeholder('Contoh: nomor WhatsApp tidak bisa dihubungi.'),
            ])
            ->action(function (Organizer $record, array $data, TournamentService $service): void {
                $service->rejectOrganizer(auth()->user(), $record, $data['reason']);
                Notification::make()->title("{$record->name} ditolak")->success()->send();
            });
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Organizer::where('status', OrganizerStatus::Pending)->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Menunggu verifikasi';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrganizers::route('/'),
            'view' => ViewOrganizer::route('/{record}'),
            'edit' => EditOrganizer::route('/{record}/ubah'),
        ];
    }
}
