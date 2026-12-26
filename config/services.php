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

    'msg91' => [
        'auth_key' => env('MSG91_AUTH_KEY'),
        'base_url' => env('MSG91_BASE_URL', 'https://control.msg91.com'),
        // MSG91 OTP API template id (named MSG91_FLOW_ID for backward compat).
        'flow_id' => env('MSG91_FLOW_ID'),
        'sender_id' => env('MSG91_SENDER_ID', 'AURONG'),
        'country_code' => env('MSG91_COUNTRY_CODE', '91'),
        // Template variable name that carries the OTP value in the JSON body.
        // Must match the variable configured in the MSG91 OTP template (e.g. OTP).
        'otp_var' => env('MSG91_OTP_VAR', 'OTP'),
        // HTTP timeout (seconds) for MSG91 API calls.
        'timeout' => (int) env('MSG91_TIMEOUT', 10),
    ],

    'cashfree' => [
        'app_id' => env('CASHFREE_APP_ID'),
        'secret_key' => env('CASHFREE_SECRET_KEY'),
        'env' => env('CASHFREE_ENV', 'sandbox'),
        'base_url' => env('CASHFREE_BASE_URL', env('CASHFREE_ENV') === 'production'
            ? 'https://api.cashfree.com'
            : 'https://sandbox.cashfree.com'),
        'api_version' => env('CASHFREE_API_VERSION', '2023-08-01'),
        'sdk_url' => env('CASHFREE_ENV') === 'production'
            ? 'https://sdk.cashfree.com/js/v3/cashfree.js'
            : 'https://sdk.cashfree.com/js/v3/cashfree.js',
    ],

];
