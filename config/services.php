<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_ACCESS_KEY_SECRET'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'is_production' => env('MIDTRANS_IS_PRODUCTION', false),
        'is_sanitized' => env('MIDTRANS_IS_SANITIZED', true),
        'is_3ds' => env('MIDTRANS_IS_3DS', true),
    ],

    'telegram' => [
        'bot_token'  => env('TELEGRAM_BOT_TOKEN'),
        'chat_id'    => env('TELEGRAM_CHANNEL_ID', env('TELEGRAM_CHAT_ID')),
        'channel_id' => env('TELEGRAM_CHANNEL_ID'),
        'timeout'    => (int) env('TELEGRAM_TIMEOUT', 5),
    ],

    'rajaongkir' => [
        'key'         => env('RAJAONGKIR_API_KEY'),
        'base_url'    => env('RAJAONGKIR_BASE_URL', 'https://rajaongkir.komerce.id/api/v1'),
        'origin_id'   => env('RAJAONGKIR_ORIGIN_ID'), // subdistrict ID gudang Demak
        'couriers'    => array_values(array_filter(array_map('trim', explode(',', (string) env('RAJAONGKIR_COURIERS', 'jne,sicepat,jnt,anteraja,pos'))))),
        'cache_ttl'   => (int) env('RAJAONGKIR_CACHE_TTL', 21600),
        'timeout'     => (int) env('RAJAONGKIR_TIMEOUT', 10),
        'daily_quota' => (int) env('RAJAONGKIR_DAILY_QUOTA', 100),
        'quota_guard' => (int) env('RAJAONGKIR_QUOTA_GUARD', 90), // berhenti di 90%
    ],

];
