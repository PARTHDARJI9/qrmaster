<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application & Studio Identity
    |--------------------------------------------------------------------------
    |
    | QRMASTER is an advanced personal QR code generator and management studio.
    | Designed strictly for single-owner personal operation with no commercial
    | SaaS billing, advertisements, or multi-tenant complexity.
    |
    */

    'name' => env('APP_NAME', 'QRMASTER'),
    'tagline' => 'Advanced Personal QR Code Studio',
    'version' => '1.0.0',

    /*
    |--------------------------------------------------------------------------
    | Studio Owner Configuration
    |--------------------------------------------------------------------------
    |
    | QRMASTER is engineered for a single authorized owner. Public user
    | registration is strictly disabled. The owner account is managed via
    | Artisan CLI (php artisan qrmaster:create-owner) or database seeding.
    |
    */

    'owner' => [
        'email' => env('QRMASTER_OWNER_EMAIL', 'owner@qrmaster.local'),
        'name' => env('QRMASTER_OWNER_NAME', 'Studio Owner'),
        'max_login_attempts' => 5,
        'lockout_duration_seconds' => 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | Language & Localization Support
    |--------------------------------------------------------------------------
    |
    | Default language is English (en). Secondary language is Gujarati (gu).
    | Default currency for business/UPI/invoice QR generation is INR (₹).
    |
    */

    'locales' => [
        'default' => 'en',
        'secondary' => env('QRMASTER_SECONDARY_LOCALE', 'gu'),
        'supported' => [
            'en' => [
                'name' => 'English',
                'native' => 'English',
                'dir' => 'ltr',
                'flag' => '🇬🇧',
            ],
            'gu' => [
                'name' => 'Gujarati',
                'native' => 'ગુજરાતી',
                'dir' => 'ltr',
                'flag' => '🇮🇳',
            ],
        ],
    ],

    'currency' => [
        'code' => env('QRMASTER_CURRENCY', 'INR'),
        'symbol' => '₹',
        'name' => 'Indian Rupee',
    ],

    /*
    |--------------------------------------------------------------------------
    | QR Code Engine Defaults & Dimensions
    |--------------------------------------------------------------------------
    |
    | Default geometric, stylistic, and cryptographic parameters for the
    | BaconQrCode / Endroid engine.
    |
    */

    'qr' => [
        'redirect_prefix' => 'r', // Example: https://domain.com/r/ABC123XY
        'default_size' => 300,
        'default_margin' => 2,
        'default_format' => 'png',
        'default_error_correction' => 'M', // L (7%), M (15%), Q (25%), H (30%)
        'default_foreground' => '#1e293b',
        'default_background' => '#ffffff',
        'quiet_zone' => true,
        'supported_formats' => ['png', 'svg', 'jpg', 'pdf'],
        'supported_error_corrections' => ['L', 'M', 'Q', 'H'],
        'supported_types' => [
            // Basic
            'url' => 'Website URL',
            'text' => 'Plain Text',
            'phone' => 'Phone Call',
            'sms' => 'SMS Message',
            'email' => 'Email Message',
            // Personal
            'vcard' => 'vCard Contact',
            'wifi' => 'Wi-Fi Network',
            'whatsapp' => 'WhatsApp Chat',
            'location' => 'Geo Location',
            'maps' => 'Google Maps',
            // Social Media
            'instagram' => 'Instagram',
            'facebook' => 'Facebook',
            'youtube' => 'YouTube',
            'linkedin' => 'LinkedIn',
            'twitter' => 'X / Twitter',
            'telegram' => 'Telegram',
            'multi_social' => 'Multi-Social Links',
            // Business
            'upi' => 'UPI Payment',
            'google_review' => 'Google Review',
            'business_profile' => 'Business Profile',
            // Files
            'pdf' => 'PDF Document',
            'image' => 'Image File',
            'file' => 'Hosted File',
            // Other
            'event' => 'Calendar Event',
            'google_forms' => 'Google Forms',
            'app_download' => 'App Store / Play Store',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Secure Storage Paths & Disk
    |--------------------------------------------------------------------------
    |
    | Storage disk and isolated subdirectories for user assets.
    |
    */

    'storage' => [
        'disk' => env('QRMASTER_STORAGE_DISK', 'public'),
        'logos_path' => 'qrmaster/logos',
        'uploads_path' => 'qrmaster/files',
        'exports_path' => 'qrmaster/exports',
        'backups_path' => 'qrmaster/backups',
        'max_upload_size_kb' => 25600, // 25 MB max per file
    ],

    /*
    |--------------------------------------------------------------------------
    | Privacy & Analytics Defaults
    |--------------------------------------------------------------------------
    |
    | Dynamic QR code scan tracking is privacy-preserving. Raw IP addresses
    | are never permanently retained in plain text.
    |
    */

    'analytics' => [
        'anonymize_ip' => true,
        'rate_limit_per_minute' => 120,
    ],

    /*
    |--------------------------------------------------------------------------
    | Secure Personal Document Sharing & Rotating QR Settings
    |--------------------------------------------------------------------------
    */

    'secure_sharing' => [
        'disk' => 'local', // Private disk (storage/app/private) — never publicly exposed
        'storage_prefix' => 'secure-sharing',
        'max_upload_bytes' => env('QRMASTER_SECURE_SHARE_MAX_BYTES', 15 * 1024 * 1024), // 15 MB
        'default_token_lifetime_seconds' => 300, // 5 minutes
        'allowed_token_lifetimes' => [60, 180, 300, 600, 900],
        'allowed_viewer_lifetimes' => [60, 300, 600, 900],
        'default_viewer_lifetime_seconds' => 300,
        'url_import_timeout_seconds' => 10,
        'url_import_max_redirects' => 3,
    ],

];
