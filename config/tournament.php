<?php

return [
    // Komisi platform dari biaya pendaftaran turnamen (disimpan per turnamen saat dibuat).
    'commission_percent' => (int) env('TOURNAMENT_COMMISSION_PERCENT', 5),

    // Turnamen paling cepat dimainkan sekian hari setelah diajukan, supaya ada waktu
    // untuk persetujuan venue, admin, dan masa pendaftaran.
    'min_days_ahead' => 3,

    // Paling jauh turnamen bisa dijadwalkan.
    'max_days_ahead' => 180,
];
