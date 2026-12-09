<?php

return [
    // Lama slot dikunci selama pemain menyelesaikan pembayaran.
    'hold_minutes' => (int) env('BOOKING_HOLD_MINUTES', 15),

    // Berapa hari ke depan grid slot bisa dibooking (termasuk hari ini).
    'days_ahead' => 14,

    // Maksimal jam berurutan dalam satu booking.
    'max_hours' => 4,

    // Biaya layanan per booking online (dibayar pemain).
    'service_fee' => 3000,

    // Komisi platform untuk booking dari pelanggan baru (sumber "platform").
    'commission_rate' => 0.05,

    // Lama cookie penanda pelanggan lama dari link khusus venue.
    'referral_cookie_days' => 30,
];
