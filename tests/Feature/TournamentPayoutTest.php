<?php

namespace Tests\Feature;

use App\Enums\MatchStatus;
use App\Enums\OrganizerStatus;
use App\Enums\ParticipantType;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\Sport;
use App\Enums\TournamentFormat;
use App\Enums\TournamentStatus;
use App\Enums\UserRole;
use App\Enums\WaMessageType;
use App\Exceptions\TournamentException;
use App\Filament\Admin\Resources\TournamentPayouts\Pages\ListTournamentPayouts;
use App\Filament\Admin\Resources\TournamentRegistrations\Pages\ListTournamentRegistrations;
use App\Filament\Organizer\Resources\Tournaments\Pages\ViewTournament;
use App\Models\Court;
use App\Models\Organizer;
use App\Models\Tournament;
use App\Models\TournamentPayout;
use App\Models\TournamentRegistration;
use App\Models\User;
use App\Models\WaMessage;
use App\Services\TournamentBracketService;
use App\Services\TournamentPayoutService;
use App\Services\TournamentRegistrationService;
use App\Services\TournamentService;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TournamentPayoutTest extends TestCase
{
    use RefreshDatabase;

    private Court $court;

    private User $admin;

    private User $staff;

    private User $eoUser;

    private Organizer $organizer;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        Storage::fake('local');
        $this->travelTo(CarbonImmutable::parse('2026-12-10 09:00'));
        $this->court = Court::factory()->openDaily(8, 23)->create();
        $this->court->venue->update(['whatsapp' => '081122223333', 'bank_name' => 'BCA', 'bank_account_number' => '111', 'bank_account_name' => 'Venue']);
        $this->admin = User::factory()->admin()->create();
        $this->staff = User::factory()->partner()->create(['venue_id' => $this->court->venue_id]);
        $this->eoUser = User::factory()->create(['role' => UserRole::Organizer]);
        $this->organizer = Organizer::create([
            'user_id' => $this->eoUser->id, 'name' => 'Arek Futsal', 'phone' => '6281234500000',
            'bank_name' => 'Mandiri', 'bank_account_number' => '222', 'bank_account_name' => 'Dimas',
            'status' => OrganizerStatus::Verified, 'verified_at' => now(),
        ]);
    }

    /** @param array<string, mixed> $overrides */
    private function tournament(array $overrides = []): Tournament
    {
        return Tournament::create($overrides + [
            'title' => 'Rungkut Futsal Cup', 'sport' => Sport::Futsal, 'venue_id' => $this->court->venue_id,
            'organizer_id' => $this->organizer->id, 'created_by' => $this->eoUser->id,
            'participant_type' => ParticipantType::Pair, 'min_members' => 2, 'max_members' => 2, 'max_participants' => 8,
            'format' => TournamentFormat::Knockout, 'format_settings' => ['third_place' => false],
            'entry_fee' => 200000, 'venue_rent' => 300000, 'registration_closes_on' => '2026-12-18',
            'court_ids' => [$this->court->id], 'schedule' => [['date' => '2026-12-20', 'start_hour' => 8, 'end_hour' => 17]],
            'status' => TournamentStatus::Open,
        ]);
    }

    /** Daftar + bayar manual + approve admin. */
    private function paidRegistration(Tournament $t, int $i): TournamentRegistration
    {
        $player = User::factory()->player()->create(['phone' => '6281300000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'phone_verified_at' => now()]);
        $regs = app(TournamentRegistrationService::class);
        $reg = $regs->register($player, $t, ['team_name' => "Tim {$i}", 'members' => ['A', 'B']]);
        $regs->submitProof($reg, UploadedFile::fake()->image('b.jpg'));
        $regs->approvePayment($reg, $this->admin);

        return $reg->fresh();
    }

    private function finish(Tournament $t): void
    {
        $b = app(TournamentBracketService::class);
        $b->closeRegistration($this->eoUser, $t);
        $b->generate($this->eoUser, $t->fresh());
        while ($m = $t->matches()->where('status', MatchStatus::Pending)->whereNotNull('home_registration_id')->whereNotNull('away_registration_id')->first()) {
            $b->recordScore($this->eoUser, $m, 1, 0);
        }
        $b->finish($this->eoUser, $t->fresh());
    }

    public function test_pembagian_dana_komisi_sewa_venue_dan_sisa_ke_eo(): void
    {
        $t = $this->tournament();
        foreach (range(1, 4) as $i) {
            $this->paidRegistration($t, $i);
        }

        $s = app(TournamentPayoutService::class)->summary($t);
        $this->assertSame(4, $s['participants']);
        $this->assertSame(800000, $s['gross']);
        $this->assertSame(12000, $s['service_fees']);
        $this->assertSame(40000, $s['commission']);
        $this->assertSame(300000, $s['venue_amount']);
        $this->assertSame(460000, $s['organizer_amount']);
        $this->assertSame(0, $s['shortfall']);

        $this->finish($t);

        $payouts = $t->payouts()->get()->keyBy('recipient');
        $this->assertCount(2, $payouts);
        $this->assertSame(300000, $payouts['venue']->amount);
        $this->assertSame('BCA', $payouts['venue']->bank_name);
        $this->assertSame(460000, $payouts['organizer']->amount);
        $this->assertSame('222', $payouts['organizer']->bank_account_number);
        $this->assertSame(TournamentPayout::PENDING, $payouts['organizer']->status);

        // Aman dipanggil ulang.
        app(TournamentPayoutService::class)->createPayouts($t->fresh());
        $this->assertSame(2, $t->payouts()->count());
    }

    public function test_biaya_daftar_kurang_dari_sewa_semua_ke_venue(): void
    {
        $t = $this->tournament(['venue_rent' => 1000000]);
        foreach (range(1, 2) as $i) {
            $this->paidRegistration($t, $i);
        }
        $s = app(TournamentPayoutService::class)->summary($t);
        $this->assertSame(380000, $s['venue_amount']);
        $this->assertSame(0, $s['organizer_amount']);
        $this->assertSame(620000, $s['shortfall']);

        $this->finish($t);
        $this->assertSame(['venue'], $t->payouts()->pluck('recipient')->all());
    }

    public function test_turnamen_venue_semua_bersih_ke_venue(): void
    {
        $t = $this->tournament(['organizer_id' => null, 'created_by' => $this->staff->id, 'venue_rent' => 0]);
        foreach (range(1, 2) as $i) {
            $this->paidRegistration($t, $i);
        }
        $this->assertSame(380000, app(TournamentPayoutService::class)->summary($t)['venue_amount']);
    }

    public function test_admin_tandai_pencairan_ditransfer_dan_penerima_dikabari(): void
    {
        $t = $this->tournament();
        foreach (range(1, 2) as $i) {
            $this->paidRegistration($t, $i);
        }
        $this->finish($t);
        $payout = $t->payouts()->where('recipient', 'venue')->first();

        try {
            app(TournamentPayoutService::class)->markTransferred($payout, $this->eoUser, 'x.jpg');
            $this->fail('Bukan admin');
        } catch (TournamentException) {
        }

        Filament::setCurrentPanel('admin');
        Livewire::actingAs($this->admin)->test(ListTournamentPayouts::class)
            ->assertCanSeeTableRecords([$payout])
            ->callTableAction('markTransferred', $payout, ['proof_path' => UploadedFile::fake()->image('bukti.jpg'), 'note' => 'Lunas'])
            ->assertHasNoTableActionErrors();

        $payout->refresh();
        $this->assertTrue($payout->isTransferred());
        $this->assertNotNull($payout->proof_path);
        $this->assertSame(1, WaMessage::where('type', WaMessageType::TournamentPayout)->count());
        $this->assertSame(1, $this->staff->notifications()->count());

        $this->actingAs($this->staff)->get(route('tournament-payouts.proof', $payout))->assertOk();
        $this->actingAs($this->eoUser)->get(route('tournament-payouts.proof', $payout))->assertForbidden();
    }

    public function test_admin_batalkan_turnamen_peserta_lunas_masuk_antrean_refund(): void
    {
        $t = $this->tournament();
        $paid = $this->paidRegistration($t, 1);
        $player = User::factory()->player()->create(['phone' => '6281399999999', 'phone_verified_at' => now()]);
        $unpaid = app(TournamentRegistrationService::class)->register($player, $t, ['team_name' => 'Tim Belum', 'members' => ['A', 'B']]);

        app(TournamentService::class)->cancel($this->admin, $t, 'Venue banjir');

        $this->assertSame(RegistrationStatus::NeedsRefund, $paid->fresh()->status);
        $this->assertSame(PaymentStatus::RefundDue, $paid->payment->fresh()->status);
        $this->assertSame(RegistrationStatus::Cancelled, $unpaid->fresh()->status);
        $this->assertSame(PaymentStatus::Void, $unpaid->payment->fresh()->status);
        $this->assertSame(2, WaMessage::where('type', WaMessageType::TournamentUpdate)->count());

        Filament::setCurrentPanel('admin');
        $amount = $paid->fresh()->refundableAmount();
        $this->assertSame($paid->payment->amount, $amount);
        Livewire::actingAs($this->admin)->test(ListTournamentRegistrations::class)
            ->assertSet('activeTab', 'refund')
            ->assertCanSeeTableRecords([$paid])
            ->callTableAction('markRefunded', $paid, ['amount' => $amount, 'note' => 'BCA 999'])
            ->assertHasNoTableActionErrors();

        $paid->refresh();
        $this->assertSame(RegistrationStatus::Refunded, $paid->status);
        $this->assertSame($amount, $paid->refund_amount);
        $this->assertSame(1, WaMessage::where('type', WaMessageType::TournamentRefunded)->count());
        $this->assertSame(0, TournamentRegistration::awaitingRefund()->count());
    }

    public function test_peserta_ditolak_setelah_bayar_harus_direfund_sebelum_eo_dicairkan(): void
    {
        $t = $this->tournament(['manual_approval' => true]);
        $regs = app(TournamentRegistrationService::class);
        foreach (range(1, 3) as $i) {
            $r = $this->paidRegistration($t, $i);
            $i < 3 ? $regs->approve($this->eoUser, $r) : $regs->decline($this->eoUser, $r, 'Level belum sesuai');
        }
        $declined = TournamentRegistration::where('status', RegistrationStatus::Declined)->first();
        $this->assertTrue($declined->isAwaitingRefund());

        $this->finish($t);
        $orgPayout = $t->payouts()->where('recipient', 'organizer')->first();
        $this->assertSame(2 * 200000 - 2 * 10000 - 300000, $orgPayout->amount);

        try {
            app(TournamentPayoutService::class)->markTransferred($orgPayout, $this->admin, 'x.jpg');
            $this->fail('Refund belum diproses');
        } catch (TournamentException $e) {
            $this->assertStringContainsString('refund', $e->getMessage());
        }

        app(TournamentPayoutService::class)->markRefunded($declined, $this->admin, $declined->refundableAmount());
        app(TournamentPayoutService::class)->markTransferred($orgPayout, $this->admin, 'x.jpg');
        $this->assertTrue($orgPayout->fresh()->isTransferred());
    }

    public function test_ringkasan_dana_tampil_di_panel_penyelenggara_dan_laporan_csv(): void
    {
        $t = $this->tournament();
        $this->paidRegistration($t, 1);

        Filament::setCurrentPanel('penyelenggara');
        Livewire::actingAs($this->eoUser)->test(ViewTournament::class, ['record' => $t->slug])
            ->assertOk()
            ->assertSee('Ringkasan dana')
            ->assertSee('Bagian penyelenggara')
            ->assertSee('Cair setelah turnamen selesai');

        Filament::setCurrentPanel('admin');
        Livewire::actingAs($this->admin)->test(ListTournamentPayouts::class)
            ->callAction('report')
            ->assertFileDownloaded();
    }
}
