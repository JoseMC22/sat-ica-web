<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Image Upload Configuration
    |--------------------------------------------------------------------------
    */

    'max_size'      => (int) env('IMAGE_MAX_SIZE', 5120), // KB
    'max_dimension' => (int) env('IMAGE_MAX_DIMENSION', 2500), // pixels
    'quality'       => (int) env('IMAGE_QUALITY', 85),
    'format'        => env('IMAGE_FORMAT', 'webp'),

    'allowed_mimes' => [
        'image/jpeg',
        'image/png',
        'image/webp',
    ],

    'allowed_extensions' => [
        'jpg',
        'jpeg',
        'png',
        'webp',
    ],

    /*
    |--------------------------------------------------------------------------
    | Thumbnail sizes
    |--------------------------------------------------------------------------
    */
    'thumbnails' => [
        'small'  => [150, 150],
        'medium' => [400, 300],
        'large'  => [800, 600],
    ],

    /*
    |--------------------------------------------------------------------------
    | Responsive breakpoints
    |--------------------------------------------------------------------------
    */
    'responsive_widths' => [400, 800, 1200, 1600],
];
