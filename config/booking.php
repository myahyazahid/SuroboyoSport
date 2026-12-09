<?php

return [
    // Lama slot dikunci selama pemain menyelesaikan pembayaran.
    'hold_minutes' => (int) env('BOOKING_HOLD_MINUTES', 15),

    // Target waktu admin memverifikasi bukti transfer. Selama menunggu, slot tetap dipegang
    // (pemain sudah membayar), dan booking yang melewati batas ditandai merah di antrean admin.
    'verification_minutes' => (int) env('BOOKING_VERIFICATION_MINUTES', 60),

    // Kode unik 1..N ditambahkan ke nominal transfer supaya admin mudah mencocokkan mutasi.
    'unique_code_max' => 499,

    // Berapa hari ke depan grid slot bisa dibooking (termasuk hari ini).
    'days_ahead' => 14,

    // Berapa hari ke depan staf venue bisa mencatat booking offline / blokir slot.
    'venue_days_ahead' => 60,

    // Maksimal jam berurutan dalam satu booking.
    'max_hours' => 4,

    // Biaya layanan per booking online (dibayar pemain).
    'service_fee' => 3000,

    // Komisi platform untuk booking dari pelanggan baru (sumber "platform").
    'commission_rate' => 0.05,

    // Lama cookie penanda pelanggan lama dari link khusus venue.
    'referral_cookie_days' => 30,
];
