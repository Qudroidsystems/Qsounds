<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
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

    // Payments: separation credits and subscriptions.
    'paystack' => [
        'active'          => env('PAYSTACK_ACTIVE', false),
        'mode'            => env('PAYSTACK_MODE', 'sandbox'),
        'test_secret_key' => env('PAYSTACK_TEST_SECRET_KEY'),
        'test_public_key' => env('PAYSTACK_TEST_PUBLIC_KEY'),
        'live_secret_key' => env('PAYSTACK_LIVE_SECRET_KEY'),
        'live_public_key' => env('PAYSTACK_LIVE_PUBLIC_KEY'),
    ],

    // Push notifications to the QsoundsXpro apps (Firebase Cloud Messaging).
    'fcm' => [
        'enabled'     => env('FCM_ENABLED', true),
        'credentials' => env('FCM_CREDENTIALS') ?: storage_path('app/fcm-service-account.json'),
        'project_id'  => env('FCM_PROJECT_ID'),
    ],

    // AI features (Claude, Anthropic Messages API).
    'anthropic' => [
        'key'   => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-5-5'),
    ],

    // Sign in with Google / Apple: the client ids tokens must be made for (comma-separated).
    'google' => [
        'client_ids' => env('GOOGLE_CLIENT_IDS'),
    ],
    'apple' => [
        'client_ids' => env('APPLE_CLIENT_IDS', 'com.qudroid.qsoundsxpro'),
    ],

    // Audio tools on the server (installed with pip / apt, run by the queue worker).
    'audio' => [
        'demucs' => env('DEMUCS_BIN', 'demucs'),
        'ffmpeg' => env('FFMPEG_BIN', 'ffmpeg'),
        'python' => env('PYTHON_BIN', 'python3'),
    ],

];
