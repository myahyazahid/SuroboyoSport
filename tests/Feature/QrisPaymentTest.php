<?php

namespace Tests\Feature;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\WaMessageType;
use App\Filament\Admin\Pages\PaymentSettings;
use App\Filament\Admin\Resources\Bookings\Pages\ViewBooking;
use App\Livewire\Booking\SlotPicker;
use App\Livewire\Pages\BookingShow;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Models\WaMessage;
use App\Services\BookingService;
use App\Services\Payments\QrisGateway;
use App\Services\PaymentService;
use App\Services\QrisPaymentService;
use App\Support\PaymentMethods;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class QrisPaymentTest extends TestCase
{
    use RefreshDatabase;

    private Court $court;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Queue::fake();
        $this->travelTo(CarbonImmutable::parse('2026-12-09 09:30'));
        $this->court = Court::factory()->openDaily(8, 23)->create(['base_price' => 100000]);
        $this->court->venue->update(['whatsapp' => '081122223333']);
        $this->admin = User::factory()->admin()->create();
        $this->useGateway('fake');
    }

    private function useGateway(string $name, array $extra = []): void
    {
        config(['payment.gateway' => $name] + $extra);
        $this->app->forgetInstance(QrisGateway::class);
    }

    private function book(array $hours = [19], string $phone = '6281234567890'): Booking
    {
        return app(BookingService::class)->create($this->court, CarbonImmutable::parse('2026-12-10'), $hours, 'Budi', $phone, BookingSource::Platform);
    }

    private function fakeWebhook(Payment $payment, string $status = 'paid', ?int $amount = null, ?string $signature = null)
    {
        $body = json_encode(['order_id' => $payment->gateway_reference, 'status' => $status, 'amount' => $amount ?? $payment->amount]);

        return $this->call('POST', '/webhooks/payment/fake', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_FAKE_SIGNATURE' => $signature ?? hash_hmac('sha256', $body, config('app.key')),
        ], $body);
    }

    public function test_start_creates_qris_without_unique_code_and_voids_manual_bill(): void
    {
        $booking = $this->book();
        $manual = $booking->payment;
        $this->assertSame(PaymentMethod::Manual, $manual->method);

        $payment = app(QrisPaymentService::class)->start($booking);

        $this->assertSame(PaymentMethod::Gateway, $payment->method);
        $this->assertSame('fake', $payment->gateway);
        $this->assertSame($booking->total, $payment->amount);
        $this->assertSame(0, $payment->unique_code);
        $this->assertSame($booking->code.'-'.$payment->id, $payment->gateway_reference);
        $this->assertTrue($payment->hasActiveQr());
        $this->assertSame(PaymentStatus::Void, $manual->fresh()->status);

        // Dipanggil lagi: QR yang sama dipakai ulang, tidak buat tagihan baru.
        $this->assertSame($payment->id, app(QrisPaymentService::class)->start($booking->fresh())->id);
    }

    public function test_webhook_marks_booking_paid_once_even_if_sent_twice(): void
    {
        $booking = $this->book();
        $payment = app(QrisPaymentService::class)->start($booking);

        $this->fakeWebhook($payment)->assertOk()->assertJson(['result' => 'paid']);
        $this->fakeWebhook($payment)->assertOk()->assertJson(['result' => 'duplicate']);

        $booking->refresh();
        $this->assertSame(BookingStatus::Paid, $booking->status);
        $this->assertSame(PaymentStatus::Approved, $payment->fresh()->status);
        $this->assertNotNull($payment->fresh()->paid_at);
        $this->assertSame(1, WaMessage::where('type', WaMessageType::BookingPaid)->count());
        $this->assertSame(1, WaMessage::where('type', WaMessageType::VenueNewBooking)->count());
    }

    public function test_webhook_with_bad_signature_or_unknown_gateway_is_rejected(): void
    {
        $payment = app(QrisPaymentService::class)->start($this->book());

        $this->fakeWebhook($payment, signature: 'palsu')->assertForbidden();
        $this->postJson('/webhooks/payment/midtrans', [])->assertNotFound();
        $this->assertSame(BookingStatus::AwaitingPayment, $payment->booking->fresh()->status);
    }

    public function test_underpaid_amount_does_not_mark_paid(): void
    {
        $payment = app(QrisPaymentService::class)->start($this->book());

        $this->fakeWebhook($payment, amount: 1000)->assertJson(['result' => 'amount_mismatch']);
        $this->assertSame(BookingStatus::AwaitingPayment, $payment->booking->fresh()->status);
    }

    public function test_expired_notification_voids_payment_only(): void
    {
        $payment = app(QrisPaymentService::class)->start($this->book());

        $this->fakeWebhook($payment, status: 'expired')->assertJson(['result' => 'voided']);
        $this->assertSame(PaymentStatus::Void, $payment->fresh()->status);
        $this->assertSame(BookingStatus::AwaitingPayment, $payment->booking->fresh()->status);
    }

    public function test_late_payment_reclaims_slot_if_still_free(): void
    {
        $booking = $this->book([19, 20]);
        $payment = app(QrisPaymentService::class)->start($booking);

        $this->travel(16)->minutes();
        app(BookingService::class)->releaseExpiredHolds();
        $this->assertSame(BookingStatus::Expired, $booking->fresh()->status);
        $this->assertSame(0, $booking->slots()->count());

        $this->fakeWebhook($payment)->assertJson(['result' => 'paid']);

        $booking->refresh();
        $this->assertSame(BookingStatus::Paid, $booking->status);
        $this->assertSame([19, 20], $booking->slots()->orderBy('start_hour')->pluck('start_hour')->all());
        $this->assertSame($booking->court_price, (int) $booking->slots()->sum('price'));
    }

    public function test_late_payment_after_slot_taken_needs_refund(): void
    {
        $booking = $this->book();
        $payment = app(QrisPaymentService::class)->start($booking);

        $this->travel(16)->minutes();
        $other = $this->book([19], '6289999999999'); // slot dilepas lalu diambil orang lain

        $this->fakeWebhook($payment)->assertJson(['result' => 'refund_due']);

        $booking->refresh();
        $this->assertSame(BookingStatus::NeedsRefund, $booking->status);
        $this->assertSame(PaymentStatus::RefundDue, $payment->fresh()->status);
        $this->assertTrue($booking->hasRefundDue());
        $this->assertSame(BookingStatus::AwaitingPayment, $other->fresh()->status);
        $this->assertSame(1, WaMessage::where('type', WaMessageType::LatePayment)->count());

        // Admin mengembalikan uang lalu mencatat refund.
        app(PaymentService::class)->refund($booking, $this->admin, $payment->amount, 'Dikembalikan ke DANA');
        $this->assertSame(BookingStatus::Refunded, $booking->fresh()->status);
        $this->assertFalse($booking->fresh()->hasRefundDue());
    }

    public function test_double_payment_keeps_booking_paid_and_flags_refund(): void
    {
        $booking = $this->book();
        $first = app(QrisPaymentService::class)->start($booking);
        $manual = app(QrisPaymentService::class)->switchToManual($booking->fresh());
        $this->assertSame(PaymentStatus::Void, $first->fresh()->status);
        $this->assertGreaterThan(0, $manual->unique_code);

        app(PaymentService::class)->submitProof($booking->fresh(), UploadedFile::fake()->image('b.jpg'));
        app(PaymentService::class)->approve($booking->fresh(), $this->admin);

        // QR lama ternyata tetap dibayar.
        $this->fakeWebhook($first)->assertJson(['result' => 'refund_due']);
        $this->assertSame(BookingStatus::Paid, $booking->fresh()->status);
        $this->assertTrue($booking->fresh()->hasRefundDue());

        Filament::setCurrentPanel('admin');
        $this->actingAs($this->admin);
        Livewire::test(ViewBooking::class, ['record' => $booking->getRouteKey()])
            ->assertSee('Perlu dikembalikan')
            ->callAction('resolveDuplicate', ['note' => 'Balik ke DANA'])
            ->assertHasNoActionErrors();
        $this->assertFalse($booking->fresh()->hasRefundDue());
        $this->assertSame(BookingStatus::Paid, $booking->fresh()->status);
    }

    public function test_midtrans_charge_signature_and_status_sync(): void
    {
        $this->useGateway('midtrans', ['payment.midtrans.server_key' => 'SB-Mid-server-xyz']);
        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201', 'transaction_status' => 'pending', 'qr_string' => '00020101021226...',
                'actions' => [['name' => 'generate-qr-code', 'method' => 'GET', 'url' => 'https://api.sandbox.midtrans.com/qr.png']],
            ]),
            'api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'status_code' => '200', 'transaction_status' => 'settlement', 'gross_amount' => '103000.00', 'transaction_id' => 'trx-1',
            ]),
        ]);

        $booking = $this->book();
        $payment = app(QrisPaymentService::class)->start($booking);
        $this->assertSame('00020101021226...', $payment->qr_string);
        Http::assertSent(fn ($r) => $r->url() === 'https://api.sandbox.midtrans.com/v2/charge'
            && $r['payment_type'] === 'qris' && $r['transaction_details']['gross_amount'] === 103000
            && $r['custom_expiry']['unit'] === 'minute' && $r->hasHeader('Authorization', 'Basic '.base64_encode('SB-Mid-server-xyz:')));

        // Signature salah ditolak.
        $payload = ['order_id' => $payment->gateway_reference, 'status_code' => '200', 'gross_amount' => '103000.00', 'transaction_status' => 'settlement'];
        $this->postJson('/webhooks/payment/midtrans', $payload + ['signature_key' => 'x'])->assertForbidden();

        // Halaman booking yang terbuka mengecek status langsung (webhook belum datang).
        Livewire::test(BookingShow::class, ['booking' => $booking])->call('refreshStatus');
        $this->assertSame(BookingStatus::Paid, $booking->fresh()->status);

        // Webhook datang belakangan: signature benar, tidak diproses ulang.
        $signature = hash('sha512', $payment->gateway_reference.'200'.'103000.00'.'SB-Mid-server-xyz');
        $this->postJson('/webhooks/payment/midtrans', $payload + ['signature_key' => $signature])
            ->assertOk()->assertJson(['result' => 'duplicate']);
        $this->assertSame(1, WaMessage::where('type', WaMessageType::BookingPaid)->count());
    }

    public function test_checkout_offers_both_methods_and_falls_back_when_gateway_fails(): void
    {
        $this->court->venue->refresh();

        Livewire::test(SlotPicker::class, ['venue' => $this->court->venue])
            ->assertSet('method', 'gateway')
            ->call('selectDate', '2026-12-10')->call('pickHour', 19)->call('openCheckout')
            ->assertSee('QRIS otomatis')->assertSee('Transfer manual')
            ->set('name', 'Budi')->set('phone', '081234567890')
            ->call('book')->assertRedirect();
        $this->assertTrue(Booking::latest('id')->first()->payment->hasActiveQr());

        // Gateway error: booking tetap jadi dengan tagihan manual.
        $this->useGateway('midtrans', ['payment.midtrans.server_key' => 'SB-Mid-server-xyz']);
        Http::fake(['*' => Http::response([], 500)]);
        Livewire::test(SlotPicker::class, ['venue' => $this->court->venue])
            ->call('selectDate', '2026-12-10')->call('pickHour', 20)->call('openCheckout')
            ->set('name', 'Budi')->set('phone', '081234567890')
            ->call('book')->assertRedirect();
        $booking = Booking::latest('id')->first();
        $this->assertSame(PaymentMethod::Manual, $booking->payment->method);
        $this->assertSame(BookingStatus::AwaitingPayment, $booking->status);
    }

    public function test_admin_can_switch_methods_but_not_both_off(): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAs($this->admin);

        Livewire::test(PaymentSettings::class)
            ->set('data.gateway_enabled', false)->set('data.manual_enabled', false)->call('save');
        $this->assertTrue(PaymentMethods::qrisEnabled());

        Livewire::test(PaymentSettings::class)
            ->set('data.gateway_enabled', false)->set('data.manual_enabled', true)->call('save');
        $this->assertFalse(PaymentMethods::qrisEnabled());
        $this->assertFalse(PaymentMethods::both());

        Livewire::test(SlotPicker::class, ['venue' => $this->court->venue])
            ->assertSet('method', 'manual')
            ->call('selectDate', '2026-12-10')->call('pickHour', 19)->call('openCheckout')
            ->assertDontSee('Disarankan');

        // Manual dimatikan, QRIS hidup: manual tidak muncul lagi.
        Setting::putMany(['payment.gateway_enabled' => '1', 'payment.manual_enabled' => '0']);
        $this->assertFalse(PaymentMethods::manualEnabled());

        // Gateway belum dikonfigurasi: manual selalu jadi cadangan.
        $this->useGateway('none');
        $this->assertTrue(PaymentMethods::manualEnabled());
    }

    public function test_booking_page_shows_qr_and_simulated_payment_in_local(): void
    {
        $booking = $this->book();
        app(QrisPaymentService::class)->start($booking);

        Livewire::test(BookingShow::class, ['booking' => $booking->fresh()])
            ->assertSee('QRIS otomatis')
            ->assertSee('Simulasikan bayar')
            ->assertDontSee('Unggah bukti transfer')
            ->call('simulatePaid')
            ->assertSee('Pembayaran lunas');
    }

    public function test_check_status_button_reports_pending_then_paid(): void
    {
        $booking = $this->book();
        app(QrisPaymentService::class)->start($booking);

        $page = Livewire::test(BookingShow::class, ['booking' => $booking->fresh()])
            ->assertSee('Cek status pembayaran')
            ->call('checkStatus')
            ->assertSee('Pembayaran belum masuk');

        app(QrisPaymentService::class)->simulatePaid($booking->payment()->first());

        $page->call('checkStatus')->assertSet('statusNotice', null)->assertSee('Pembayaran lunas');
    }
}
