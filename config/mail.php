<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Mailer
    |--------------------------------------------------------------------------
    |
    | This option controls the default mailer that is used to send all email
    | messages unless another mailer is explicitly specified when sending
    | the message.
    |
    */

    'default' => env('MAIL_MAILER', 'log'),

    /*
    |--------------------------------------------------------------------------
    | Mailer Configurations
    |--------------------------------------------------------------------------
    */

    'mailers' => [

        /*
        |--------------------------------------------------------------------------
        | Gmail API
        |--------------------------------------------------------------------------
        |
        | Sends email using the Gmail REST API over HTTPS.
        |
        | This is useful for Railway deployments where outbound SMTP
        | connections may be restricted.
        |
        | The transport is registered in AppServiceProvider.
        |
        */

        'gmail_api' => [
            'transport' => 'gmail_api',
        ],

        /*
        |--------------------------------------------------------------------------
        | SMTP
        |--------------------------------------------------------------------------
        */

        'smtp' => [
            'transport' => 'smtp',

            'scheme' => env('MAIL_SCHEME'),

            'url' => env('MAIL_URL'),

            'host' => env('MAIL_HOST', '127.0.0.1'),

            'port' => env('MAIL_PORT', 2525),

            'username' => env('MAIL_USERNAME'),

            'password' => env('MAIL_PASSWORD'),

            'timeout' => null,

            'local_domain' => env(
                'MAIL_EHLO_DOMAIN',
                parse_url(
                    (string) env('APP_URL', 'http://localhost'),
                    PHP_URL_HOST
                )
            ),
        ],

        /*
        |--------------------------------------------------------------------------
        | Amazon SES
        |--------------------------------------------------------------------------
        */

        'ses' => [
            'transport' => 'ses',
        ],

        /*
        |--------------------------------------------------------------------------
        | Postmark
        |--------------------------------------------------------------------------
        */

        'postmark' => [
            'transport' => 'postmark',

            // 'message_stream_id' => env('POSTMARK_MESSAGE_STREAM_ID'),
            // 'client' => [
            //     'timeout' => 5,
            // ],
        ],

        /*
        |--------------------------------------------------------------------------
        | Resend
        |--------------------------------------------------------------------------
        */

        'resend' => [
            'transport' => 'resend',
        ],

        /*
        |--------------------------------------------------------------------------
        | Sendmail
        |--------------------------------------------------------------------------
        */

        'sendmail' => [
            'transport' => 'sendmail',

            'path' => env(
                'MAIL_SENDMAIL_PATH',
                '/usr/sbin/sendmail -bs -i'
            ),
        ],

        /*
        |--------------------------------------------------------------------------
        | Log
        |--------------------------------------------------------------------------
        |
        | Useful for testing password reset emails locally.
        |
        */

        'log' => [
            'transport' => 'log',

            'channel' => env('MAIL_LOG_CHANNEL'),
        ],

        /*
        |--------------------------------------------------------------------------
        | Array
        |--------------------------------------------------------------------------
        */

        'array' => [
            'transport' => 'array',
        ],

        /*
        |--------------------------------------------------------------------------
        | Failover
        |--------------------------------------------------------------------------
        */

        'failover' => [
            'transport' => 'failover',

            'mailers' => [
                'smtp',
                'log',
            ],

            'retry_after' => 60,
        ],

        /*
        |--------------------------------------------------------------------------
        | Round Robin
        |--------------------------------------------------------------------------
        */

        'roundrobin' => [
            'transport' => 'roundrobin',

            'mailers' => [
                'ses',
                'postmark',
            ],

            'retry_after' => 60,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Global From Address
    |--------------------------------------------------------------------------
    */

    'from' => [

        'address' => env(
            'MAIL_FROM_ADDRESS',
            'hello@example.com'
        ),

        'name' => env(
            'MAIL_FROM_NAME',
            env('APP_NAME', 'Laravel')
        ),

    ],

];