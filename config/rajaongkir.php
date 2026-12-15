<?php

return [
    /*
    |--------------------------------------------------------------------------
    | RajaOngkir API Key
    |--------------------------------------------------------------------------
    | API key akun RajaOngkir tipe Starter (gratis). Wajib diisi agar fitur
    | sinkronisasi wilayah dan perhitungan ongkir berfungsi.
    */
    'api_key' => env('RAJAONGKIR_API_KEY', ''),

    /*
    |--------------------------------------------------------------------------
    | Tipe Akun
    |--------------------------------------------------------------------------
    | "komerce" (default) memakai API v1 di rajaongkir.komerce.id yang format
    | responsnya berbasis "meta/data". Nilai lain memperlakukan respons sebagai
    | format lama "rajaongkir/status/results".
    */
    'base_url' => env('RAJAONGKIR_BASE_URL', 'https://rajaongkir.komerce.id'),

    'account_type' => env('RAJAONGKIR_ACCOUNT_TYPE', 'komerce'),

    /*
    |--------------------------------------------------------------------------
    | Ekspedisi
    |--------------------------------------------------------------------------
    | Kurir yang ditawarkan pada saat checkout. Akun Starter hanya mendukung
    | JNE, POS, dan TIKI.
    */
    'couriers' => [
        'jne' => 'JNE',
        'pos' => 'POS Indonesia',
        'tiki' => 'TIKI',
    ],

    'timeout' => env('RAJAONGKIR_TIMEOUT', 15),
];
