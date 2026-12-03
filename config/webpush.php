<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Kunci VAPID Web Push (RFC 8292)
    |--------------------------------------------------------------------------
    |
    | Digunakan oleh minishlink/web-push untuk menandatangani permintaan push
    | ke layanan FCM (Chromium/Brave/Edge) maupun Mozilla Autopush (Firefox/Zen).
    | Jalankan `php artisan webpush:vapid` untuk menghasilkan pasangan kunci.
    |
    */
    'vapid' => [
        'subject' => env('VAPID_SUBJECT', 'mailto:admin@klinik-sumarwanto.test'),
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
    ],

    'ttl' => (int) env('WEBPUSH_TTL', 3600),
    'urgency' => env('WEBPUSH_URGENCY', 'high'),
    'timeout' => (int) env('WEBPUSH_TIMEOUT', 5),
];
