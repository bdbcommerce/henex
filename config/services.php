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

    'telegram' => [
        'bot_token'      => env('TELEGRAM_BOT_TOKEN'),
        'bot_username'   => env('TELEGRAM_BOT_USERNAME'),
        'webapp_url'     => env('TELEGRAM_WEBAPP_URL'),
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
        'admin_chat_id'  => env('TELEGRAM_ADMIN_CHAT_ID'),   // inquiry notifications
    ],

    // Claude API for the website chat and the Telegram bot. The key is set in .env only; the model
    // chosen in Admin → Settings → Integrations wins over ANTHROPIC_MODEL.
    'anthropic' => [
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model'   => env('ANTHROPIC_MODEL', 'claude-haiku-5-5'),
        'timeout' => (int) env('ANTHROPIC_TIMEOUT', 40),
    ],

    // First admin account, created/updated by AdminSeeder.
    'admin' => [
        'name'     => env('ADMIN_NAME'),
        'email'    => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    'mcp' => [
        'token' => env('MCP_TOKEN'),                         // bearer token for /mcp (empty = endpoint disabled)
    ],

    'yandex_maps' => [
        'key' => env('YANDEX_MAPS_KEY'),                     // reseller map (empty = no map, only the list)
    ],

    'inquiries' => [
        'notify_email' => env('INQUIRY_NOTIFY_EMAIL'),       // admin mailbox for new inquiries
    ],

];
