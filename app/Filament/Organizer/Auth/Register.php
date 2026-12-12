<?php

namespace App\Filament\Organizer\Auth;

use App\Enums\OrganizerStatus;
use App\Enums\UserRole;
use App\Models\Organizer;
use App\Models\User;
use App\Support\Phone;
use App\Support\TournamentNotifier;
use Closure;
use Filament\Auth\Pages\Register as BaseRegister;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use SensitiveParameter;

/**
 * Pendaftaran komunitas / EO penyelenggara turnamen. Akun langsung bisa masuk,
 * tapi baru bisa mengajukan turnamen setelah diverifikasi admin.
 */
class Register extends BaseRegister
{
    public function getHeading(): string|Htmlable|null
    {
        return 'Daftar sebagai penyelenggara';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Untuk komunitas atau EO yang ingin membuat turnamen di venue mitra Suroboyo Sport.';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Komunitas / EO')
                ->schema([
                    TextInput::make('organizer_name')->label('Nama komunitas / EO')->required()->maxLength(80),
                    TextInput::make('organizer_phone')->label('Nomor WhatsApp')->tel()->required()
                        ->placeholder('0812xxxxxxx')
                        ->rule(fn () => function (string $attribute, $value, Closure $fail): void {
                            if (! Phone::normalize($value)) {
                                $fail('Nomor WhatsApp tidak valid.');
                            }
                        }),
                    TextInput::make('organizer_instagram')->label('Instagram (opsional)')->prefix('@')->maxLength(60),
                    Textarea::make('organizer_description')->label('Ceritakan singkat komunitasmu')->rows(2)->maxLength(500)
                        ->placeholder('Contoh: komunitas futsal karyawan Rungkut, sudah 3x bikin turnamen antar kantor.'),
                ]),
            Section::make('Akun masuk')
                ->schema([
                    $this->getNameFormComponent()->label('Nama penanggung jawab'),
                    $this->getEmailFormComponent(),
                    $this->getPasswordFormComponent(),
                    $this->getPasswordConfirmationFormComponent(),
                ]),
        ]);
    }

    /** @param array<string, mixed> $data */
    protected function handleRegistration(#[SensitiveParameter] array $data): Model
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => UserRole::Organizer,
        ]);

        $organizer = Organizer::create([
            'user_id' => $user->id,
            'name' => $data['organizer_name'],
            'phone' => Phone::normalize($data['organizer_phone']),
            'instagram' => ltrim((string) ($data['organizer_instagram'] ?? ''), '@') ?: null,
            'description' => $data['organizer_description'] ?? null,
            'status' => OrganizerStatus::Pending,
        ]);

        app(TournamentNotifier::class)->organizerRegistered($organizer);

        return $user;
    }
}
