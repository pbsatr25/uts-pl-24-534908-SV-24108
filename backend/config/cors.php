<?php

/*
|--------------------------------------------------------------------------
| Cross-Origin Resource Sharing (CORS)
|--------------------------------------------------------------------------
|
| Bawaan Laravel adalah allowed_origins ['*'], sehingga setiap response /api/*
| membawa "Access-Control-Allow-Origin: *" dan situs mana pun boleh membaca
| balasan API dari browser korban (temuan OWASP ZAP: Cross-Domain Misconfiguration).
|
| Frontend Vue memanggil API dari origin yang sama (Nginx meneruskan /api ke
| backend), jadi CORS sebenarnya tidak dibutuhkan. Origin yang diizinkan dibatasi
| ke alamat frontend sendiri (APP_URL), atau daftar di CORS_ALLOWED_ORIGINS
| (dipisah koma) bila suatu saat frontend dipindah ke domain lain.
|
*/

return [

    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'],

    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('CORS_ALLOWED_ORIGINS', env('APP_URL', 'http://localhost')))
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Accept', 'Authorization', 'Content-Type', 'X-Requested-With'],

    'exposed_headers' => [],

    'max_age' => 0,

    // Autentikasi memakai token Bearer, bukan cookie, jadi kredensial lintas origin tidak perlu.
    'supports_credentials' => false,

];
