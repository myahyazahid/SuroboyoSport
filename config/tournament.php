<?php

return [
    // Komisi platform dari biaya pendaftaran turnamen (disimpan per turnamen saat dibuat).
    'commission_percent' => (int) env('TOURNAMENT_COMMISSION_PERCENT', 5),

    // Turnamen paling cepat dimainkan sekian hari setelah diajukan, supaya ada waktu
    // untuk persetujuan venue, admin, dan masa pendaftaran.
    'min_days_ahead' => 3,

    // Paling jauh turnamen bisa dijadwalkan.
    'max_days_ahead' => 180,

    // Lama kuota dikunci untuk pendaftar selama menyelesaikan pembayaran.
    'hold_minutes' => (int) env('TOURNAMENT_HOLD_MINUTES', 30),

    // Biaya layanan per pendaftaran (dibayar pemain). Bisa diubah admin di Pengaturan pembayaran.
    'service_fee' => 3000,
];
