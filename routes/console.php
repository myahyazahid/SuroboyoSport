<?php

use Illuminate\Support\Facades\Schedule;

// Jalankan di server: * * * * * php /path/artisan schedule:run
Schedule::command('bookings:release-expired')->everyMinute()->withoutOverlapping();
Schedule::command('tournaments:tick')->everyMinute()->withoutOverlapping();

// Tiap Senin pagi: laporan settlement minggu lalu untuk semua venue.
Schedule::command('settlements:generate')->weeklyOn(1, '01:00')->withoutOverlapping();
