<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Signup Mobile OTP Configuration
    |--------------------------------------------------------------------------
    |
    | These settings control the mobile (SMS) OTP that is sent during the
    | public customer signup flow. All values are resolved from the
    | environment here so application classes never call env() directly.
    |
    */

    'signup' => [

        // Number of digits in the generated OTP.
        'length' => (int) env('SIGNUP_OTP_LENGTH', 6),

        // How long an OTP remains valid, in minutes.
        'expiry_minutes' => (int) env('SIGNUP_OTP_EXPIRY_MINUTES', 5),

        // Minimum seconds the user must wait before requesting a resend.
        'resend_seconds' => (int) env('SIGNUP_OTP_RESEND_SECONDS', 30),

        // Maximum number of verification attempts allowed per OTP.
        'max_attempts' => (int) env('SIGNUP_OTP_MAX_ATTEMPTS', 5),

        // Maximum number of OTP sends allowed per mobile number per hour.
        'max_sends_per_hour' => (int) env('SIGNUP_OTP_MAX_SENDS_PER_HOUR', 5),

        // Maximum number of OTP sends allowed per IP address per hour.
        'max_sends_per_ip_per_hour' => (int) env('SIGNUP_OTP_MAX_SENDS_PER_IP_PER_HOUR', 10),

        // Purpose string stored alongside the OTP record.
        'purpose' => 'registration',

    ],

    /*
    |--------------------------------------------------------------------------
    | Forgot-Password Mobile OTP Configuration
    |--------------------------------------------------------------------------
    |
    | Mobile (SMS) OTP sent when a customer resets their password. The same
    | security limits as signup are reused by default; override with the
    | FORGOT_OTP_* environment variables if independent tuning is needed.
    |
    */

    'password_reset' => [

        'length' => (int) env('FORGOT_OTP_LENGTH', env('SIGNUP_OTP_LENGTH', 6)),

        'expiry_minutes' => (int) env('FORGOT_OTP_EXPIRY_MINUTES', env('SIGNUP_OTP_EXPIRY_MINUTES', 5)),

        'resend_seconds' => (int) env('FORGOT_OTP_RESEND_SECONDS', env('SIGNUP_OTP_RESEND_SECONDS', 30)),

        'max_attempts' => (int) env('FORGOT_OTP_MAX_ATTEMPTS', env('SIGNUP_OTP_MAX_ATTEMPTS', 5)),

        'max_sends_per_hour' => (int) env('FORGOT_OTP_MAX_SENDS_PER_HOUR', env('SIGNUP_OTP_MAX_SENDS_PER_HOUR', 5)),

        'max_sends_per_ip_per_hour' => (int) env('FORGOT_OTP_MAX_SENDS_PER_IP_PER_HOUR', env('SIGNUP_OTP_MAX_SENDS_PER_IP_PER_HOUR', 10)),

        'purpose' => 'password_reset',

    ],

];
