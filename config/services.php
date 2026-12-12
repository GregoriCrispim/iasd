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

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'google_sheets' => [
        'credentials_path' => env('GOOGLE_SHEETS_CREDENTIALS_PATH'),
        'spreadsheet_id' => env('GOOGLE_SHEETS_SPREADSHEET_ID'),
        'spreadsheet_id_extra' => env('GOOGLE_SHEETS_SPREADSHEET_ID_EXTRA'),
        'sheet_name' => env('GOOGLE_SHEETS_SHEET_NAME', 'Respostas'),
        'asa_spreadsheet_id' => env('GOOGLE_SHEETS_ASA_SPREADSHEET_ID', '1ZF4UiDVQLN5AtMgadlpAMgO77jMotXmFkN_v9UiyclI'),
        'asa_sheet_id' => (int) env('GOOGLE_SHEETS_ASA_SHEET_ID', 1449603265),
        'communion_spreadsheet_id' => env('GOOGLE_SHEETS_COMMUNION_SPREADSHEET_ID', '1ofOCeD3qJ1Tzj06KAksrDNFD32dCKLIDBNBw2c05ELc'),
        'communion_sheet_id' => (int) env('GOOGLE_SHEETS_COMMUNION_SHEET_ID', 0),
    ],

    'youtube' => [
        'api_key' => env('YOUTUBE_API_KEY'),
    ],

    'estudo_biblico' => [
        'daily_limit' => (int) env('ESTUDO_BIBLICO_DAILY_LIMIT', 2),
        'bypass_rate_limit' => filter_var(env('ESTUDO_BIBLICO_BYPASS_RATE_LIMIT', false), FILTER_VALIDATE_BOOL),
        'notify_email' => env('ESTUDO_BIBLICO_NOTIFY_EMAIL'),
    ],

    'oracao_visita' => [
        'daily_limit' => (int) env('ORACAO_VISITA_DAILY_LIMIT', 2),
        'bypass_rate_limit' => filter_var(env('ORACAO_VISITA_BYPASS_RATE_LIMIT', false), FILTER_VALIDATE_BOOL),
    ],

    'santa_ceia' => [
        'notify_email' => env('SANTA_CEIA_NOTIFY_EMAIL', 'adaianemirandapacheco@gmail.com'),
    ],

];
