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
        'enabled'       => env('SUNAT_API_ENABLED', true),
        'auth_url'      => env('SUNAT_AUTH_URL', 'https://api-seguridad.sunat.gob.pe/v1/clientessol/{client_id}/oauth2/token/'),
        'scope'         => env('SUNAT_SCOPE', 'https://api-sire.sunat.gob.pe'),
        'client_id'     => env('SUNAT_CLIENT_ID'),
        'client_secret' => env('SUNAT_CLIENT_SECRET'),
        'username'      => env('SUNAT_USERNAME'),
        'password'      => env('SUNAT_PASSWORD'),
        'base_url'      => env('SUNAT_BASE_URL', 'https://api-cpe.sunat.gob.pe/v1/contribuyente/consultacpe'),
        'sire_base_url' => env('SUNAT_SIRE_BASE_URL', 'https://api-sire.sunat.gob.pe/v1/contribuyente/migeigv'),
        'empresa_ruc'   => env('SUNAT_EMPRESA_RUC'),
        // Ajusta este valor según tu empresa
    ],
    'factiliza' => [
        'backup_enabled' => env('FACTILIZA_BACKUP_ENABLED', false),
        'api_url'       => env('FACTILIZA_API_URL', 'https://api.factiliza.com/v1/sunat/json'),
        'bearer_token'  => env('FACTILIZA_TOKEN'),
        'ruc'           => env('FACTILIZA_RUC'),
        'usuario'       => env('FACTILIZA_USUARIO'),
        'password'      => env('FACTILIZA_PASSWORD'),
    ],
    'notificaciones' => [
        'email_interno'    => env('NOTIFICACIONES_EMAIL_INTERNO', false),
        'whatsapp_interno' => env('NOTIFICACIONES_WHATSAPP_INTERNO', false),
    ],
    'whatsapp' => [
        'enabled'             => env('WHATSAPP_API_ENABLED', false),
        'api_url'             => env('WHATSAPP_API_URL', 'https://graph.facebook.com/v21.0'),
        'phone_number_id'     => env('WHATSAPP_PHONE_NUMBER_ID'),
        'token'               => env('WHATSAPP_TOKEN'),
        'default_country_code' => env('WHATSAPP_DEFAULT_COUNTRY_CODE', '51'),
    ],
    'empresa' => [
        'almacen_principal'      => env('ALMACEN_PRINCIPAL', '0'),
    ],
    'pedidos' => [
        'whatsapp' => env('PEDIDOS_WHATSAPP', ''),
    ],
    'voice' => [
        'token' => env('VOICE_API_TOKEN'),
    ],
];