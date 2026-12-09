<?php

namespace App\Services\Payments;

use Carbon\CarbonInterface;

final readonly class QrisCharge
{
    public function __construct(
        public string $reference,
        public ?string $qrString,
        public ?string $qrUrl,
        public CarbonInterface $expiresAt,
    ) {}
}
