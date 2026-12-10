<?php

namespace App\Filament\Shared\Tournaments;

use App\Enums\ParticipantType;
use App\Enums\Sport;
use App\Enums\TournamentFormat;
use App\Filament\Mitra\Resources\Courts\Schemas\CourtForm;
use App\Models\Court;
use App\Models\Venue;
use Closure;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

/**
 * Form turnamen yang sama untuk penyelenggara (EO) dan mitra venue.
 * EO memilih venue mitra; mitra otomatis memakai venue-nya sendiri.
 */
class TournamentForm
{
    public static function configure(Schema $schema, bool $choosesVenue): Schema
    {
        return $schema->components([
            Section::make('Info turnamen')
                ->columns(2)
                ->schema([
                    TextInput::make('title')->label('Nama turnamen')->required()->maxLength(80)
                        ->placeholder('Contoh: Suroboyo Futsal Cup 2027')->columnSpanFull(),
                    Select::make('sport')->label('Cabang olahraga')->options(Sport::options())->required()->live()
                        ->afterStateUpdated(fn (Set $set) => $set('court_ids', [])),
                    FileUpload::make('poster_path')->label('Poster')->image()->disk('public')->directory('tournaments')
                        ->maxSize(2048)->helperText('Rasio 4:5 atau 1:1, maks. 2 MB.'),
                    Textarea::make('description')->label('Deskripsi')->rows(3)->maxLength(2000)->columnSpanFull(),
                    Textarea::make('prize')->label('Hadiah')->rows(3)->maxLength(1000)
                        ->placeholder("Juara 1: Rp3.000.000 + trofi\nJuara 2: Rp1.500.000"),
                    Textarea::make('rules')->label('Aturan singkat')->rows(3)->maxLength(3000)
                        ->placeholder("Durasi 2 x 15 menit\nWajib seragam sama"),
                ]),

            Section::make('Peserta & format')
                ->columns(2)
                ->schema([
                    ToggleButtons::make('participant_type')->label('Jenis peserta')->options(ParticipantType::options())
                        ->inline()->required()->live()->default(ParticipantType::Team->value)->columnSpanFull(),
                    TextInput::make('min_members')->label('Pemain per tim, minimal')->numeric()->integer()
                        ->minValue(1)->maxValue(30)->default(5)->required()
                        ->visible(fn (Get $get) => self::isTeam($get)),
                    TextInput::make('max_members')->label('Pemain per tim, maksimal')->numeric()->integer()
                        ->minValue(1)->maxValue(30)->default(10)->required()
                        ->gte('min_members')
                        ->visible(fn (Get $get) => self::isTeam($get)),
                    TextInput::make('max_participants')->label('Kuota peserta')->numeric()->integer()
                        ->minValue(2)->maxValue(256)->default(16)->required()
                        ->suffix(fn (Get $get) => ParticipantType::tryFrom((string) self::value($get('participant_type')))?->unit()),
                    Select::make('format')->label('Format pertandingan')->options(TournamentFormat::options())
                        ->required()->live()->default(TournamentFormat::Knockout->value)
                        ->helperText(fn (Get $get) => TournamentFormat::tryFrom((string) self::value($get('format')))?->description()),
                    TextInput::make('format_settings.group_count')->label('Jumlah grup')->numeric()->integer()
                        ->minValue(2)->maxValue(16)->default(4)->required()
                        ->visible(fn (Get $get) => self::value($get('format')) === TournamentFormat::GroupKnockout->value),
                    TextInput::make('format_settings.advance_per_group')->label('Lolos per grup')->numeric()->integer()
                        ->minValue(1)->maxValue(4)->default(2)->required()
                        ->visible(fn (Get $get) => self::value($get('format')) === TournamentFormat::GroupKnockout->value),
                    Toggle::make('format_settings.third_place')->label('Ada perebutan juara 3')
                        ->visible(fn (Get $get) => self::value($get('format')) !== TournamentFormat::RoundRobin->value),
                    Toggle::make('manual_approval')->label('Peserta disetujui manual')
                        ->helperText('Kalau mati, peserta otomatis masuk setelah pembayaran lunas.'),
                ]),

            Section::make('Biaya & pendaftaran')
                ->columns(2)
                ->schema([
                    TextInput::make('entry_fee')->label('Biaya pendaftaran')->prefix('Rp')->numeric()->integer()
                        ->minValue(0)->maxValue(50_000_000)->required()->default(0)
                        ->helperText(fn (Get $get) => 'Per '.(ParticipantType::tryFrom((string) self::value($get('participant_type')))?->unit() ?? 'peserta')
                            .'. Komisi platform '.config('tournament.commission_percent').'% dipotong saat pencairan.'),
                    DatePicker::make('registration_closes_on')->label('Pendaftaran ditutup')->required()
                        ->native(false)->displayFormat('d M Y')->minDate(today())
                        ->helperText('Harus sebelum hari pertama turnamen.'),
                ]),

            Section::make('Tempat & jadwal')
                ->description($choosesVenue
                    ? 'Venue akan diminta persetujuan dan memasang harga sewa lapangan. Setelah setuju, lapangan langsung ditutup di jadwal venue.'
                    : 'Lapangan langsung ditutup di Jadwal begitu turnamen diajukan.')
                ->schema(array_values(array_filter([
                    $choosesVenue
                        ? Select::make('venue_id')->label('Venue')->required()->live()->searchable()
                            ->options(fn (Get $get) => self::venueOptions(self::value($get('sport'))))
                            ->afterStateUpdated(fn (Set $set) => $set('court_ids', []))
                            ->helperText(fn (Get $get) => blank($get('sport')) ? 'Pilih cabang olahraga dulu.' : null)
                        : null,
                    CheckboxList::make('court_ids')->label('Lapangan yang dipakai')->required()->columns(3)
                        ->options(fn (Get $get) => self::courtOptions(
                            $choosesVenue ? (int) $get('venue_id') : (int) auth()->user()?->venue_id,
                            self::value($get('sport')),
                        ))
                        ->helperText('Hanya lapangan aktif untuk cabang yang dipilih.'),
                    Repeater::make('schedule')->label('Hari & jam pemakaian')
                        ->schema([
                            DatePicker::make('date')->label('Tanggal')->required()->native(false)->displayFormat('D, d M Y')
                                ->minDate(today()->addDays((int) config('tournament.min_days_ahead'))),
                            Select::make('start_hour')->label('Dari jam')->options(CourtForm::hourOptions(0, 23))->required()->default(8),
                            Select::make('end_hour')->label('Sampai jam')->options(CourtForm::hourOptions(1, 24))->required()->default(17)
                                ->rule(fn (Get $get) => function (string $attribute, $value, Closure $fail) use ($get): void {
                                    if ((int) $value <= (int) $get('start_hour')) {
                                        $fail('Jam selesai harus setelah jam mulai.');
                                    }
                                }),
                        ])
                        ->columns(3)->minItems(1)->maxItems(14)->defaultItems(1)
                        ->addActionLabel('Tambah hari')
                        ->reorderable(false),
                ]))),
        ]);
    }

    /**
     * Rapikan data form sebelum disimpan: jumlah anggota mengikuti jenis peserta,
     * pengaturan format yang tidak dipakai dibuang.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalize(array $data): array
    {
        $type = ParticipantType::tryFrom((string) self::value($data['participant_type'] ?? null));
        if ($type === ParticipantType::Pair) {
            $data['min_members'] = $data['max_members'] = 2;
        } elseif ($type === ParticipantType::Single) {
            $data['min_members'] = $data['max_members'] = 1;
        }

        $format = TournamentFormat::tryFrom((string) self::value($data['format'] ?? null));
        $settings = $data['format_settings'] ?? [];
        $data['format_settings'] = match ($format) {
            TournamentFormat::GroupKnockout => [
                'group_count' => (int) ($settings['group_count'] ?? 2),
                'advance_per_group' => (int) ($settings['advance_per_group'] ?? 2),
                'third_place' => (bool) ($settings['third_place'] ?? false),
            ],
            TournamentFormat::Knockout => ['third_place' => (bool) ($settings['third_place'] ?? false)],
            default => [],
        };

        $data['court_ids'] = array_values(array_map('intval', $data['court_ids'] ?? []));
        $data['schedule'] = array_values(array_map(fn (array $row) => [
            'date' => $row['date'],
            'start_hour' => (int) $row['start_hour'],
            'end_hour' => (int) $row['end_hour'],
        ], $data['schedule'] ?? []));

        return $data;
    }

    /** @return array<int, string> */
    public static function venueOptions(?string $sport): array
    {
        if (blank($sport)) {
            return [];
        }

        return Venue::where('is_active', true)
            ->whereHas('courts', fn ($q) => $q->where('is_active', true)->where('sport', $sport))
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Venue $v) => [$v->id => $v->district ? "{$v->name} · {$v->district}" : $v->name])
            ->all();
    }

    /** @return array<int, string> */
    public static function courtOptions(int $venueId, ?string $sport): array
    {
        if (! $venueId || blank($sport)) {
            return [];
        }

        return Court::where('venue_id', $venueId)->where('is_active', true)->where('sport', $sport)
            ->orderBy('sort')->orderBy('id')->pluck('name', 'id')->all();
    }

    private static function isTeam(Get $get): bool
    {
        return self::value($get('participant_type')) === ParticipantType::Team->value;
    }

    /** State bisa berupa enum (saat edit) atau string (saat diisi). */
    private static function value(mixed $state): ?string
    {
        return $state instanceof \BackedEnum ? (string) $state->value : (filled($state) ? (string) $state : null);
    }
}
