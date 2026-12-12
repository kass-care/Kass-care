<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing credentials for third party services such
    | as Mailgun, Postmark, AWS, Stripe and more. This file provides
    | a conventional location for this type of information.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Stripe (🔥 THIS IS WHAT WE NEED)
    |--------------------------------------------------------------------------
    */
'stripe' => [
    'model' => App\Models\User::class,
    'key' => env('STRIPE_KEY'),
    'secret' => env('STRIPE_SECRET'),
    'webhook' => env('STRIPE_WEBHOOK_SECRET'),
    'connect_webhook' => env('STRIPE_CONNECT_WEBHOOK_SECRET'), // family payments to homes (Connect)
],
// Text messages for missed-care alerts. Leave empty to send email only.
// The texts never include resident names or health details.
'twilio' => [
    'sid' => env('TWILIO_SID'),
    'token' => env('TWILIO_TOKEN'),
    'from' => env('TWILIO_FROM'),
],
'resend' => [
    'key' => env('RESEND_KEY'),
],

];
