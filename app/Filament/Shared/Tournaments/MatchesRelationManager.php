<?php

namespace App\Filament\Shared\Tournaments;

use App\Enums\MatchStatus;
use App\Enums\TournamentFormat;
use App\Enums\TournamentStatus;
use App\Exceptions\TournamentException;
use App\Models\Court;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Services\TournamentBracketService;
use App\Support\CsvExport;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Tab "Bagan & skor" di halaman detail turnamen: buat bagan, atur jadwal, input skor, selesaikan turnamen. */
class MatchesRelationManager extends RelationManager
{
    protected static string $relationship = 'matches';

    protected static ?string $title = 'Bagan & skor';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof Tournament && in_array($ownerRecord->status, [
            TournamentStatus::Open, TournamentStatus::RegistrationClosed, TournamentStatus::Ongoing, TournamentStatus::Finished,
        ], true);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    private function tournament(): Tournament
    {
        /** @var Tournament $t */
        $t = $this->getOwnerRecord();

        return $t->refresh();
    }

    private function running(): bool
    {
        return in_array($this->tournament()->status, [TournamentStatus::RegistrationClosed, TournamentStatus::Ongoing], true);
    }

    public function table(Table $table): Table
    {
        $t = $this->tournament();
        $rounds = app(TournamentBracketService::class)->knockoutRounds($t);

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['home', 'away', 'court']))
            ->defaultSort(fn ($query) => $query->orderByRaw("case when stage = 'knockout' then 1 else 0 end")
                ->orderBy('round')->orderByDesc('is_third_place')->orderBy('group_label')->orderBy('position'))
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(50)
            ->groups([
                Group::make('round_key')->label('Babak')
                    ->getKeyFromRecordUsing(fn (TournamentMatch $m) => $m->stage.'-'.$m->round.($m->is_third_place ? '-3' : ''))
                    ->getTitleFromRecordUsing(fn (TournamentMatch $m) => $m->stage === TournamentMatch::STAGE_GROUP
                        ? "Fase grup · Putaran {$m->round}"
                        : $m->roundLabel($rounds))
                    ->orderQueryUsing(fn ($query) => $query)
                    ->collapsible(),
            ])
            ->defaultGroup('round_key')
            ->columns([
                TextColumn::make('group_label')->label('Grup')->formatStateUsing(fn ($state) => "Grup {$state}")->placeholder('-')
                    ->visible($t->format === TournamentFormat::GroupKnockout),
                TextColumn::make('home_registration_id')->label('Kandang')->weight('semibold')
                    ->formatStateUsing(fn ($state, TournamentMatch $m) => $m->sideName('home'))
                    ->default('-')
                    ->color(fn (TournamentMatch $m) => $m->winner_registration_id && $m->winner_registration_id === $m->home_registration_id ? 'success' : null),
                TextColumn::make('score')->label('Skor')->alignCenter()->badge()
                    ->state(fn (TournamentMatch $m) => $m->scoreLabel() ?? ($m->status === MatchStatus::Bye ? 'bye' : 'vs'))
                    ->color(fn (TournamentMatch $m) => $m->status->color()),
                TextColumn::make('away_registration_id')->label('Tandang')->weight('semibold')
                    ->formatStateUsing(fn ($state, TournamentMatch $m) => $m->sideName('away'))
                    ->default('-')
                    ->color(fn (TournamentMatch $m) => $m->winner_registration_id && $m->winner_registration_id === $m->away_registration_id ? 'success' : null),
                TextColumn::make('scheduled_at')->label('Jadwal')
                    ->state(fn (TournamentMatch $m) => $m->scheduleLabel())
                    ->placeholder('Belum dijadwalkan'),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(collect(MatchStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()),
            ])
            ->headerActions($this->headerActions())
            ->recordActions([
                Action::make('score')->label(fn (TournamentMatch $m) => $m->status === MatchStatus::Finished ? 'Ubah skor' : 'Input skor')
                    ->icon('heroicon-o-pencil-square')
                    ->visible(fn (TournamentMatch $m) => $this->running() && $m->isPlayable())
                    ->modalHeading(fn (TournamentMatch $m) => $m->sideName('home').' vs '.$m->sideName('away'))
                    ->modalWidth('md')
                    ->fillForm(fn (TournamentMatch $m) => ['home_score' => $m->home_score, 'away_score' => $m->away_score, 'winner' => $m->winner_registration_id])
                    ->schema(fn (TournamentMatch $m) => [
                        Grid::make(2)->schema([
                            TextInput::make('home_score')->label($m->sideName('home'))->numeric()->integer()->minValue(0)->maxValue(999)->required()->live(),
                            TextInput::make('away_score')->label($m->sideName('away'))->numeric()->integer()->minValue(0)->maxValue(999)->required()->live(),
                        ]),
                        Radio::make('winner')->label('Skor imbang. Siapa yang lolos?')
                            ->helperText('Mis. dari adu penalti atau rubber set.')
                            ->options([$m->home_registration_id => $m->sideName('home'), $m->away_registration_id => $m->sideName('away')])
                            ->visible(fn (Get $get) => $m->isKnockout() && filled($get('home_score')) && (string) $get('home_score') === (string) $get('away_score'))
                            ->required(),
                    ])
                    ->action(fn (TournamentMatch $m, array $data) => $this->run(
                        fn (TournamentBracketService $s) => $s->recordScore(auth()->user(), $m, (int) $data['home_score'], (int) $data['away_score'], isset($data['winner']) ? (int) $data['winner'] : null),
                        'Skor disimpan',
                    )),
                ActionGroup::make([
                    Action::make('schedule')->label('Atur jadwal')->icon('heroicon-o-clock')
                        ->visible(fn (TournamentMatch $m) => $m->status === MatchStatus::Pending && $t->status !== TournamentStatus::Finished)
                        ->modalWidth('md')
                        ->fillForm(fn (TournamentMatch $m) => ['court_id' => $m->court_id, 'scheduled_at' => $m->scheduled_at?->format('Y-m-d H:i')])
                        ->schema([
                            Select::make('court_id')->label('Lapangan')
                                ->options(fn () => Court::whereIn('id', $t->court_ids ?? [])->orderBy('name')->pluck('name', 'id')),
                            DateTimePicker::make('scheduled_at')->label('Waktu main')->seconds(false)->native(false)
                                ->helperText('Jadwal turnamen: '.$t->scheduleLabel()),
                        ])
                        ->action(fn (TournamentMatch $m, array $data) => $this->run(
                            fn (TournamentBracketService $s) => $s->schedule(auth()->user(), $m, $data['court_id'] ? (int) $data['court_id'] : null, $data['scheduled_at'] ?: null),
                            'Jadwal disimpan',
                        )),
                    Action::make('clear')->label('Hapus skor')->icon('heroicon-o-arrow-uturn-left')->color('danger')
                        ->visible(fn (TournamentMatch $m) => $this->running() && $m->status === MatchStatus::Finished)
                        ->requiresConfirmation()
                        ->action(fn (TournamentMatch $m) => $this->run(fn (TournamentBracketService $s) => $s->clearScore(auth()->user(), $m), 'Skor dihapus')),
                ]),
            ])
            ->emptyStateHeading(match (true) {
                $t->status === TournamentStatus::Open => 'Pendaftaran masih dibuka',
                default => 'Bagan belum dibuat',
            })
            ->emptyStateDescription(match (true) {
                $t->status === TournamentStatus::Open => 'Bagan bisa dibuat setelah pendaftaran ditutup ('.$t->registration_closes_on->translatedFormat('j M Y').'). Tutup lebih awal kalau kuota sudah cukup.',
                default => 'Peserta diundi acak sesuai format '.$t->formatLabel().'.',
            });
    }

    /** @return list<Action> */
    private function headerActions(): array
    {
        return [
            Action::make('closeRegistration')->label('Tutup pendaftaran')->icon('heroicon-o-lock-closed')->color('gray')
                ->visible(fn () => $this->tournament()->status === TournamentStatus::Open)
                ->requiresConfirmation()
                ->modalDescription('Pendaftar yang belum membayar akan dibatalkan. Setelah ini kamu bisa membuat bagan.')
                ->action(fn () => $this->run(fn (TournamentBracketService $s) => $s->closeRegistration(auth()->user(), $this->tournament()), 'Pendaftaran ditutup')),
            Action::make('generate')->label(fn () => $this->tournament()->hasBracket() ? 'Undi ulang' : 'Buat bagan')
                ->icon('heroicon-o-sparkles')
                ->color(fn () => $this->tournament()->hasBracket() ? 'gray' : 'primary')
                ->visible(fn () => $this->running() && ! $this->tournament()->matches()->where('status', MatchStatus::Finished)->exists())
                ->requiresConfirmation()
                ->modalHeading(fn () => $this->tournament()->hasBracket() ? 'Undi ulang bagan?' : 'Buat bagan?')
                ->modalDescription(fn () => 'Peserta terkonfirmasi ('.$this->tournament()->confirmedRegistrations()->count().') diundi acak. '
                    .($this->tournament()->hasBracket() ? 'Bagan dan jadwal lama akan diganti.' : ''))
                ->action(fn () => $this->run(fn (TournamentBracketService $s) => $s->generate(auth()->user(), $this->tournament()), 'Bagan dibuat')),
            Action::make('knockout')->label('Buat babak gugur')->icon('heroicon-o-trophy')
                ->visible(fn () => $this->running() && $this->tournament()->format === TournamentFormat::GroupKnockout
                    && $this->tournament()->hasBracket()
                    && ! $this->tournament()->matches()->where('stage', TournamentMatch::STAGE_KNOCKOUT)->exists())
                ->requiresConfirmation()
                ->modalDescription(fn () => 'Peserta peringkat 1–'.($this->tournament()->format_settings['advance_per_group'] ?? 2).' tiap grup lolos ke babak gugur.')
                ->action(fn () => $this->run(fn (TournamentBracketService $s) => $s->generateKnockoutFromGroups(auth()->user(), $this->tournament()), 'Babak gugur dibuat')),
            Action::make('autoSchedule')->label('Jadwal otomatis')->icon('heroicon-o-calendar-days')->color('gray')
                ->visible(fn () => $this->running() && $this->tournament()->matches()->where('status', MatchStatus::Pending)->whereNull('scheduled_at')->exists())
                ->modalWidth('md')
                ->modalDescription('Pertandingan yang belum terjadwal dibagi ke semua lapangan turnamen, babak demi babak.')
                ->schema([
                    TextInput::make('minutes')->label('Durasi per pertandingan (menit)')->numeric()->integer()
                        ->minValue(10)->maxValue(240)->default(fn () => $this->tournament()->format_settings['match_minutes'] ?? 60)->required(),
                ])
                ->action(fn (array $data) => $this->run(function (TournamentBracketService $s) use ($data) {
                    $t = $this->tournament();
                    $t->update(['format_settings' => ['match_minutes' => (int) $data['minutes']] + ($t->format_settings ?? [])]);

                    return $s->autoSchedule(auth()->user(), $t, (int) $data['minutes']).' pertandingan dijadwalkan';
                })),
            ActionGroup::make([
                Action::make('broadcast')->label('Kirim jadwal ke peserta (WA)')->icon('heroicon-o-chat-bubble-left-right')
                    ->visible(fn () => $this->running() && $this->tournament()->hasBracket())
                    ->requiresConfirmation()
                    ->modalDescription('Tiap kapten menerima jadwal pertandingan timnya sendiri lewat WhatsApp.')
                    ->action(fn () => $this->run(fn (TournamentBracketService $s) => $s->broadcastSchedule(auth()->user(), $this->tournament()).' peserta dikirimi jadwal')),
                Action::make('publicPage')->label('Lihat halaman bagan')->icon('heroicon-o-arrow-top-right-on-square')
                    ->visible(fn () => $this->tournament()->hasBracket())
                    ->url(fn () => route('tournaments.bracket', $this->tournament()), shouldOpenInNewTab: true),
                Action::make('reset')->label('Hapus bagan')->icon('heroicon-o-trash')->color('danger')
                    ->visible(fn () => $this->running() && $this->tournament()->hasBracket() && ! $this->tournament()->matches()->where('status', MatchStatus::Finished)->exists())
                    ->requiresConfirmation()
                    ->action(fn () => $this->run(fn (TournamentBracketService $s) => $s->reset(auth()->user(), $this->tournament()), 'Bagan dihapus')),
                Action::make('export')->label('Ekspor jadwal CSV')->icon('heroicon-o-arrow-down-tray')
                    ->visible(fn () => $this->tournament()->hasBracket())
                    ->action(fn () => $this->exportCsv()),
            ])->label('Lainnya')->button()->color('gray'),
            Action::make('finish')->label('Selesaikan turnamen')->icon('heroicon-o-flag')->color('success')
                ->visible(fn () => $this->running() && $this->tournament()->hasBracket()
                    && ! $this->tournament()->matches()->where('status', MatchStatus::Pending)->exists())
                ->requiresConfirmation()
                ->modalDescription(fn () => 'Juara: '.(app(TournamentBracketService::class)->champion($this->tournament())?->team_name ?? '-')
                    .'. Peserta dikabari lewat WhatsApp dan pencairan dana diproses setelah ini.')
                ->action(fn () => $this->run(fn (TournamentBracketService $s) => 'Turnamen selesai. Juara: '.$s->finish(auth()->user(), $this->tournament())->team_name)),
        ];
    }

    private function run(callable $fn, ?string $success = null): void
    {
        try {
            $result = $fn(app(TournamentBracketService::class));
            Notification::make()->title(is_string($result) ? $result : ($success ?? 'Tersimpan'))->success()->send();
        } catch (TournamentException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    private function exportCsv()
    {
        $t = $this->tournament();
        $rounds = app(TournamentBracketService::class)->knockoutRounds($t);
        $rows = $t->matches()->with(['home', 'away', 'court'])->orderByRaw('scheduled_at is null')->orderBy('scheduled_at')->orderBy('id')->get()
            ->map(fn (TournamentMatch $m) => [
                $m->roundLabel($rounds), $m->sideName('home'), $m->sideName('away'),
                $m->home_score, $m->away_score, $m->winner?->team_name,
                $m->scheduled_at?->format('Y-m-d H:i'), $m->court?->name, $m->status->label(),
            ]);

        return CsvExport::download('jadwal-'.$t->slug.'.csv', ['Babak', 'Kandang', 'Tandang', 'Skor kandang', 'Skor tandang', 'Pemenang', 'Waktu', 'Lapangan', 'Status'], $rows);
    }
}
