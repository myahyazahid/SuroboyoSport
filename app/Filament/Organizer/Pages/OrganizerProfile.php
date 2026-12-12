<?php

namespace App\Filament\Organizer\Pages;

use App\Models\Organizer;
use App\Support\Phone;
use BackedEnum;
use Closure;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Profil komunitas / EO. Rekening pencairan bisa diisi sendiri sebelum terverifikasi;
 * setelah terverifikasi hanya admin yang bisa mengubahnya.
 */
class OrganizerProfile extends Page
{
    protected string $view = 'filament.organizer.pages.organizer-profile';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $title = 'Profil penyelenggara';

    protected static ?string $slug = 'profil';

    protected static bool $shouldRegisterNavigation = false;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->organizer !== null;
    }

    public function organizer(): Organizer
    {
        return auth()->user()->organizer;
    }

    public function mount(): void
    {
        $data = $this->organizer()->only(['name', 'phone', 'instagram', 'description', 'bank_name', 'bank_account_number', 'bank_account_name']);
        $data['phone'] = $data['phone'] ? '0'.substr($data['phone'], 2) : null;
        $this->form->fill($data);
    }

    public function form(Schema $schema): Schema
    {
        $organizer = $this->organizer();
        $bankLocked = $organizer->isVerified();

        return $schema
            ->statePath('data')
            ->components([
                Section::make('Status')
                    ->schema([
                        TextEntry::make('status')->hiddenLabel()->badge()
                            ->state($organizer->status->label())->color($organizer->status->color()),
                    ]),
                Section::make('Komunitas / EO')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->label('Nama komunitas / EO')->required()->maxLength(80),
                        TextInput::make('phone')->label('Nomor WhatsApp')->tel()->required()
                            ->rule(fn () => function (string $attribute, $value, Closure $fail): void {
                                if (! Phone::normalize($value)) {
                                    $fail('Nomor WhatsApp tidak valid.');
                                }
                            }),
                        TextInput::make('instagram')->prefix('@')->maxLength(60),
                        Textarea::make('description')->label('Tentang komunitas')->rows(3)->maxLength(500)->columnSpanFull(),
                    ]),
                Section::make('Rekening pencairan')
                    ->description($bankLocked
                        ? 'Hubungi admin Suroboyo Sport untuk mengubah rekening.'
                        : 'Uang pendaftaran (setelah dipotong sewa lapangan dan komisi) dikirim ke rekening ini setelah turnamen selesai.')
                    ->columns(3)
                    ->schema([
                        TextInput::make('bank_name')->label('Bank')->maxLength(40)->disabled($bankLocked)->placeholder('BCA'),
                        TextInput::make('bank_account_number')->label('No. rekening')->maxLength(40)->disabled($bankLocked),
                        TextInput::make('bank_account_name')->label('Atas nama')->maxLength(80)->disabled($bankLocked),
                    ]),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $data['phone'] = Phone::normalize($data['phone']);
        $data['instagram'] = ltrim((string) ($data['instagram'] ?? ''), '@') ?: null;

        if ($this->organizer()->isVerified()) {
            unset($data['bank_name'], $data['bank_account_number'], $data['bank_account_name']);
        }

        $this->organizer()->update($data);
        Notification::make()->title('Profil disimpan')->success()->send();
    }
}
