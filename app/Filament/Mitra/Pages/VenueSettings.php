<?php

namespace App\Filament\Mitra\Pages;

use App\Models\Venue;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Profil venue yang bisa diubah staf: deskripsi, fasilitas, foto, WA. Data rekening hanya diubah admin.
 */
class VenueSettings extends Page
{
    protected string $view = 'filament.mitra.pages.venue-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Pengaturan venue';

    protected static ?string $title = 'Pengaturan venue';

    protected static ?int $navigationSort = 90;

    protected static bool $shouldRegisterNavigation = false;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return filled(auth()->user()?->venue_id);
    }

    public function venue(): Venue
    {
        return auth()->user()->venue;
    }

    public function mount(): void
    {
        $this->form->fill($this->venue()->only(['whatsapp', 'instagram', 'description', 'facilities', 'photo_path']));
    }

    public function form(Schema $schema): Schema
    {
        $venue = $this->venue();

        return $schema
            ->model($venue)
            ->statePath('data')
            ->components([
                Section::make('Link khusus venue')
                    ->description('Tempel di bio Instagram atau cetak jadi QR di meja kasir. Booking lewat link ini dihitung pelanggan lama, komisi 0%.')
                    ->schema([
                        TextEntry::make('referral')->hiddenLabel()->state($venue->referralUrl())->copyable()->fontFamily('mono'),
                    ]),
                Section::make('Profil')
                    ->columns(2)
                    ->schema([
                        TextInput::make('whatsapp')->label('No. WhatsApp venue')->tel(),
                        TextInput::make('instagram')->prefix('@'),
                        TagsInput::make('facilities')->label('Fasilitas')->columnSpanFull(),
                        Textarea::make('description')->label('Deskripsi')->rows(3)->columnSpanFull(),
                        FileUpload::make('photo_path')->label('Foto venue')->image()->disk('public')->directory('venues')
                            ->maxSize(2048)->columnSpanFull(),
                    ]),
                Section::make('Rekening settlement')
                    ->description('Hubungi admin Suroboyo Sport untuk mengubah rekening.')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('bank_name')->label('Bank')->state($venue->bank_name ?? '–'),
                        TextEntry::make('bank_account_number')->label('No. rekening')->state($venue->bank_account_number ?? '–'),
                        TextEntry::make('bank_account_name')->label('Atas nama')->state($venue->bank_account_name ?? '–'),
                    ]),
            ]);
    }

    public function save(): void
    {
        $this->venue()->update($this->form->getState());

        Notification::make()->title('Pengaturan venue disimpan')->success()->send();
    }
}
