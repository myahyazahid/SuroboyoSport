<?php

namespace App\Services\Payments;

final readonly class GatewayNotification
{
    public const PAID = 'paid';

    public const PENDING = 'pending';

    public const EXPIRED = 'expired';

    public const FAILED = 'failed';

    public function __construct(
        public string $orderId,
        public string $status,
        public int $amount,
        public ?string $transactionId = null,
    ) {}

    public function isPaid(): bool
    {
        return $this->status === self::PAID;
    }
}
