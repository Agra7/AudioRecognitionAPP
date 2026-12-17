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

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'audio_api' => [
        'url' => env('AUDIO_API_URL', 'http://127.0.0.1:5000'),
    ],

    'uploads' => [
        // Largest video the dashboard accepts. PHP's upload_max_filesize and post_max_size
        // (public/.user.ini or php.ini) and Nginx's client_max_body_size must allow it too.
        'video_max_mb' => (int) env('VIDEO_MAX_MB', 600),
    ],

    'youtube' => [
        'yt_dlp_path' => env('YT_DLP_PATH', 'yt-dlp'),
        'ffmpeg_path' => env('FFMPEG_PATH', 'ffmpeg'),
        'deno_path' => env('DENO_PATH'), // optional, only when deno is not on PATH
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
