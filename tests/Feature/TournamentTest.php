<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\OrganizerStatus;
use App\Enums\ParticipantType;
use App\Enums\Sport;
use App\Enums\TournamentFormat;
use App\Enums\TournamentStatus;
use App\Enums\UserRole;
use App\Exceptions\TournamentException;
use App\Filament\Admin\Resources\Organizers\Pages\ViewOrganizer;
use App\Filament\Admin\Resources\Tournaments\Pages\ViewTournament as AdminViewTournament;
use App\Filament\Mitra\Resources\Tournaments\Pages\CreateTournament as MitraCreateTournament;
use App\Filament\Mitra\Resources\Tournaments\Pages\ViewTournament as MitraViewTournament;
use App\Filament\Organizer\Auth\Register;
use App\Filament\Organizer\Resources\Tournaments\Pages\CreateTournament;
use App\Filament\Organizer\Resources\Tournaments\Pages\EditTournament;
use App\Filament\Organizer\Resources\Tournaments\Pages\ViewTournament;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Organizer;
use App\Models\Tournament;
use App\Models\User;
use App\Services\BookingService;
use App\Services\TournamentService;
use App\Services\VenueBookingService;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class TournamentTest extends TestCase
{
    use RefreshDatabase;

    private Court $court;

    private Court $court2;

    private User $staff;

    private User $admin;

    private User $eoUser;

    private Organizer $organizer;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        // Kamis, 10 Des 2026 09:00
        $this->travelTo(CarbonImmutable::parse('2026-12-10 09:00'));
        $this->court = Court::factory()->openDaily(8, 23)->create(['name' => 'Lapangan A']);
        $this->court2 = Court::factory()->openDaily(8, 23)->create(['name' => 'Lapangan B', 'venue_id' => $this->court->venue_id]);
        $this->staff = User::factory()->partner()->create(['venue_id' => $this->court->venue_id]);
        $this->admin = User::factory()->admin()->create();
        $this->eoUser = User::factory()->create(['role' => UserRole::Organizer]);
        $this->organizer = Organizer::create([
            'user_id' => $this->eoUser->id, 'name' => 'Komunitas Futsal Rungkut', 'phone' => '6281234500000',
            'status' => OrganizerStatus::Verified, 'verified_at' => now(),
        ]);
    }

    private function service(): TournamentService
    {
        return app(TournamentService::class);
    }

    /** @param array<string, mixed> $overrides */
    private function tournament(array $overrides = []): Tournament
    {
        return Tournament::create($overrides + [
            'title' => 'Rungkut Futsal Cup',
            'sport' => Sport::Futsal,
            'venue_id' => $this->court->venue_id,
            'organizer_id' => $this->organizer->id,
            'created_by' => $this->eoUser->id,
            'participant_type' => ParticipantType::Team,
            'min_members' => 5,
            'max_members' => 10,
            'max_participants' => 16,
            'format' => TournamentFormat::Knockout,
            'format_settings' => ['third_place' => true],
            'entry_fee' => 250000,
            'registration_closes_on' => '2026-12-18',
            'court_ids' => [$this->court->id, $this->court2->id],
            'schedule' => [
                ['date' => '2026-12-20', 'start_hour' => 8, 'end_hour' => 17],
                ['date' => '2026-12-19', 'start_hour' => 13, 'end_hour' => 22],
            ],
        ]);
    }

    public function test_tanggal_turnamen_mengikuti_jadwal_dan_komisi_5_persen(): void
    {
        $t = $this->tournament();

        $this->assertSame(TournamentStatus::Draft, $t->status);
        $this->assertSame('2026-12-19', $t->starts_on->toDateString());
        $this->assertSame('2026-12-20', $t->ends_on->toDateString());
        $this->assertSame(5, $t->commission_percent);
        $this->assertSame('rungkut-futsal-cup', $t->slug);
        $this->assertSame('rungkut-futsal-cup-2', $this->tournament()->slug);
    }

    public function test_alur_eo_ajukan_venue_setuju_admin_tayangkan(): void
    {
        $t = $this->tournament();

        $this->service()->submit($this->eoUser, $t);
        $this->assertSame(TournamentStatus::AwaitingVenue, $t->fresh()->status);
        $this->assertSame(0, Booking::where('tournament_id', $t->id)->count(), 'Lapangan belum ditutup sebelum venue setuju');
        $this->assertSame(1, $this->staff->notifications()->count());

        $this->service()->venueApprove($this->staff, $t->fresh(), 1500000, 'Datang 1 jam sebelum');
        $t->refresh();
        $this->assertSame(TournamentStatus::AwaitingApproval, $t->status);
        $this->assertSame(1500000, $t->venue_rent);

        // 2 lapangan x 2 hari = 4 blokir, total jam = 2 x (9 + 9)
        $blocks = Booking::where('tournament_id', $t->id)->get();
        $this->assertCount(4, $blocks);
        $this->assertTrue($blocks->every(fn (Booking $b) => $b->status === BookingStatus::Blocked));
        $this->assertSame(36, $blocks->sum(fn (Booking $b) => $b->slots()->count()));
        $this->assertNotContains(19, app(BookingService::class)->takenHours($this->court, CarbonImmutable::parse('2026-12-20'))->diff([8, 9, 10, 11, 12, 13, 14, 15, 16])->all());

        $this->service()->approve($this->admin, $t);
        $t->refresh();
        $this->assertSame(TournamentStatus::Open, $t->status);
        $this->assertSame($this->admin->id, $t->approved_by);
        $this->assertGreaterThan(0, $this->eoUser->notifications()->count());
    }

    public function test_turnamen_venue_langsung_menutup_lapangan_saat_diajukan(): void
    {
        $t = $this->tournament(['organizer_id' => null, 'created_by' => $this->staff->id]);

        $this->service()->submit($this->staff, $t);

        $this->assertSame(TournamentStatus::AwaitingApproval, $t->fresh()->status);
        $this->assertSame(4, Booking::where('tournament_id', $t->id)->count());
        $this->assertSame(1, $this->admin->notifications()->count());
    }

    public function test_bentrok_dengan_booking_yang_sudah_ada_ditolak_dengan_pesan_jelas(): void
    {
        app(VenueBookingService::class)->createOffline($this->staff, $this->court2, CarbonImmutable::parse('2026-12-19'), [19], 'Pak RT', null);
        $t = $this->tournament();
        $this->service()->submit($this->eoUser, $t);

        try {
            $this->service()->venueApprove($this->staff, $t->fresh(), 1000000);
            $this->fail('Harus bentrok');
        } catch (TournamentException $e) {
            $this->assertStringContainsString('Lapangan B', $e->getMessage());
            $this->assertStringContainsString('19:00', $e->getMessage());
        }

        $this->assertSame(TournamentStatus::AwaitingVenue, $t->fresh()->status);
        $this->assertSame(0, Booking::where('tournament_id', $t->id)->count());
    }

    public function test_tolak_admin_melepas_lapangan_lalu_bisa_diperbaiki_dan_diajukan_lagi(): void
    {
        $t = $this->tournament();
        $this->service()->submit($this->eoUser, $t);
        $this->service()->venueApprove($this->staff, $t->fresh(), 1000000);

        $this->service()->reject($this->admin, $t->fresh(), 'Poster belum ada');
        $t->refresh();

        $this->assertSame(TournamentStatus::Rejected, $t->status);
        $this->assertSame('Ditolak admin: Poster belum ada', $t->rejection_note);
        $this->assertSame(0, Booking::where('tournament_id', $t->id)->where('status', BookingStatus::Blocked)->count());
        $this->assertTrue(app(BookingService::class)->takenHours($this->court, CarbonImmutable::parse('2026-12-20'))->isEmpty());

        $this->service()->submit($this->eoUser, $t);
        $this->assertSame(TournamentStatus::AwaitingVenue, $t->fresh()->status);
        $this->assertNull($t->fresh()->rejection_note);
    }

    public function test_venue_menolak_permintaan_eo(): void
    {
        $t = $this->tournament();
        $this->service()->submit($this->eoUser, $t);
        $this->service()->venueReject($this->staff, $t->fresh(), 'Ada acara kantor');

        $this->assertSame(TournamentStatus::Rejected, $t->fresh()->status);
        $this->assertSame('Ditolak venue: Ada acara kantor', $t->fresh()->rejection_note);
    }

    public function test_validasi_jadwal(): void
    {
        $cases = [
            'terlalu dekat' => [['schedule' => [['date' => '2026-12-11', 'start_hour' => 8, 'end_hour' => 10]], 'registration_closes_on' => '2026-12-10'], 'terlalu dekat'],
            'jam tutup' => [['schedule' => [['date' => '2026-12-20', 'start_hour' => 6, 'end_hour' => 10]]], 'tutup'],
            'pendaftaran telat' => [['registration_closes_on' => '2026-12-19'], 'Pendaftaran harus tutup'],
            'lapangan beda cabang' => [['sport' => Sport::Badminton], 'bukan lapangan Badminton'],
            'lapangan venue lain' => [['court_ids' => [Court::factory()->openDaily()->create()->id]], 'tidak tersedia di venue ini'],
            'bertumpuk' => [['schedule' => [['date' => '2026-12-20', 'start_hour' => 8, 'end_hour' => 12], ['date' => '2026-12-20', 'start_hour' => 11, 'end_hour' => 14]]], 'bertumpuk'],
        ];

        foreach ($cases as $name => [$overrides, $message]) {
            try {
                $this->service()->submit($this->eoUser, $this->tournament($overrides));
                $this->fail("Kasus '{$name}' harus gagal");
            } catch (TournamentException $e) {
                $this->assertStringContainsString($message, $e->getMessage(), $name);
            }
        }
    }

    public function test_eo_belum_terverifikasi_tidak_bisa_mengajukan_dan_bukan_pemilik_ditolak(): void
    {
        $this->organizer->update(['status' => OrganizerStatus::Pending]);
        $t = $this->tournament();

        $this->expectException(TournamentException::class);
        $this->expectExceptionMessage('belum diverifikasi');
        $this->service()->submit($this->eoUser, $t);
    }

    public function test_orang_lain_tidak_bisa_mengajukan_atau_menyetujui(): void
    {
        $t = $this->tournament();
        $otherStaff = User::factory()->partner()->create(['venue_id' => Court::factory()->create()->venue_id]);

        try {
            $this->service()->submit($otherStaff, $t);
            $this->fail('Bukan pemilik');
        } catch (TournamentException) {
        }

        $this->service()->submit($this->eoUser, $t);

        $this->expectException(TournamentException::class);
        $this->service()->venueApprove($otherStaff, $t->fresh(), 0);
    }

    public function test_blokir_turnamen_tidak_bisa_dibuka_dari_jadwal_dan_batal_melepas_lapangan(): void
    {
        $t = $this->tournament(['organizer_id' => null]);
        $this->service()->submit($this->staff, $t);
        $block = Booking::where('tournament_id', $t->id)->first();

        try {
            app(VenueBookingService::class)->cancel($this->staff, $block);
            $this->fail('Blokir turnamen tidak boleh dibuka dari jadwal');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('menu Turnamen', $e->getMessage());
        }

        $this->service()->cancel($this->staff, $t->fresh(), 'Sponsor mundur');
        $this->assertSame(TournamentStatus::Cancelled, $t->fresh()->status);
        $this->assertSame(0, Booking::where('tournament_id', $t->id)->where('status', BookingStatus::Blocked)->count());
    }

    public function test_turnamen_tayang_hanya_bisa_dibatalkan_admin(): void
    {
        $t = $this->tournament(['organizer_id' => null]);
        $this->service()->submit($this->staff, $t);
        $this->service()->approve($this->admin, $t->fresh());

        try {
            $this->service()->cancel($this->staff, $t->fresh(), 'x');
            $this->fail('Harus admin');
        } catch (TournamentException) {
        }

        $this->service()->cancel($this->admin, $t->fresh(), 'Cuaca');
        $this->assertSame(TournamentStatus::Cancelled, $t->fresh()->status);
    }

    public function test_pendaftaran_penyelenggara_membuat_akun_menunggu_verifikasi(): void
    {
        Filament::setCurrentPanel('penyelenggara');

        Livewire::test(Register::class)
            ->fillForm([
                'organizer_name' => 'EO Arek Suroboyo',
                'organizer_phone' => '0812-3456-7890',
                'organizer_instagram' => '@eoarek',
                'name' => 'Dimas',
                'email' => 'dimas@example.com',
                'password' => 'rahasia123',
                'passwordConfirmation' => 'rahasia123',
            ])
            ->call('register')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'dimas@example.com')->first();
        $this->assertSame(UserRole::Organizer, $user->role);
        $this->assertSame(OrganizerStatus::Pending, $user->organizer->status);
        $this->assertSame('6281234567890', $user->organizer->phone);
        $this->assertSame('eoarek', $user->organizer->instagram);
        $this->assertSame(1, $this->admin->notifications()->count());
    }

    public function test_akses_panel_penyelenggara(): void
    {
        $this->get('/penyelenggara/login')->assertOk()->assertSee('Panel penyelenggara turnamen');
        $this->get('/penyelenggara/register')->assertOk()->assertSee('Daftar sebagai penyelenggara');

        $this->actingAs($this->eoUser)->get('/penyelenggara')->assertOk()->assertSee('Turnamen kamu');
        $this->actingAs($this->eoUser)->get('/mitra')->assertForbidden();
        $this->actingAs($this->staff)->get('/penyelenggara')->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/turnamen')->assertOk();
        $this->actingAs($this->admin)->get('/admin/penyelenggara')->assertOk();
        $this->actingAs($this->staff)->get('/mitra/turnamen')->assertOk();
    }

    public function test_eo_membuat_draf_lewat_form_lalu_mengajukan(): void
    {
        Filament::setCurrentPanel('penyelenggara');
        $this->actingAs($this->eoUser);

        Livewire::test(CreateTournament::class)
            ->fillForm([
                'title' => 'Liga Badminton Ganda',
                'sport' => Sport::Futsal->value,
                'participant_type' => ParticipantType::Pair->value,
                'max_participants' => 32,
                'format' => TournamentFormat::GroupKnockout->value,
                'format_settings' => ['group_count' => 8, 'advance_per_group' => 2, 'third_place' => false],
                'entry_fee' => 100000,
                'registration_closes_on' => '2026-12-18',
                'venue_id' => $this->court->venue_id,
                'court_ids' => [$this->court->id],
                'schedule' => [['date' => '2026-12-20', 'start_hour' => 9, 'end_hour' => 15]],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $t = Tournament::where('title', 'Liga Badminton Ganda')->firstOrFail();
        $this->assertSame($this->organizer->id, $t->organizer_id);
        $this->assertSame(2, $t->min_members);
        $this->assertSame(2, $t->max_members);
        $this->assertSame(['group_count' => 8, 'advance_per_group' => 2, 'third_place' => false], $t->format_settings);
        $this->assertSame([$this->court->id], $t->court_ids);

        Livewire::test(ViewTournament::class, ['record' => $t->slug])
            ->callAction('submit')
            ->assertHasNoActionErrors();
        $this->assertSame(TournamentStatus::AwaitingVenue, $t->fresh()->status);

        // Setelah diajukan, draf tidak bisa diubah lagi.
        $this->get('/penyelenggara/turnamen/'.$t->slug.'/ubah')->assertForbidden();
    }

    public function test_eo_tidak_bisa_melihat_turnamen_eo_lain(): void
    {
        $other = User::factory()->create(['role' => UserRole::Organizer]);
        Organizer::create(['user_id' => $other->id, 'name' => 'EO Lain', 'phone' => '6281200000000', 'status' => OrganizerStatus::Verified]);
        $t = $this->tournament();

        $this->actingAs($other)->get('/penyelenggara/turnamen/'.$t->slug)->assertNotFound();
    }

    public function test_mitra_menyetujui_lewat_panel_dan_admin_menayangkan(): void
    {
        $t = $this->tournament();
        $this->service()->submit($this->eoUser, $t);

        Filament::setCurrentPanel('mitra');
        $this->actingAs($this->staff);
        Livewire::test(MitraViewTournament::class, ['record' => $t->slug])
            ->callAction('venueApprove', ['rent' => 1200000, 'note' => 'OK'])
            ->assertHasNoActionErrors();
        $this->assertSame(TournamentStatus::AwaitingApproval, $t->fresh()->status);

        $this->get('/mitra/jadwal?tanggal=2026-12-20')->assertOk();

        Filament::setCurrentPanel('admin');
        $this->actingAs($this->admin);
        Livewire::test(AdminViewTournament::class, ['record' => $t->slug])
            ->callAction('approve')
            ->callAction('toggleFeatured');
        $this->assertSame(TournamentStatus::Open, $t->fresh()->status);
        $this->assertTrue($t->fresh()->is_featured);
    }

    public function test_mitra_membuat_turnamen_venue_sendiri(): void
    {
        Filament::setCurrentPanel('mitra');
        $this->actingAs($this->staff);

        Livewire::test(MitraCreateTournament::class)
            ->fillForm([
                'title' => 'Turnamen Ulang Tahun Venue',
                'sport' => Sport::Futsal->value,
                'participant_type' => ParticipantType::Team->value,
                'min_members' => 5,
                'max_members' => 8,
                'max_participants' => 8,
                'format' => TournamentFormat::RoundRobin->value,
                'entry_fee' => 0,
                'registration_closes_on' => '2026-12-18',
                'court_ids' => [$this->court2->id],
                'schedule' => [['date' => '2026-12-20', 'start_hour' => 18, 'end_hour' => 22]],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $t = Tournament::where('title', 'Turnamen Ulang Tahun Venue')->firstOrFail();
        $this->assertTrue($t->isVenueRun());
        $this->assertSame($this->court->venue_id, $t->venue_id);
        $this->assertSame([], $t->format_settings);
    }

    public function test_admin_memverifikasi_penyelenggara(): void
    {
        $this->organizer->update(['status' => OrganizerStatus::Pending, 'verified_at' => null]);
        Filament::setCurrentPanel('admin');
        $this->actingAs($this->admin);

        Livewire::test(ViewOrganizer::class, ['record' => $this->organizer->id])->callAction('verify');

        $this->assertSame(OrganizerStatus::Verified, $this->organizer->fresh()->status);
        $this->assertSame(1, $this->eoUser->notifications()->count());
    }

    public function test_eo_bisa_mengubah_draf_yang_ditolak(): void
    {
        $t = $this->tournament(['status' => TournamentStatus::Rejected, 'rejection_note' => 'Ditolak venue: penuh']);
        Filament::setCurrentPanel('penyelenggara');
        $this->actingAs($this->eoUser);

        Livewire::test(EditTournament::class, ['record' => $t->slug])
            ->fillForm(['schedule' => [['date' => '2026-12-27', 'start_hour' => 8, 'end_hour' => 12]]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('2026-12-27', $t->fresh()->starts_on->toDateString());
    }

    public function test_daftar_turnamen_tampil_di_ketiga_panel_saat_ada_data(): void
    {
        $t = $this->tournament();
        $this->service()->submit($this->eoUser, $t);
        $own = $this->tournament(['title' => 'Turnamen Venue', 'organizer_id' => null]);
        $this->service()->submit($this->staff, $own);

        $this->actingAs($this->staff)->get('/mitra/turnamen')->assertOk()->assertSee('Rungkut Futsal Cup');
        $this->actingAs($this->staff)->get('/mitra/turnamen?tab=own')->assertOk()->assertSee('Turnamen Venue');
        $this->actingAs($this->admin)->get('/admin/turnamen')->assertOk()->assertSee('Turnamen Venue');
        $this->actingAs($this->admin)->get('/admin/turnamen/'.$own->slug)->assertOk()->assertSee('Tayangkan');
        $this->actingAs($this->eoUser)->get('/penyelenggara/turnamen')->assertOk()->assertSee('Rungkut Futsal Cup');
        $this->actingAs($this->staff)->get('/mitra/jadwal?tanggal=2026-12-20')->assertOk()->assertSee('Turnamen Venue');
    }
}
