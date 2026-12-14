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

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', env('APP_URL').'/auth/google/callback'),
        'workspace_domain' => env('GOOGLE_WORKSPACE_DOMAIN'),
        'owner_email' => env('PLATFORM_OWNER_EMAIL'),
    ],

    'deepseek' => [
        'api_key' => env('DEEPSEEK_API_KEY'),
        'base_url' => env('DEEPSEEK_BASE_URL', 'https://api.deepseek.com'),
        'model' => env('DEEPSEEK_MODEL', 'deepseek-chat'),
    ],

    'timetable_ocr' => [
        'provider' => env('TIMETABLE_OCR_PROVIDER', 'tesseract'),
        'api_key' => env('TIMETABLE_OCR_API_KEY', env('GEMINI_API_KEY')),
        'base_url' => env('TIMETABLE_OCR_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        'model' => env('TIMETABLE_OCR_MODEL', 'gemini-2.5-flash'),
        'tesseract_bin' => env('TIMETABLE_OCR_TESSERACT_BIN', 'tesseract'),
        'tesseract_lang' => env('TIMETABLE_OCR_TESSERACT_LANG', 'eng+msa+chi_sim'),
    ],

    'platform_mfa' => [
        'required' => filter_var(
            env('PLATFORM_MFA_REQUIRED', false),
            FILTER_VALIDATE_BOOLEAN
        ),
    ],

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'currency' => env('STRIPE_CURRENCY', 'myr'),
        'price_school_monthly' => env('STRIPE_PRICE_SCHOOL_MONTHLY'),
        'price_school_yearly' => env('STRIPE_PRICE_SCHOOL_YEARLY'),
    ],

];
