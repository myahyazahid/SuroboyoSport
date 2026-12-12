<?php

namespace Tests\Feature;

use App\Enums\MatchStatus;
use App\Enums\OrganizerStatus;
use App\Enums\ParticipantType;
use App\Enums\RegistrationStatus;
use App\Enums\Sport;
use App\Enums\TournamentFormat;
use App\Enums\TournamentStatus;
use App\Enums\UserRole;
use App\Enums\WaMessageType;
use App\Exceptions\TournamentException;
use App\Filament\Organizer\Resources\Tournaments\Pages\ViewTournament;
use App\Filament\Shared\Tournaments\MatchesRelationManager;
use App\Models\Court;
use App\Models\Organizer;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Models\TournamentRegistration;
use App\Models\User;
use App\Models\WaMessage;
use App\Services\TournamentBracketService;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class TournamentBracketTest extends TestCase
{
    use RefreshDatabase;

    private Court $court;

    private Court $court2;

    private User $eoUser;

    private Organizer $organizer;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        $this->travelTo(CarbonImmutable::parse('2026-12-19 09:00'));
        $this->court = Court::factory()->openDaily(8, 23)->create(['name' => 'Lapangan A']);
        $this->court2 = Court::factory()->openDaily(8, 23)->create(['name' => 'Lapangan B', 'venue_id' => $this->court->venue_id]);
        $this->eoUser = User::factory()->create(['role' => UserRole::Organizer]);
        $this->organizer = Organizer::create([
            'user_id' => $this->eoUser->id, 'name' => 'Arek Futsal', 'phone' => '6281234500000',
            'status' => OrganizerStatus::Verified, 'verified_at' => now(),
        ]);
    }

    private function svc(): TournamentBracketService
    {
        return app(TournamentBracketService::class);
    }

    /** @param array<string, mixed> $overrides */
    private function tournament(int $teams, array $overrides = []): Tournament
    {
        $t = Tournament::create($overrides + [
            'title' => 'Rungkut Futsal Cup',
            'sport' => Sport::Futsal,
            'venue_id' => $this->court->venue_id,
            'organizer_id' => $this->organizer->id,
            'created_by' => $this->eoUser->id,
            'participant_type' => ParticipantType::Team,
            'min_members' => 5,
            'max_members' => 10,
            'max_participants' => 32,
            'format' => TournamentFormat::Knockout,
            'format_settings' => ['third_place' => true],
            'entry_fee' => 0,
            'registration_closes_on' => '2026-12-18',
            'court_ids' => [$this->court->id, $this->court2->id],
            'schedule' => [['date' => '2026-12-20', 'start_hour' => 8, 'end_hour' => 17]],
            'status' => TournamentStatus::RegistrationClosed,
        ]);

        for ($i = 1; $i <= $teams; $i++) {
            $player = User::factory()->player()->create(['phone' => '62811'.str_pad((string) User::count(), 7, '0', STR_PAD_LEFT), 'phone_verified_at' => now()]);
            TournamentRegistration::create([
                'code' => TournamentRegistration::newCode(), 'tournament_id' => $t->id, 'user_id' => $player->id,
                'team_name' => "Tim {$i}", 'captain_name' => "Kapten {$i}", 'captain_phone' => $player->phone,
                'members' => ['A', 'B', 'C', 'D', 'E'], 'status' => RegistrationStatus::Confirmed,
                'entry_fee' => 0, 'service_fee' => 0, 'total' => 0, 'commission' => 0, 'paid_at' => now(), 'approved_at' => now(),
            ]);
        }

        return $t;
    }

    /** Mainkan semua pertandingan yang siap: kandang selalu menang 2–1. */
    private function playAll(Tournament $t, string $stage): void
    {
        while ($m = $t->matches()->where('stage', $stage)->where('status', MatchStatus::Pending)
            ->whereNotNull('home_registration_id')->whereNotNull('away_registration_id')->orderBy('round')->orderBy('id')->first()) {
            $this->svc()->recordScore($this->eoUser, $m, 2, 1);
        }
    }

    public function test_urutan_unggulan_standar(): void
    {
        $this->assertSame([1, 4, 2, 3], TournamentBracketService::seedOrder(4));
        $this->assertSame([1, 8, 4, 5, 2, 7, 3, 6], TournamentBracketService::seedOrder(8));
    }

    public function test_sistem_gugur_6_tim_dengan_bye_dan_juara_3(): void
    {
        $t = $this->tournament(6);
        $this->svc()->generate($this->eoUser, $t);

        $ko = $t->matches()->where('is_third_place', false);
        $this->assertSame(4, (clone $ko)->where('round', 1)->count());
        $this->assertSame(2, (clone $ko)->where('round', 2)->count());
        $this->assertSame(1, (clone $ko)->where('round', 3)->count());
        $this->assertSame(1, $t->matches()->where('is_third_place', true)->count());

        // 2 bye: pesertanya langsung masuk semifinal.
        $byes = $t->matches()->where('status', MatchStatus::Bye)->get();
        $this->assertCount(2, $byes);
        foreach ($byes as $bye) {
            $next = $bye->nextMatch;
            $this->assertContains($bye->winner_registration_id, [$next->home_registration_id, $next->away_registration_id]);
        }
        $this->assertNotNull($t->fresh()->bracket_generated_at);

        $this->playAll($t, TournamentMatch::STAGE_KNOCKOUT);
        $final = $t->matches()->where('round', 3)->where('is_third_place', false)->first();
        $third = $t->matches()->where('is_third_place', true)->first();
        $this->assertSame(MatchStatus::Finished, $final->status);
        $this->assertSame(MatchStatus::Finished, $third->status);
        $this->assertSame(TournamentStatus::Ongoing, $t->fresh()->status);

        $champion = $this->svc()->finish($this->eoUser, $t->fresh());
        $this->assertSame($final->home_registration_id, $champion->id);
        $t->refresh();
        $this->assertSame(TournamentStatus::Finished, $t->status);
        $this->assertSame($champion->id, $t->champion_registration_id);
        $this->assertNotNull($t->finished_at);
        $this->assertSame(6, WaMessage::where('type', WaMessageType::TournamentUpdate)->count());
    }

    public function test_skor_imbang_di_babak_gugur_wajib_pilih_pemenang(): void
    {
        $t = $this->tournament(4);
        $this->svc()->generate($this->eoUser, $t);
        $m = $t->matches()->where('round', 1)->first();

        try {
            $this->svc()->recordScore($this->eoUser, $m, 1, 1);
            $this->fail('Harus minta pemenang');
        } catch (TournamentException $e) {
            $this->assertStringContainsString('pilih pemenangnya', $e->getMessage());
        }

        $this->svc()->recordScore($this->eoUser, $m, 1, 1, $m->away_registration_id);
        $m->refresh();
        $this->assertSame($m->away_registration_id, $m->winner_registration_id);
        $final = $m->nextMatch;
        $this->assertSame($m->away_registration_id, $final->{$m->next_slot.'_registration_id'});
        $third = TournamentMatch::find($m->loser_next_match_id);
        $this->assertSame($m->home_registration_id, $third->{$m->loser_next_slot.'_registration_id'});
    }

    public function test_ganti_pemenang_ditolak_kalau_babak_berikutnya_sudah_main(): void
    {
        $t = $this->tournament(4, ['format_settings' => ['third_place' => false]]);
        $this->svc()->generate($this->eoUser, $t);
        [$s1, $s2] = $t->matches()->where('round', 1)->orderBy('position')->get()->all();
        $this->svc()->recordScore($this->eoUser, $s1, 3, 0);

        // Belum main final: pemenang boleh diganti, slot final ikut berubah.
        $this->svc()->recordScore($this->eoUser, $s1, 0, 3);
        $this->assertSame($s1->away_registration_id, $s1->nextMatch->fresh()->home_registration_id);

        $this->svc()->recordScore($this->eoUser, $s2, 1, 0);
        $this->svc()->recordScore($this->eoUser, $s1->nextMatch->fresh(), 2, 0);

        $this->expectExceptionMessage('babak berikutnya sudah ada skornya');
        $this->svc()->recordScore($this->eoUser, $s1->fresh(), 3, 0);
    }

    public function test_setengah_kompetisi_semua_bertemu_sekali_dan_klasemen(): void
    {
        $t = $this->tournament(5, ['format' => TournamentFormat::RoundRobin, 'format_settings' => []]);
        $this->svc()->generate($this->eoUser, $t);

        $matches = $t->matches()->get();
        $this->assertCount(10, $matches);
        $pairs = $matches->map(fn ($m) => collect([$m->home_registration_id, $m->away_registration_id])->sort()->implode('-'));
        $this->assertCount(10, $pairs->unique());

        $first = $matches->first();
        $this->svc()->recordScore($this->eoUser, $first, 2, 2);
        $standings = $this->svc()->standings($t->matches()->with(['home', 'away'])->get());
        $this->assertCount(5, $standings);
        $drawn = collect($standings)->filter(fn ($r) => $r['drawn'] === 1);
        $this->assertCount(2, $drawn);
        $this->assertSame(1, $drawn->first()['points']);

        $this->expectExceptionMessage('belum ada skornya');
        $this->svc()->finish($this->eoUser, $t->fresh());
    }

    public function test_fase_grup_lalu_babak_gugur_tanpa_sesama_grup_di_babak_pertama(): void
    {
        $t = $this->tournament(8, ['format' => TournamentFormat::GroupKnockout, 'format_settings' => ['group_count' => 2, 'advance_per_group' => 2, 'third_place' => false]]);
        $this->svc()->generate($this->eoUser, $t);

        $this->assertSame(12, $t->matches()->where('stage', 'group')->count());
        $this->assertEqualsCanonicalizing(['A', 'B'], $t->matches()->distinct()->pluck('group_label')->all());

        try {
            $this->svc()->generateKnockoutFromGroups($this->eoUser, $t);
            $this->fail('Grup belum selesai');
        } catch (TournamentException $e) {
            $this->assertStringContainsString('belum ada skornya', $e->getMessage());
        }

        $this->playAll($t, TournamentMatch::STAGE_GROUP);
        $this->svc()->generateKnockoutFromGroups($this->eoUser, $t);

        $semis = $t->matches()->where('stage', 'knockout')->where('round', 1)->get();
        $this->assertCount(2, $semis);
        $groupOf = [];
        foreach ($t->matches()->where('stage', 'group')->get() as $m) {
            $groupOf[$m->home_registration_id] = $groupOf[$m->away_registration_id] = $m->group_label;
        }
        foreach ($semis as $s) {
            $this->assertNotSame($groupOf[$s->home_registration_id], $groupOf[$s->away_registration_id]);
        }

        $this->playAll($t, TournamentMatch::STAGE_KNOCKOUT);
        $this->assertSame(TournamentStatus::Finished, tap($t->fresh(), fn ($x) => $this->svc()->finish($this->eoUser, $x))->fresh()->status);
    }

    public function test_jadwal_otomatis_per_babak_dan_lapangan(): void
    {
        $t = $this->tournament(8, ['format_settings' => ['third_place' => true]]);
        $this->svc()->generate($this->eoUser, $t);

        $count = $this->svc()->autoSchedule($this->eoUser, $t, 60);
        $this->assertSame(8, $count);

        $r1 = $t->matches()->where('round', 1)->orderBy('scheduled_at')->get();
        $this->assertSame('2026-12-20 08:00', $r1->first()->scheduled_at->format('Y-m-d H:i'));
        $this->assertSame(2, $r1->where('scheduled_at', $r1->first()->scheduled_at)->count(), 'Dua lapangan dipakai bersamaan');
        $semi = $t->matches()->where('round', 2)->orderBy('scheduled_at')->first();
        $this->assertTrue($semi->scheduled_at->gt($r1->max('scheduled_at')), 'Semifinal setelah babak pertama selesai');

        $this->expectExceptionMessage('tidak cukup');
        $t->matches()->update(['scheduled_at' => null]);
        $this->svc()->autoSchedule($this->eoUser, $t, 240);
    }

    public function test_jadwal_manual_harus_dalam_jam_turnamen_dan_wa_jadwal_terkirim(): void
    {
        $t = $this->tournament(2);
        $this->svc()->generate($this->eoUser, $t);
        $m = $t->matches()->first();

        try {
            $this->svc()->schedule($this->eoUser, $m, $this->court->id, '2026-12-20 18:00');
            $this->fail('Di luar jam');
        } catch (TournamentException $e) {
            $this->assertStringContainsString('di luar jadwal', $e->getMessage());
        }

        $this->svc()->schedule($this->eoUser, $m, $this->court->id, '2026-12-20 10:00');
        $this->assertSame(2, $this->svc()->broadcastSchedule($this->eoUser, $t));
        $wa = WaMessage::where('type', WaMessageType::TournamentUpdate)->first();
        $this->assertStringContainsString('Final', $wa->body);
        $this->assertStringContainsString('10:00', $wa->body);
    }

    public function test_hanya_panitia_dan_tidak_bisa_undi_ulang_setelah_ada_skor(): void
    {
        $t = $this->tournament(4, ['status' => TournamentStatus::Open]);

        try {
            $this->svc()->generate($this->eoUser, $t);
            $this->fail('Pendaftaran masih buka');
        } catch (TournamentException $e) {
            $this->assertStringContainsString('Tutup pendaftaran', $e->getMessage());
        }

        $this->svc()->closeRegistration($this->eoUser, $t);
        $other = User::factory()->create(['role' => UserRole::Organizer]);
        try {
            $this->svc()->generate($other, $t->fresh());
            $this->fail('Bukan panitia');
        } catch (TournamentException $e) {
            $this->assertStringContainsString('tidak punya akses', $e->getMessage());
        }

        $this->svc()->generate($this->eoUser, $t->fresh());
        $this->svc()->recordScore($this->eoUser, $t->matches()->where('round', 1)->first(), 1, 0);

        $this->expectExceptionMessage('tidak bisa dibuat ulang');
        $this->svc()->generate($this->eoUser, $t->fresh());
    }

    public function test_halaman_bagan_publik_dan_panel_panitia(): void
    {
        $t = $this->tournament(6);
        $this->get("/turnamen/{$t->slug}/bagan")->assertOk()->assertSee('Bagan belum diundi');

        $this->svc()->generate($this->eoUser, $t);
        $this->svc()->autoSchedule($this->eoUser, $t, 60);

        $this->get("/turnamen/{$t->slug}")->assertOk()->assertSee('Bagan & jadwal pertandingan', false);
        $this->get("/turnamen/{$t->slug}/bagan")->assertOk()->assertSee('Semifinal')->assertSee('Final')->assertSee('Perebutan juara 3');
        $this->get("/turnamen/{$t->slug}/bagan?tab=jadwal")->assertOk()->assertSee('Minggu, 20 Des');

        Filament::setCurrentPanel('penyelenggara');
        $m = $t->matches()->where('round', 1)->where('status', MatchStatus::Pending)->first();
        Livewire::actingAs($this->eoUser)
            ->test(MatchesRelationManager::class, ['ownerRecord' => $t, 'pageClass' => ViewTournament::class])
            ->assertOk()
            ->assertCanSeeTableRecords([$m])
            ->callTableAction('score', $m, ['home_score' => 3, 'away_score' => 1])
            ->assertHasNoTableActionErrors();
        $this->assertSame(MatchStatus::Finished, $m->fresh()->status);

        $rr = $this->tournament(4, ['title' => 'Liga', 'format' => TournamentFormat::RoundRobin, 'format_settings' => []]);
        $this->svc()->generate($this->eoUser, $rr);
        $this->get("/turnamen/{$rr->slug}/bagan")->assertOk()->assertSee('Klasemen')->assertSee('Tim 1');
    }
}
