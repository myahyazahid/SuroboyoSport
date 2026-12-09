<?php

return [
    /*
    | Payment gateway untuk QRIS otomatis.
    | none     = hanya transfer manual
    | fake     = simulasi lokal (tombol "Simulasikan bayar" di halaman booking), JANGAN di produksi
    | midtrans = Midtrans Core API (QRIS)
    */
    'gateway' => env('PAYMENT_GATEWAY', 'none'),

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'production' => (bool) env('MIDTRANS_PRODUCTION', false),
        // gopay (default) atau airpay shopee, tergantung acquirer yang aktif di akun Midtrans.
        'acquirer' => env('MIDTRANS_QRIS_ACQUIRER', 'gopay'),
        'timeout' => (int) env('MIDTRANS_TIMEOUT', 15),
    ],

    // Interval minimal (detik) cek status ke gateway dari halaman booking, cadangan kalau webhook telat.
    'sync_every' => 10,
];
