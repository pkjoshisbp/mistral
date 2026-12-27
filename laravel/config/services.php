<?php

return [
    'kiss_guest_email_recovery_enabled' => env('KISS_GUEST_EMAIL_RECOVERY_ENABLED', false),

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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'ai_agent' => [
        'url' => env('AI_AGENT_URL', 'http://localhost:8111'),
        'enforce_limits' => env('AI_ENFORCE_LIMITS', true),
        'intent_model' => env('AI_INTENT_MODEL', 'llama3.2:1b'),
        'unified_faq_search' => env('AI_FAQ_UNIFIED_SEARCH', true),
        'qdrant_url' => env('QDRANT_URL', 'http://localhost:6333'),
        'qdrant_collection_prefix' => env('QDRANT_COLLECTION_PREFIX', 'bge20261207__'),
    ],

    'vastai' => [
        'enabled' => env('VASTAI_ENABLED', true),
    ],

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
    ],

    'hcaptcha' => [
        'site_key' => env('HCAPTCHA_SITE_KEY'),
        'secret_key' => env('HCAPTCHA_SECRET_KEY'),
    ],

    'shopify' => [
        'key' => env('SHOPIFY_API_KEY'),
        'secret' => env('SHOPIFY_API_SECRET'),
        'app_id' => env('SHOPIFY_APP_ID', env('SHOPIFY_API_KEY')),
    ],

];
