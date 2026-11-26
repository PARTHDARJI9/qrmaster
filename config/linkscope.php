<?php

return [
    /*
    |--------------------------------------------------------------------------
    | LinkScope Analytics Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration options for LinkScope Analytics: personal URL shortener
    | and privacy-conscious link analytics.
    |
    */

    // Secret salt used for HMAC-SHA256 visitor and IP anonymization
    'hmac_secret' => env('LINKSCOPE_HMAC_SECRET', ''),

    // Raw click event retention in days
    'retention_days' => (int) env('LINKSCOPE_RETENTION_DAYS', 90),

    // Path to local GeoLite2 City database file
    'geoip_database_path' => env('GEOIP_DATABASE_PATH', storage_path('app/geoip/GeoLite2-City.mmdb')),

    // Default redirect HTTP status code
    'default_redirect_status' => 302,

    // Reserved slugs that cannot be used by links
    'reserved_slugs' => [
        'login',
        'logout',
        'dashboard',
        'links',
        'analytics',
        'qr',
        'reports',
        'settings',
        'health',
        'api',
        'build',
        'assets',
        'storage',
        'admin',
    ],
];
