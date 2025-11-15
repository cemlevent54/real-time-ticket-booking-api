<?php

return [
    /*
    |--------------------------------------------------------------------------
    | JWT Secret Key
    |--------------------------------------------------------------------------
    |
    | JWT token'ları imzalamak için kullanılan gizli anahtar.
    | .env dosyasında JWT_SECRET olarak tanımlanmalıdır.
    | Güvenlik için production'da güçlü bir anahtar kullanın.
    |
    */
    'secret' => env('JWT_SECRET', 'your-secret-key-change-this-in-production'),

    /*
    |--------------------------------------------------------------------------
    | JWT Algorithm
    |--------------------------------------------------------------------------
    |
    | JWT token imzalama algoritması.
    | HS256 (HMAC SHA256) varsayılan olarak kullanılır.
    |
    */
    'algorithm' => env('JWT_ALGORITHM', 'HS256'),

    /*
    |--------------------------------------------------------------------------
    | JWT Token Expiration
    |--------------------------------------------------------------------------
    |
    | JWT token'ın geçerlilik süresi (saniye cinsinden).
    | Varsayılan: 3600 saniye (1 saat)
    |
    */
    'expiration' => env('JWT_EXPIRATION', 3600),

    /*
    |--------------------------------------------------------------------------
    | JWT Token Refresh Time
    |--------------------------------------------------------------------------
    |
    | Token yenileme için kalan süre (saniye cinsinden).
    | Bu sürenin altında kalan token'lar yenilenebilir.
    |
    */
    'refresh_time' => env('JWT_REFRESH_TIME', 300), // 5 dakika
];

