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

    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        // SSM documents on the Profile page: Haiku reads, Sonnet reads again when Haiku is unsure.
        'ssm_model' => env('SSM_READER_MODEL', 'claude-haiku-5-5'),
        'ssm_recheck_model' => env('SSM_READER_RECHECK_MODEL', 'claude-sonnet-5-5'),
    ],

    // Google AdSense. Off unless ADSENSE_ENABLED=true and ADSENSE_CLIENT is set (see App\Support\AdSense).
    'adsense' => [
        'enabled' => (bool) env('ADSENSE_ENABLED', false),
        'client' => env('ADSENSE_CLIENT'),
        // Local only: show a grey placeholder in each ad spot instead of real ads (Google serves none on local sites).
        'preview' => (bool) env('ADSENSE_PREVIEW', false),
        // One ad unit ID per fixed spot on the public site. A spot without an ID stays empty.
        'slots' => [
            'site_footer' => env('ADSENSE_SLOT_SITE_FOOTER'),
        ],
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
