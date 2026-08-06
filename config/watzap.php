<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Watzap.id — API pengirim WhatsApp
    |--------------------------------------------------------------------------
    |
    | Dipakai untuk reminder tagihan/SPP otomatis. Ambil API Key & Number Key
    | dari Member Area Watzap.id, lalu isikan di .env.
    |
    */
    'base_url' => env('WATZAP_BASE_URL', 'https://api.watzap.id/v1'),
    'api_key' => env('WATZAP_API_KEY'),
    'number_key' => env('WATZAP_NUMBER_KEY'),
];
