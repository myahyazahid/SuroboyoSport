<?php

namespace Tests\Feature;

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
use App\Filament\Admin\Resources\TournamentRegistrations\Pages\ListTournamentRegistrations;
use App\Livewire\Pages\Tournaments\RegistrationShow;
use App\Livewire\Pages\Tournaments\TournamentRegister;
use App\Models\Court;
use App\Models\Organizer;
use App\Models\Payment;
use App\Models\Tournament;
use App\Models\TournamentRegistration;
use App\Models\User;
use App\Models\WaMessage;
use App\Services\QrisGateway;
use App\Services\TournamentRegistrationService;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TournamentRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private Court $court;

    private User $admin;

    private User $eoUser;

    private Organizer $organizer;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        Storage::fake('local');
        $this->travelTo(CarbonImmutable::parse('2026-12-10 09:00'));
        config(['payment.gateway' => 'fake']);
        $this->app->forgetInstance(QrisGateway::class);
        $this->court = Court::factory()->openDaily(8, 23)->create();
        $this->admin = User::factory()->admin()->create();
        $this->eoUser = User::factory()->create(['role' => UserRole::Organizer]);
        $this->organizer = Organizer::create([
            'user_id' => $this->eoUser->id, 'name' => 'Arek Futsal', 'phone' => '6281234500000',
            'status' => OrganizerStatus::Verified, 'verified_at' => now(),
        ]);
    }

    private function service(): TournamentRegistrationService
    {
        return app(TournamentRegistrationService::class);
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
            'participant_type' => ParticipantType::Pair,
            'min_members' => 2,
            'max_members' => 2,
            'max_participants' => 2,
            'format' => TournamentFormat::Knockout,
            'entry_fee' => 100000,
            'registration_closes_on' => '2026-12-18',
            'court_ids' => [$this->court->id],
            'schedule' => [['date' => '2026-12-20', 'start_hour' => 8, 'end_hour' => 17]],
            'status' => TournamentStatus::Open,
        ]);
    }

    private function player(string $phone = '6281111111111'): User
    {
        return User::factory()->player()->create(['phone' => $phone, 'phone_verified_at' => now()]);
    }

    private function register(Tournament $t, ?User $player = null, string $team = 'Duo Gubeng'): TournamentRegistration
    {
        return $this->service()->register($player ?? $this->player(), $t, ['team_name' => $team, 'members' => ['Andi', 'Budi']]);
    }

    private function fakeWebhook(Payment $payment)
    {
        $body = json_encode(['order_id' => $payment->gateway_reference, 'status' => 'paid', 'amount' => $payment->amount]);

        return $this->call('POST', '/webhooks/payment/fake', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_FAKE_SIGNATURE' => hash_hmac('sha256', $body, config('app.key')),
        ], $body);
    }

    public function test_daftar_berbayar_membuat_tagihan_dengan_fee_layanan_dan_komisi(): void
    {
        $reg = $this->register($this->tournament());

        $this->assertSame(RegistrationStatus::AwaitingPayment, $reg->status);
        $this->assertSame(100000, $reg->entry_fee);
        $this->assertSame(3000, $reg->service_fee);
        $this->assertSame(103000, $reg->total);
        $this->assertSame(5000, $reg->commission);
        $this->assertSame(['Andi', 'Budi'], $reg->members);
        $this->assertStringStartsWith('TR', $reg->code);
        $payment = $reg->payment;
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertSame(103000 + $payment->unique_code, $payment->amount);
        $this->assertTrue($reg->expires_at->equalTo(now()->addMinutes(30)));
    }

    public function test_daftar_gratis_langsung_terkonfirmasi_atau_menunggu_persetujuan(): void
    {
        $reg = $this->register($this->tournament(['entry_fee' => 0]));
        $this->assertSame(RegistrationStatus::Confirmed, $reg->status);
        $this->assertSame(0, $reg->total);
        $this->assertNull($reg->payment);
        $this->assertSame(1, WaMessage::where('type', WaMessageType::TournamentRegistered)->count());

        $manual = $this->register($this->tournament(['entry_fee' => 0, 'manual_approval' => true]), $this->player('6282222222222'));
        $this->assertSame(RegistrationStatus::AwaitingApproval, $manual->status);
    }

    public function test_wajib_wa_terverifikasi_dan_jumlah_anggota_sesuai(): void
    {
        $t = $this->tournament();
        $unverified = User::factory()->player()->create(['phone' => '6283333333333', 'phone_verified_at' => null]);

        try {
            $this->register($t, $unverified);
            $this->fail('Harus ditolak');
        } catch (TournamentException $e) {
            $this->assertStringContainsString('verifikasi nomor WhatsApp', $e->getMessage());
        }

        $this->expectException(TournamentException::class);
        $this->service()->register($this->player(), $t, ['team_name' => 'Solo', 'members' => ['Andi']]);
    }

    public function test_kuota_penuh_daftar_ganda_dan_nama_kembar_ditolak(): void
    {
        $t = $this->tournament();
        $p1 = $this->player();
        $this->register($t, $p1);

        foreach ([
            [$p1, 'Tim Lain', 'sudah mendaftar'],
            [$this->player('6282222222222'), 'duo gubeng', 'sudah dipakai'],
        ] as [$player, $team, $msg]) {
            try {
                $this->register($t, $player, $team);
                $this->fail("Harus ditolak: {$msg}");
            } catch (TournamentException $e) {
                $this->assertStringContainsString($msg, $e->getMessage());
            }
        }

        $this->register($t, $this->player('6283333333333'), 'Tim Dua');
        $this->assertSame(0, $t->fresh()->remainingSpots());

        $this->expectExceptionMessage('Kuota peserta sudah penuh');
        $this->register($t, $this->player('6284444444444'), 'Tim Tiga');
    }

    public function test_hold_kedaluwarsa_dilepas_oleh_tick_dan_kuota_kembali(): void
    {
        $t = $this->tournament(['max_participants' => 1]);
        $reg = $this->register($t);
        $this->assertSame(0, $t->fresh()->remainingSpots());

        $this->travel(31)->minutes();
        $this->artisan('tournaments:tick')->assertSuccessful();

        $this->assertSame(RegistrationStatus::Expired, $reg->fresh()->status);
        $this->assertSame(PaymentStatus::Void, $reg->payment->fresh()->status);
        $this->assertSame(1, $t->fresh()->remainingSpots());
    }

    public function test_tick_menutup_pendaftaran_lalu_menandai_berjalan(): void
    {
        $t = $this->tournament();

        $this->travelTo(CarbonImmutable::parse('2026-12-19 00:05'));
        $this->artisan('tournaments:tick');
        $this->assertSame(TournamentStatus::RegistrationClosed, $t->fresh()->status);

        $this->travelTo(CarbonImmutable::parse('2026-12-20 00:05'));
        $this->artisan('tournaments:tick');
        $this->assertSame(TournamentStatus::Ongoing, $t->fresh()->status);
    }

    public function test_bukti_transfer_disetujui_admin_lalu_peserta_terkonfirmasi(): void
    {
        $reg = $this->register($this->tournament());

        $this->service()->submitProof($reg, UploadedFile::fake()->image('bukti.jpg'));
        $this->assertSame(RegistrationStatus::AwaitingVerification, $reg->fresh()->status);
        $this->assertSame(PaymentStatus::Submitted, $reg->payment->fresh()->status);

        // Setelah bukti masuk, hold tidak dilepas walau lewat batas waktu.
        $this->travel(2)->hours();
        $this->artisan('tournaments:tick');
        $this->assertSame(RegistrationStatus::AwaitingVerification, $reg->fresh()->status);

        $this->service()->approvePayment($reg, $this->admin);
        $reg->refresh();
        $this->assertSame(RegistrationStatus::Confirmed, $reg->status);
        $this->assertNotNull($reg->paid_at);
        $this->assertSame(PaymentStatus::Approved, $reg->payment->status);
    }

    public function test_bukti_ditolak_admin_mengembalikan_ke_tunggu_bayar(): void
    {
        $reg = $this->register($this->tournament());
        $this->service()->submitProof($reg, UploadedFile::fake()->image('bukti.jpg'));

        $this->service()->rejectPayment($reg, $this->admin, 'Nominal tidak sesuai');

        $this->assertNotSame(RegistrationStatus::Confirmed, $reg->fresh()->status);
        $this->assertSame(1, WaMessage::where('type', WaMessageType::TournamentPaymentRejected)->count());
    }

    public function test_qris_webhook_menandai_lunas_sekali_saja(): void
    {
        $reg = $this->register($this->tournament(['manual_approval' => true]));
        $payment = $this->service()->startQris($reg);

        $this->assertSame(103000, $payment->amount);
        $this->assertSame(PaymentStatus::Void, Payment::where('tournament_registration_id', $reg->id)->where('method', 'manual')->first()->status);

        $this->fakeWebhook($payment)->assertOk()->assertJson(['result' => 'paid']);
        $this->fakeWebhook($payment)->assertOk()->assertJson(['result' => 'duplicate']);

        $this->assertSame(RegistrationStatus::AwaitingApproval, $reg->fresh()->status);
        $this->assertSame(1, WaMessage::where('type', WaMessageType::TournamentRegistered)->count());
    }

    public function test_bayar_telat_setelah_kuota_diambil_perlu_refund(): void
    {
        $t = $this->tournament(['max_participants' => 1]);
        $reg = $this->register($t);
        $payment = $this->service()->startQris($reg);

        $this->travel(31)->minutes();
        $this->artisan('tournaments:tick');
        $this->register($t, $this->player('6282222222222'), 'Tim Cepat');

        $this->fakeWebhook($payment)->assertJson(['result' => 'refund_due']);

        $this->assertSame(RegistrationStatus::NeedsRefund, $reg->fresh()->status);
        $this->assertSame(PaymentStatus::RefundDue, $payment->fresh()->status);
    }

    public function test_bayar_telat_diterima_kalau_kuota_masih_ada(): void
    {
        $t = $this->tournament();
        $reg = $this->register($t);
        $payment = $this->service()->startQris($reg);

        $this->travel(31)->minutes();
        $this->artisan('tournaments:tick');
        $this->fakeWebhook($payment)->assertJson(['result' => 'paid']);

        $this->assertSame(RegistrationStatus::Confirmed, $reg->fresh()->status);
    }

    public function test_penyelenggara_menyetujui_atau_menolak_pendaftar(): void
    {
        $t = $this->tournament(['entry_fee' => 0, 'manual_approval' => true]);
        $a = $this->register($t, $this->player(), 'Tim A');
        $b = $this->register($t, $this->player('6282222222222'), 'Tim B');

        $this->service()->approve($this->eoUser, $a);
        $this->assertSame(RegistrationStatus::Confirmed, $a->fresh()->status);

        $this->service()->decline($this->eoUser, $b, 'Level belum sesuai');
        $this->assertSame(RegistrationStatus::Declined, $b->fresh()->status);
        $this->assertSame(1, WaMessage::where('type', WaMessageType::TournamentDeclined)->count());

        $stranger = User::factory()->create(['role' => UserRole::Organizer]);
        $this->expectException(TournamentException::class);
        $this->service()->approve($stranger, $b);
    }

    public function test_halaman_pemain_tampil_dan_turnamen_draft_404(): void
    {
        $t = $this->tournament();
        $draft = $this->tournament(['title' => 'Draft Cup', 'status' => TournamentStatus::Draft]);

        $this->get('/')->assertOk()->assertSee('Rungkut Futsal Cup');
        $this->get('/turnamen')->assertOk()->assertSee('Rungkut Futsal Cup')->assertDontSee('Draft Cup');
        $this->get("/turnamen/{$t->slug}")->assertOk()->assertSee('Rp100.000');
        $this->get("/turnamen/{$draft->slug}")->assertNotFound();
        $this->get("/turnamen/{$t->slug}/daftar")->assertOk()->assertSee('Masuk dulu untuk mendaftar');
    }

    public function test_form_daftar_lalu_halaman_pembayaran_hanya_untuk_pemiliknya(): void
    {
        $t = $this->tournament();
        $player = $this->player();

        Livewire::actingAs($player)->test(TournamentRegister::class, ['tournament' => $t])
            ->set('teamName', 'Duo Gubeng')
            ->set('members', ['Andi', 'Budi'])
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect();

        $reg = TournamentRegistration::firstOrFail();
        $this->actingAs($player)->get("/pendaftaran/{$reg->code}")->assertOk()->assertSee($reg->code)->assertSee('Duo Gubeng');
        $this->actingAs($this->player('6282222222222'))->get("/pendaftaran/{$reg->code}")->assertNotFound();

        Livewire::actingAs($player)->test(RegistrationShow::class, ['registration' => $reg])->call('cancel');
        $this->assertSame(RegistrationStatus::Cancelled, $reg->fresh()->status);

        $this->actingAs($player)->get('/booking?tab=turnamen')->assertOk()->assertSee('Rungkut Futsal Cup');
    }

    public function test_admin_melihat_antrean_verifikasi_pendaftaran(): void
    {
        $reg = $this->register($this->tournament());
        $this->service()->submitProof($reg, UploadedFile::fake()->image('bukti.jpg'));

        Filament::setCurrentPanel('admin');
        Livewire::actingAs($this->admin)->test(ListTournamentRegistrations::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$reg]);
    }
}
