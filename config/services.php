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
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],
    'sunat' => [
        'auth_url'      => env('SUNAT_AUTH_URL', 'https://api-seguridad.sunat.gob.pe/v1/clientessol/{client_id}/oauth2/token/'),
        'scope'         => env('SUNAT_SCOPE', 'https://api-sire.sunat.gob.pe'),
        'client_id'     => env('SUNAT_CLIENT_ID', 'd8821652-3e68-46dd-9714-05be6e414b15'),
        'client_secret' => env('SUNAT_CLIENT_SECRET', 'C2J9D1y08YdorYTML3hHiw=='),
        'username'      => env('SUNAT_USERNAME', '2061397486644282162'),
        'password'      => env('SUNAT_PASSWORD', 'Deimer05'),
        'base_url'      => env('SUNAT_BASE_URL', 'https://api-cpe.sunat.gob.pe/v1/contribuyente/consultacpe'),
        'empresa_ruc'   => env('SUNAT_EMPRESA_RUC', '20613974866'), // Ajusta este valor según tu empresa
    ],
    'empresa' => [
        'almacen_principal'      => env('ALMACEN_PRINCIPAL', '0'),
    ],
];