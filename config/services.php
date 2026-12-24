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

    'bootstrap_admin' => [
        'name' => env('ADMIN_NAME', 'Developer'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
        'nip' => (int) env('ADMIN_NIP', 0),
        'company_name' => env('ADMIN_COMPANY_NAME'),
        'db_code' => env('ADMIN_DB_CODE'),
    ],

    'presensi' => [
        'login_url' => env(
            'PRESENSI_LOGIN_URL',
            rtrim((string) env('APP_URL', 'http://localhost'), '/').'/login',
        ),
        'reset_password_url' => env(
            'PRESENSI_RESET_PASSWORD_URL',
            'http://localhost:5174/reset-password',
        ),
    ],

    'presensi_internal' => [
        'token' => env('PRESENSI_INTERNAL_TOKEN'),
    ],

    'presensi_migration' => [
        'token' => env('PRESENSI_MIGRATION_TOKEN'),
    ],

    'attendance_api' => [
        'secret' => env('ATTENDANCE_SHARED_SECRET'),
        'ttl_minutes' => (int) env('ATTENDANCE_TOKEN_TTL_MINUTES', 10),
    ],

    'payroll_api_sources' => [
        'factoryv2_base_url' => env('PAYROLL_FACTORYV2_API_URL', 'https://factoryv2.yifang.co.id'),
        'officev2_base_url' => env('PAYROLL_OFFICEV2_API_URL', 'https://officev2.yifang.co.id'),
        'stiv2_base_url' => env('PAYROLL_STIV2_API_URL', 'https://stiv2.yifang.co.id'),
        'baiv2_base_url' => env('PAYROLL_BAIV2_API_URL', 'https://baiv2.yifang.co.id'),
    ],

];
