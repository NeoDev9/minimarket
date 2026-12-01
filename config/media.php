<?php

$allowedExtensions = env('MEDIA_ALLOWED_EXTENSIONS', 'jpg,jpeg,png,webp');

if (! is_string($allowedExtensions)) {
    $allowedExtensions = 'jpg,jpeg,png,webp';
}

return [
    /*
    |--------------------------------------------------------------------------
    | Media Configuration
    |--------------------------------------------------------------------------
    |
    | Configure media upload settings for the application
    |
    */

    // Disco de almacenamiento: 'public' (local, servido vía /storage) o 's3'.
    'disk' => env('MEDIA_DISK', 'public'),

    'max_size' => (int) env('MEDIA_MAX_SIZE', 4096), // KB (4MB)
    'allowed_extensions' => explode(',', $allowedExtensions),
    'thumbnail_size' => (int) env('MEDIA_THUMBNAIL_SIZE', 400), // pixels
];
