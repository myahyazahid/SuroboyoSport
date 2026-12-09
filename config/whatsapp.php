<?php

return [
    /*
     * Driver pengirim WhatsApp:
     * - log  : pesan hanya ditulis ke log (default untuk lokal & testing)
     * - gowa : go-whatsapp-web-multidevice (github.com/aldinokemal/go-whatsapp-web-multidevice)
     *          yang di-host sendiri di server
     */
    'driver' => env('WA_DRIVER', 'log'),

    'gowa' => [
        // Alamat REST API GOWA, contoh http://127.0.0.1:3000 kalau satu server dengan aplikasi.
        'url' => rtrim((string) env('WA_GOWA_URL', 'http://127.0.0.1:3000'), '/'),
        // Isi kalau GOWA dijalankan dengan --basic-auth=user:pass
        'username' => env('WA_GOWA_USERNAME'),
        'password' => env('WA_GOWA_PASSWORD'),
        // Wajib diisi kalau GOWA punya lebih dari satu device. Kosong = device default.
        'device_id' => env('WA_GOWA_DEVICE_ID'),
        'timeout' => (int) env('WA_GOWA_TIMEOUT', 15),
    ],

    /*
     * Tujuan WA untuk admin setiap ada bukti transfer baru dan error aplikasi. Bisa nomor (0812...) atau
     * ID grup GOWA (contoh 120363xxxxxxxx@g.us). Kosongkan untuk mematikan.
     */
    'admin_target' => env('WA_ADMIN_TARGET'),

    // Error aplikasi juga dikirim ke admin_target (hanya di production, kecuali ini dinyalakan).
    'alert_errors_in_dev' => (bool) env('WA_ALERT_ERRORS_IN_DEV', false),
];
