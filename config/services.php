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

    'ml' => [
        'predict_url' => env('ML_PREDICT_URL', 'http://127.0.0.1:8001/predict/bahan-utama'),
        'materials' => [
            [
                'code' => 'BB-TPG',
                'name' => 'Tepung terigu',
                'category' => 'Bahan Inti',
                'include_negative_adjustments' => false,
            ],
            [
                'code' => 'BB-GLA',
                'name' => 'Gula',
                'category' => 'Bahan Inti',
                'include_negative_adjustments' => false,
            ],
            [
                'code' => 'BB-MNT',
                'name' => 'Mentega',
                'category' => 'Bahan Inti',
                'include_negative_adjustments' => false,
            ],
            [
                'code' => 'BB-RGI',
                'name' => 'Ragi',
                'category' => 'Bahan Inti',
                'include_negative_adjustments' => false,
            ],
            [
                'code' => 'BB-MSS',
                'name' => 'Cokelat Meses',
                'category' => 'Topping & Isian',
                'include_negative_adjustments' => true,
            ],
            [
                'code' => 'BB-SLI',
                'name' => 'Selai & Isian Kacang Hijau',
                'category' => 'Topping & Isian',
                'include_negative_adjustments' => true,
            ],
        ],
    ],

];
