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
    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
    ],

    'mshastra' => [
        'welcome_enabled' => env('MSHASTRA_WELCOME_SMS_ENABLED', true),
        'api_url' => env('MSHASTRA_API_URL', 'https://mshastra.com/sendsms_api_json.aspx'),
        'profile_id' => env('MSHASTRA_PROFILE_ID'),
        'password' => env('MSHASTRA_PASSWORD'),
        'sender_id' => env('MSHASTRA_SENDER_ID', 'STOCKFLOW'),
    ],

    'beem' => [
        'api_key' => env('BEEM_API_KEY'),
        'secret_key' => env('BEEM_SECRET_KEY'),
        'sender_id' => env('BEEM_SENDER_ID', 'INFO'),
    ],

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

    'bg_remover' => [
        'python_binary' => env('BG_REMOVER_PYTHON_BINARY', base_path('.venv-bg-remover/bin/python')),
        'script_path' => env('BG_REMOVER_SCRIPT_PATH', base_path('scripts/bg_remover_worker.py')),
        'u2net_home' => env('BG_REMOVER_U2NET_HOME', storage_path('app/models/.u2net')),
        'retention_hours' => (int) env('BG_REMOVER_RETENTION_HOURS', 72),
        'max_file_bytes' => (int) env('BG_REMOVER_MAX_FILE_BYTES', 10 * 1024 * 1024),
        'timeout_seconds' => (int) env('BG_REMOVER_TIMEOUT_SECONDS', 120),
    ],

];

