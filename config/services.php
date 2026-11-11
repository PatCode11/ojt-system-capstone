<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | Credentials for external services used by OJT Sync.
    |
    | Sensitive credentials must be stored in environment variables,
    | not directly inside this configuration file.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Postmark
    |--------------------------------------------------------------------------
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Resend
    |--------------------------------------------------------------------------
    */

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Amazon SES
    |--------------------------------------------------------------------------
    */

    'ses' => [

        'key' => env('AWS_ACCESS_KEY_ID'),

        'secret' => env('AWS_SECRET_ACCESS_KEY'),

        'region' => env(
            'AWS_DEFAULT_REGION',
            'us-east-1'
        ),

    ],

    /*
    |--------------------------------------------------------------------------
    | Slack
    |--------------------------------------------------------------------------
    */

    'slack' => [

        'notifications' => [

            'bot_user_oauth_token' => env(
                'SLACK_BOT_USER_OAUTH_TOKEN'
            ),

            'channel' => env(
                'SLACK_BOT_USER_DEFAULT_CHANNEL'
            ),

        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Gmail API - OJT Sync
    |--------------------------------------------------------------------------
    |
    | These credentials are obtained from Google Cloud and the
    | Google OAuth 2.0 authorization process.
    |
    | Never commit actual credentials to GitHub.
    |
    */

    'gmail_api' => [

        'client_id' => env(
            'GOOGLE_GMAIL_CLIENT_ID'
        ),

        'client_secret' => env(
            'GOOGLE_GMAIL_CLIENT_SECRET'
        ),

        'refresh_token' => env(
            'GOOGLE_GMAIL_REFRESH_TOKEN'
        ),

    ],

];