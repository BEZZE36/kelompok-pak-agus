<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Media CDN URL
    |--------------------------------------------------------------------------
    | Direct CDN / public endpoint URL for serving public media (B2 or CDN).
    | When null, falls back to direct B2 S3 public URL or local URL.
    */
    'cdn_url' => env('MEDIA_CDN_URL', env('B2_CUSTOM_DOMAIN')),

    /*
    |--------------------------------------------------------------------------
    | WebP Optimization Settings
    |--------------------------------------------------------------------------
    */
    'webp_quality' => (int) env('IMAGE_WEBP_QUALITY', 82),
    'max_width' => (int) env('IMAGE_MAX_WIDTH', 1920),
    'max_height' => (int) env('IMAGE_MAX_HEIGHT', 1920),

    /*
    |--------------------------------------------------------------------------
    | Responsive Variants Definitions (Width in Pixels)
    |--------------------------------------------------------------------------
    */
    'variants' => [
        'thumb' => 360,
        'card' => 720,
        'medium' => 1200,
        'large' => 1920,
    ],

    /*
    |--------------------------------------------------------------------------
    | Public Media Directory Prefixes
    |--------------------------------------------------------------------------
    | Directories here are treated as public assets and bypass Laravel redirects.
    */
    'public_prefixes' => [
        'announcements',
        'articles',
        'avatars',
        'banners',
        'chat',
        'comments',
        'destinations',
        'events',
        'fauna',
        'feedbacks',
        'flora',
        'galleries',
        'news',
        'reviews',
        'site',
        'uploads',
    ],
];
