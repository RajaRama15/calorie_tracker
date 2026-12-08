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

    'nutrition' => [
        'provider' => env('NUTRITION_API_PROVIDER', 'edamam'),
        'cache_ttl_hours' => (int) env('NUTRITION_CACHE_TTL_HOURS', 24),
        'min_local_results' => (int) env('NUTRITION_MIN_LOCAL_RESULTS', 1),
        'min_query_length' => (int) env('NUTRITION_MIN_QUERY_LENGTH', 3),
        'max_external_results' => (int) env('NUTRITION_MAX_EXTERNAL_RESULTS', 8),
        'rate_limit_per_minute' => (int) env('NUTRITION_RATE_LIMIT_PER_MINUTE', 5),
        'daily_limit' => (int) env('NUTRITION_DAILY_LIMIT', 200),
        'edamam' => [
            'base_url' => env('EDAMAM_BASE_URL', 'https://api.edamam.com'),
            'app_id' => env('EDAMAM_APP_ID'),
            'app_key' => env('EDAMAM_APP_KEY'),
        ],
        'fatsecret' => [
            'token_url' => env('FATSECRET_TOKEN_URL', 'https://oauth.fatsecret.com/connect/token'),
            'api_url' => env('FATSECRET_API_URL', 'https://platform.fatsecret.com/rest/server.api'),
            'client_id' => env('FATSECRET_CLIENT_ID'),
            'client_secret' => env('FATSECRET_CLIENT_SECRET'),
        ],
    ],

];
