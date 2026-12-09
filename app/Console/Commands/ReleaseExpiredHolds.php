<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class ReleaseExpiredHolds extends Command
{
    protected $signature = 'bookings:release-expired';

    protected $description = 'Lepas slot dari booking yang tidak dibayar sampai batas waktu hold';

    public function handle(BookingService $bookings): int
    {
        $count = $bookings->releaseExpiredHolds();
        $this->info("$count booking kedaluwarsa dilepas.");

        return self::SUCCESS;
    }
}
