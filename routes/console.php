<?php

use Illuminate\Support\Facades\Schedule;

// Jalankan di server: * * * * * php /path/artisan schedule:run
Schedule::command('bookings:release-expired')->everyMinute()->withoutOverlapping();
