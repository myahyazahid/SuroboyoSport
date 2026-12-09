<?php

namespace App\Services\Payments;

use Carbon\CarbonInterface;
use Illuminate\Http\Request;

/** Payment gateway yang bisa membuat tagihan QRIS dinamis. */
interface QrisGateway
{
    public function name(): string;

    /** Label untuk admin, mis. "Midtrans (sandbox)". */
    public function label(): string;

    /** @throws PaymentGatewayException */
    public function createCharge(string $orderId, int $amount, CarbonInterface $expiresAt): QrisCharge;

    /**
     * Baca & verifikasi notifikasi (webhook) dari gateway.
     *
     * @throws InvalidSignatureException
     */
    public function parseNotification(Request $request): GatewayNotification;

    /**
     * Cek status langsung ke gateway (cadangan kalau webhook telat / tidak sampai).
     *
     * @throws PaymentGatewayException
     */
    public function status(string $orderId): GatewayNotification;
}
