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

    'sms' => [
        'provider' => env('SMS_PROVIDER', 'local'),
        'test_otp' => env('SMS_TEST_OTP', '123456'),
        'master_otp_enabled' => filter_var(env('SMS_MASTER_OTP_ENABLED', true), FILTER_VALIDATE_BOOL),
    ],

    'razorpay' => [
        'key_id' => env('RAZORPAY_KEY_ID', 'rzp_test_bhakti_dev2026'),
        'key_secret' => env('RAZORPAY_KEY_SECRET', 'rzp_sec_bhakti_dev2026secret'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET', 'rzp_wh_bhakti_dev2026secret'),
        'vip_plan_id' => env('RAZORPAY_VIP_PLAN_ID'),
    ],

    'phonepe' => [
        'webhook_username' => env('PHONEPE_WEBHOOK_USERNAME', ''),
        'webhook_password' => env('PHONEPE_WEBHOOK_PASSWORD', ''),
        'salt_key' => env('PHONEPE_SALT_KEY', ''),
        'salt_index' => env('PHONEPE_SALT_INDEX', '1'),
    ],

    'whatsapp' => [
        'provider' => env('WHATSAPP_PROVIDER', 'auto'),
        'brandbaba_token' => env('BRANDBABA_API_TOKEN', ''),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID', ''),
        'access_token' => env('WHATSAPP_ACCESS_TOKEN', ''),
        'template_name' => env('WHATSAPP_TEMPLATE_NAME', env('WHATSAPP_PLAN_TEMPLATE', 'bhakti_vip_order_confirmed')),
        'language' => env('WHATSAPP_LANGUAGE', 'en'),
        'api_version' => env('WHATSAPP_API_VERSION', 'v21.0'),
    ],

];
