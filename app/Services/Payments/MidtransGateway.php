<?php

namespace App\Services\Payments;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Midtrans Core API, payment_type qris.
 * Webhook: Payment Notification URL di dashboard Midtrans → {APP_URL}/webhooks/payment/midtrans
 */
class MidtransGateway implements QrisGateway
{
    public function __construct(
        private string $serverKey,
        private bool $production = false,
        private string $acquirer = 'gopay',
        private int $timeout = 15,
    ) {}

    public function name(): string
    {
        return 'midtrans';
    }

    public function label(): string
    {
        return 'Midtrans ('.($this->production ? 'produksi' : 'sandbox').')';
    }

    public function createCharge(string $orderId, int $amount, CarbonInterface $expiresAt): QrisCharge
    {
        $minutes = max(1, (int) ceil(now()->diffInSeconds($expiresAt, false) / 60));

        $body = $this->send(fn (PendingRequest $http) => $http->post('/v2/charge', [
            'payment_type' => 'qris',
            'transaction_details' => ['order_id' => $orderId, 'gross_amount' => $amount],
            'qris' => ['acquirer' => $this->acquirer],
            'custom_expiry' => ['expiry_duration' => $minutes, 'unit' => 'minute'],
        ]));

        if (! in_array((string) ($body['status_code'] ?? ''), ['200', '201'], true)) {
            throw new PaymentGatewayException('Midtrans menolak tagihan QRIS: '.($body['status_message'] ?? 'tanpa pesan'));
        }

        $qrUrl = collect($body['actions'] ?? [])->firstWhere('name', 'generate-qr-code')['url'] ?? null;

        if (blank($body['qr_string'] ?? null) && blank($qrUrl)) {
            throw new PaymentGatewayException('Midtrans tidak mengembalikan kode QR.');
        }

        return new QrisCharge(
            reference: $orderId,
            qrString: $body['qr_string'] ?? null,
            qrUrl: $qrUrl,
            expiresAt: isset($body['expiry_time'])
                ? CarbonImmutable::parse($body['expiry_time'], 'Asia/Jakarta')
                : CarbonImmutable::instance($expiresAt),
        );
    }

    public function parseNotification(Request $request): GatewayNotification
    {
        $data = $request->json()->all();
        $orderId = (string) ($data['order_id'] ?? '');
        $expected = hash('sha512', $orderId.($data['status_code'] ?? '').($data['gross_amount'] ?? '').$this->serverKey);

        if ($orderId === '' || ! hash_equals($expected, (string) ($data['signature_key'] ?? ''))) {
            throw new InvalidSignatureException('Signature Midtrans tidak cocok.');
        }

        return $this->toNotification($data);
    }

    public function status(string $orderId): GatewayNotification
    {
        $data = $this->send(fn (PendingRequest $http) => $http->get('/v2/'.rawurlencode($orderId).'/status'));

        if ((string) ($data['status_code'] ?? '') === '404') {
            return new GatewayNotification($orderId, GatewayNotification::PENDING, 0);
        }

        return $this->toNotification($data + ['order_id' => $orderId]);
    }

    /** @param array<string, mixed> $data */
    private function toNotification(array $data): GatewayNotification
    {
        $status = match ($data['transaction_status'] ?? null) {
            'settlement', 'capture' => GatewayNotification::PAID,
            'expire' => GatewayNotification::EXPIRED,
            'deny', 'cancel', 'failure' => GatewayNotification::FAILED,
            default => GatewayNotification::PENDING,
        };

        return new GatewayNotification(
            orderId: (string) $data['order_id'],
            status: $status,
            amount: (int) round((float) ($data['gross_amount'] ?? 0)),
            transactionId: $data['transaction_id'] ?? null,
        );
    }

    /**
     * @param  callable(PendingRequest): Response  $call
     * @return array<string, mixed>
     */
    private function send(callable $call): array
    {
        if (blank($this->serverKey)) {
            throw new PaymentGatewayException('MIDTRANS_SERVER_KEY belum diisi.');
        }

        $http = Http::baseUrl($this->production ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com')
            ->withBasicAuth($this->serverKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout($this->timeout);

        try {
            $response = $call($http);
        } catch (ConnectionException $e) {
            throw new PaymentGatewayException('Tidak bisa terhubung ke Midtrans: '.$e->getMessage(), previous: $e);
        }

        if ($response->serverError()) {
            throw new PaymentGatewayException('Midtrans sedang bermasalah (HTTP '.$response->status().').');
        }

        return (array) $response->json();
    }
}
