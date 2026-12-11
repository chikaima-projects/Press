<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Updates
    |--------------------------------------------------------------------------
    |
    | The git checkout the updater works on. Empty means this installation's
    | own folder; tests point it at a scratch folder.
    |
    */

    'updates' => [
        'path' => env('CMS_UPDATE_PATH'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Revisions
    |--------------------------------------------------------------------------
    |
    | Number of most recent versions kept per page or post when pruning. The
    | active draft, published and scheduled versions, versions behind active
    | preview links, and versions recorded in publication audit events are
    | always kept regardless of this number.
    |
    */

    'revisions' => [
        'keep' => (int) env('CMS_REVISIONS_KEEP', 50),
        // Website design (theme, header, footer and menus) versions kept.
        // The live and draft designs are always kept.
        'design_keep' => (int) env('CMS_DESIGN_REVISIONS_KEEP', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Analytics
    |--------------------------------------------------------------------------
    |
    | Cookieless page view counts. Views older than this are deleted daily.
    | A visitor counts as "live" when they viewed a page in the last few
    | minutes.
    |
    */

    'analytics' => [
        'retention_days' => (int) env('CMS_ANALYTICS_RETENTION_DAYS', 395),
        'live_minutes' => 5,
    ],

    /*
    |--------------------------------------------------------------------------
    | Blocks
    |--------------------------------------------------------------------------
    */

    'blocks' => [
        // Maximum number of blocks (including nested blocks) in one document.
        'max_blocks' => 200,
    ],

    /*
    |--------------------------------------------------------------------------
    | Media
    |--------------------------------------------------------------------------
    |
    | Public media is stored on "public_disk"; private media on "private_disk"
    | and only served through signed, expiring URLs. Any Laravel filesystem
    | disk works, including S3-compatible storage.
    |
    */

    'media' => [
        'public_disk' => env('CMS_MEDIA_PUBLIC_DISK', 'public'),
        'private_disk' => env('CMS_MEDIA_PRIVATE_DISK', 'local'),
        'directory' => 'media',
        'max_upload_kb' => (int) env('CMS_MEDIA_MAX_UPLOAD_KB', 10240),
        'max_image_width' => 8000,
        'max_image_height' => 8000,
        'private_url_ttl_minutes' => 30,

        // Detected MIME type => stored file extension. The client-supplied
        // name and MIME type are never trusted. SVG is deliberately absent:
        // it can carry scripts and there is no sanitization pipeline yet.
        'allowed_types' => [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Preview links
    |--------------------------------------------------------------------------
    */

    'preview' => [
        'default_ttl_hours' => 24,
        'max_ttl_hours' => 24 * 14,
    ],

    /*
    |--------------------------------------------------------------------------
    | Password-protected content
    |--------------------------------------------------------------------------
    |
    | How long a visitor who entered the right password can keep reading the
    | page or post without entering it again. Access ends sooner if the
    | session expires or the password changes.
    |
    */

    'password_access_minutes' => (int) env('CMS_PASSWORD_ACCESS_MINUTES', 120),

    /*
    |--------------------------------------------------------------------------
    | Reserved page slugs
    |--------------------------------------------------------------------------
    |
    | Page URLs are flat (/{slug}), so a page slug must never shadow an
    | application route. The first segment of every registered route is
    | reserved automatically; these are reserved in addition.
    |
    */

    'reserved_slugs' => [
        'admin', 'dashboard', 'login', 'logout', 'register', 'settings',
        'billing', 'subscriptions', 'api', 'blog', 'search', 'storage',
        'media', 'preview', 'design-preview', 'feed.xml', 'sitemap.xml', 'robots.txt',
        'forgot-password', 'reset-password', 'verify-email', 'two-factor-challenge',
        'confirm-password', 'magic', 'auth', 'impersonate', 'webhooks', 'livewire',
        'filament', 'up', 'build', 'vendor', 'favicon.ico', 'forms', 'newsletter', 'section-preview',
    ],

];
