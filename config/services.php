<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Serviço interno em Python para classificação de páginas, tabelas e OCR.
    'pdf_service' => [
        'url' => env('PDF_SERVICE_URL', 'http://pdf-service:8001'),
        'timeout' => (int) env('PDF_SERVICE_TIMEOUT', 120),
    ],

    // Bot da plataforma para alertas. O webhook exige HTTPS (APP_URL).
    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'bot_username' => env('TELEGRAM_BOT_USERNAME'),
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
    ],

    // Push para o celular. ntfy.sh é gratuito; dá para hospedar o próprio servidor depois.
    'ntfy' => [
        'url' => env('NTFY_URL', 'https://ntfy.sh'),
        'token' => env('NTFY_TOKEN'),
    ],

    // API pública de consultas do Portal Nacional de Contratações Públicas.
    'pncp' => [
        'url' => env('PNCP_URL', 'https://pncp.gov.br/api/consulta'),
    ],

];
