<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Gerbang HTTP Basic Auth
    |--------------------------------------------------------------------------
    |
    | Isi kedua nilai di .env untuk mengaktifkan gerbang Basic Auth pada
    | seluruh halaman dinamis. Kosongkan keduanya hanya untuk pengembangan
    | lokal. Jangan pernah commit nilai asli ke repository.
    |
    */

    'user' => env('BASIC_AUTH_USER'),

    'pass' => env('BASIC_AUTH_PASS'),
];
