<?php

namespace App\Services\Payments;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Gateway tiruan untuk lokal & tes. QR-nya tidak bisa dibayar sungguhan; pembayaran
 * disimulasikan dengan markPaid() (tombol "Simulasikan bayar" di halaman booking, hanya non-produksi).
 */
class FakeGateway implements QrisGateway
{
    public function name(): string
    {
        return 'fake';
    }

    public function label(): string
    {
        return 'Simulasi (lokal)';
    }

    public function createCharge(string $orderId, int $amount, CarbonInterface $expiresAt): QrisCharge
    {
        return new QrisCharge(
            reference: $orderId,
            qrString: "00020101021226SIMULASI-SUROBOYOSPORT|{$orderId}|{$amount}",
            qrUrl: null,
            expiresAt: CarbonImmutable::instance($expiresAt),
        );
    }

    public function parseNotification(Request $request): GatewayNotification
    {
        $expected = hash_hmac('sha256', $request->getContent(), (string) config('app.key'));

        if (! hash_equals($expected, (string) $request->header('X-Fake-Signature'))) {
            throw new InvalidSignatureException('Signature simulasi tidak cocok.');
        }

        $data = $request->json()->all();

        return new GatewayNotification((string) $data['order_id'], (string) $data['status'], (int) $data['amount']);
    }

    public function status(string $orderId): GatewayNotification
    {
        return Cache::get("fake-qris:$orderId") ?? new GatewayNotification($orderId, GatewayNotification::PENDING, 0);
    }

    public function markPaid(string $orderId, int $amount): GatewayNotification
    {
        $notification = new GatewayNotification($orderId, GatewayNotification::PAID, $amount, 'SIM-'.strtoupper(substr(md5($orderId), 0, 8)));
        Cache::put("fake-qris:$orderId", $notification, now()->addDay());

        return $notification;
    }
}
