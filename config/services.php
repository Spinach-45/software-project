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

    // 使用 Google 註冊／登入
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', '/auth/google/callback'),
    ],

    // 管院教室排課檢視的公開唯讀後端（網址取自該頁面的 config.js）
    'college_schedule' => [
        'url' => env('COLLEGE_SCHEDULE_URL', 'https://script.google.com/macros/s/AKfycbxiYn6ijpuFwcPi8qwm8NLTl1hrIYLvELwiCMWMmyf1yD2Ghgpt3Ah-2qZkAFuGeMPi/exec'),
    ],

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    // 寄通知信用的 Gmail API；用戶端預設沿用 Google 登入那組
    'gmail' => [
        'client_id' => env('GMAIL_CLIENT_ID', env('GOOGLE_CLIENT_ID')),
        'client_secret' => env('GMAIL_CLIENT_SECRET', env('GOOGLE_CLIENT_SECRET')),
        'refresh_token' => env('GMAIL_REFRESH_TOKEN'),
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

];
