<?php

declare(strict_types=1);

return [
    'driver' => env('POLYGLOT_DRIVER', 'dummy'),

    'tone' => env('POLYGLOT_TONE', 'neutral'),

    'glossary' => [
        // 'SaaS' => 'SaaS',
        // 'Team' => 'Squad',
    ],

    'cache_store' => env('POLYGLOT_CACHE_STORE', null),

    'openai' => [
        'api_key' => env('POLYGLOT_OPENAI_API_KEY', 'test-key'),
        'model' => env('POLYGLOT_OPENAI_MODEL', 'gpt-4o'),
        'base_url' => env('POLYGLOT_OPENAI_BASE_URL'),
    ],

    'ui' => [
        'enabled' => env('POLYGLOT_UI_ENABLED', true),
        'route_prefix' => env('POLYGLOT_UI_ROUTE_PREFIX', 'polyglot'),
        'middleware' => ['web'],
    ],

    'route_paths' => [
         'admin' => 'resources/views',
    ],
];
