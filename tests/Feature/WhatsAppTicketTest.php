<?php

namespace Tests\Feature;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\WaMessageStatus;
use App\Enums\WaMessageType;
use App\Filament\Admin\Resources\Bookings\Pages\ViewBooking;
use App\Jobs\SendWhatsAppMessage;
use App\Livewire\Pages\BookingShow;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\WaMessage;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\WhatsApp\GowaGateway;
use App\Services\WhatsApp\WhatsAppException;
use App\Services\WhatsApp\WhatsAppGateway;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class WhatsAppTicketTest extends TestCase
{
    use RefreshDatabase;

    private Court $court;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo(CarbonImmutable::parse('2026-12-09 09:30'));
        $this->court = Court::factory()->openDaily(8, 23)->create(['base_price' => 100000]);
        $this->court->venue->update(['whatsapp' => '0811-2222-3333']);
    }

    private function submitted(array $hours = [19, 20]): Booking
    {
        $booking = app(BookingService::class)->create($this->court, CarbonImmutable::parse('2026-12-10'), $hours, 'Budi', '6281234567890', BookingSource::Platform);
        app(PaymentService::class)->submitProof($booking, UploadedFile::fake()->image('bukti.jpg'));

        return $booking->fresh();
    }

    private function paid(): Booking
    {
        $booking = $this->submitted();
        app(PaymentService::class)->approve($booking, User::factory()->admin()->create());

        return $booking->fresh();
    }

    public function test_every_booking_gets_a_random_ticket_token(): void
    {
        $booking = $this->submitted();

        $this->assertSame(32, strlen($booking->ticket_token));
        $this->assertStringEndsWith('/tiket/'.$booking->ticket_token, $booking->ticketUrl());
    }

    public function test_approval_queues_ticket_wa_to_player_and_new_booking_wa_to_venue(): void
    {
        Queue::fake();
        $booking = $this->paid();

        $player = $booking->waMessages()->where('type', WaMessageType::BookingPaid)->sole();
        $this->assertSame('6281234567890', $player->recipient);
        $this->assertSame(WaMessageStatus::Queued, $player->status);
        $this->assertStringContainsString($booking->code, $player->body);
        $this->assertStringContainsString($booking->ticketUrl(), $player->body);
        $this->assertStringContainsString('Kamis, 10 Des 2026', $player->body);
        $this->assertStringContainsString('19:00–21:00', $player->body);

        $venue = $booking->waMessages()->where('type', WaMessageType::VenueNewBooking)->sole();
        $this->assertSame('6281122223333', $venue->recipient);
        $this->assertStringContainsString('Budi', $venue->body);

        Queue::assertPushed(SendWhatsAppMessage::class, 2);
    }

    public function test_venue_without_whatsapp_number_is_skipped(): void
    {
        Queue::fake();
        $this->court->venue->update(['whatsapp' => null]);

        $booking = $this->paid();

        $this->assertSame([WaMessageType::BookingPaid], $booking->waMessages->pluck('type')->all());
    }

    public function test_rejection_sends_reason_to_player(): void
    {
        Queue::fake();
        $booking = $this->submitted();

        app(PaymentService::class)->reject($booking, User::factory()->admin()->create(), 'Nominal transfer tidak sesuai');

        $message = $booking->waMessages()->sole();
        $this->assertSame(WaMessageType::PaymentRejected, $message->type);
        $this->assertStringContainsString('Alasan: Nominal transfer tidak sesuai', $message->body);
    }

    public function test_admin_target_is_notified_of_new_proof_only_when_configured(): void
    {
        Queue::fake();
        $this->assertSame(0, $this->submitted()->waMessages()->count());

        config(['whatsapp.admin_target' => '120363000000000000@g.us']);
        $booking = $this->submitted([8]);

        $message = $booking->waMessages()->sole();
        $this->assertSame(WaMessageType::AdminNewProof, $message->type);
        $this->assertSame('120363000000000000@g.us', $message->recipient);
        $this->assertStringContainsString($booking->code, $message->body);
    }

    public function test_gowa_gateway_posts_message_with_auth_and_device(): void
    {
        config(['whatsapp.driver' => 'gowa', 'whatsapp.gowa' => [
            'url' => 'http://wa.test', 'username' => 'admin', 'password' => 'rahasia', 'device_id' => 'ss-1', 'timeout' => 5,
        ]]);
        $this->app->forgetInstance(WhatsAppGateway::class);
        Http::fake(['wa.test/send/message' => Http::response([
            'code' => 'SUCCESS', 'message' => 'Success', 'results' => ['message_id' => '3EB0ABC', 'status' => 'ok'],
        ])]);

        $booking = $this->paid(); // Queue sync: job langsung jalan.

        $message = $booking->waMessages()->where('type', WaMessageType::BookingPaid)->sole();
        $this->assertSame(WaMessageStatus::Sent, $message->status);
        $this->assertSame('3EB0ABC', $message->provider_message_id);
        $this->assertSame(1, $message->attempts);

        Http::assertSent(fn (Request $r) => $r->url() === 'http://wa.test/send/message'
            && $r['phone'] === '6281234567890@s.whatsapp.net'
            && str_contains($r['message'], $booking->code)
            && $r->hasHeader('X-Device-Id', 'ss-1')
            && $r->hasHeader('Authorization', 'Basic '.base64_encode('admin:rahasia')));
    }

    public function test_gowa_error_is_recorded_and_marked_failed_after_last_try(): void
    {
        Http::fake(['*' => Http::response(['code' => 400, 'message' => 'device not logged in'], 400)]);
        $gateway = new GowaGateway(['url' => 'http://wa.test', 'username' => null, 'password' => null, 'device_id' => null, 'timeout' => 5]);
        $message = WaMessage::create(['type' => WaMessageType::BookingPaid, 'recipient' => '6281234567890', 'body' => 'Halo', 'status' => WaMessageStatus::Queued]);
        $job = new SendWhatsAppMessage($message);

        try {
            $job->handle($gateway);
            $this->fail('Seharusnya melempar exception');
        } catch (WhatsAppException $e) {
            $this->assertStringContainsString('device not logged in', $e->getMessage());
        }

        $this->assertSame(WaMessageStatus::Queued, $message->fresh()->status);
        $this->assertStringContainsString('device not logged in', $message->fresh()->error);

        $job->failed($e);
        $this->assertSame(WaMessageStatus::Failed, $message->fresh()->status);
    }

    public function test_group_and_full_jids_are_passed_through(): void
    {
        $this->assertSame('6281234567890@s.whatsapp.net', GowaGateway::jid('6281234567890'));
        $this->assertSame('120363000@g.us', GowaGateway::jid('120363000@g.us'));
    }

    public function test_ticket_page_shows_qr_for_paid_booking(): void
    {
        $booking = $this->paid();

        $this->get($booking->ticketUrl())
            ->assertOk()
            ->assertSee($booking->code)
            ->assertSee('Lunas · berlaku')
            ->assertSee('<svg', false)
            ->assertSee('Budi');
    }

    public function test_ticket_page_marks_finished_after_play_time(): void
    {
        $booking = $this->paid();
        $this->travelTo(CarbonImmutable::parse('2026-12-10 21:05'));

        $this->get($booking->ticketUrl())->assertOk()->assertSee('Sudah dipakai');
    }

    public function test_ticket_is_not_active_before_payment_and_unknown_token_is_404(): void
    {
        $booking = $this->submitted();

        $this->get($booking->ticketUrl())->assertOk()->assertSee('E-tiket belum aktif')->assertDontSee('Lunas · berlaku');
        $this->get('/tiket/token-asal')->assertNotFound();
        // Kode booking saja tidak bisa membuka tiket.
        $this->get('/tiket/'.$booking->code)->assertNotFound();
    }

    public function test_booking_page_keeps_ticket_available_even_if_wa_fails(): void
    {
        $this->app->instance(WhatsAppGateway::class, new class implements WhatsAppGateway
        {
            public function send(string $to, string $message): ?string
            {
                throw new RuntimeException('GOWA mati');
            }
        });

        try {
            $booking = $this->paid();
        } catch (RuntimeException) {
            // Queue sync melempar error job; di server job dicoba ulang oleh worker.
            $booking = Booking::latest('id')->first();
        }

        $this->assertSame(BookingStatus::Paid, $booking->status);
        Livewire::test(BookingShow::class, ['booking' => $booking])
            ->assertSee('E-tiket kamu')
            ->assertSee($booking->ticketUrl());
    }

    public function test_admin_can_resend_failed_messages(): void
    {
        Queue::fake();
        $booking = $this->paid();
        $booking->waMessages()->update(['status' => WaMessageStatus::Failed, 'error' => 'timeout']);
        Queue::fake();

        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(ViewBooking::class, ['record' => $booking->code])
            ->assertSee('Notifikasi WhatsApp')
            ->assertSee('timeout')
            ->callAction('resendWa');

        $this->assertSame(2, $booking->waMessages()->where('status', WaMessageStatus::Queued)->count());
        Queue::assertPushed(SendWhatsAppMessage::class, 2);
    }
}
