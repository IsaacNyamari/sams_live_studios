<?php

/*
|--------------------------------------------------------------------------
| Image optimization pipeline
|--------------------------------------------------------------------------
|
| Every image uploaded anywhere in the CMS is routed through
| App\Services\Media\ImageOptimizer using these settings. Nothing in the
| pipeline is hard-coded; tune the values here (or via .env).
|
*/

return [

    // Disk that holds the optimized, publicly served master + variants.
    'disk' => env('IMAGES_DISK', 'public'),

    // Disk that holds the untouched original upload (never served publicly).
    'originals_disk' => env('IMAGES_ORIGINALS_DISK', 'local'),

    // Directory prefix used on both disks: {directory}/{yyyy}/{mm}/{uuid}/...
    'directory' => 'media',

    /*
    | Upload validation. MIME types are checked against the real file content
    | (finfo + getimagesize + a full decode), never the client-reported type
    | or the extension.
    |
    | SVG is intentionally NOT allowed: it is an XSS vector and cannot be
    | safely optimized by GD. Logos must be uploaded as PNG/WebP/JPEG.
    */
    'allowed_mimes' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
    'allowed_extensions' => ['jpg', 'jpeg', 'png', 'webp', 'gif'],
    'max_upload_bytes' => (int) env('IMAGES_MAX_UPLOAD_BYTES', 15 * 1024 * 1024),
    'max_batch_count' => (int) env('IMAGES_MAX_BATCH_COUNT', 30),

    // Per-user rate limit for processed uploads (files per minute).
    'uploads_per_minute' => (int) env('IMAGES_UPLOADS_PER_MINUTE', 120),

    /*
    | Memory / time guard. Decoding with GD costs roughly 5 bytes per pixel,
    | so a 40 MP photo needs ~200 MB. Images above max_pixels are rejected
    | before decoding; the memory limit is raised only while processing.
    */
    'max_pixels' => (int) env('IMAGES_MAX_PIXELS', 40_000_000),
    'processing_memory_limit' => env('IMAGES_MEMORY_LIMIT', '512M'),

    // Master (canonical optimized) image is capped to these bounds.
    'max_width' => (int) env('IMAGES_MAX_WIDTH', 2560),
    'max_height' => (int) env('IMAGES_MAX_HEIGHT', 2560),

    // Quality settings, tuned so output stays visually clean.
    'quality_webp' => (int) env('IMAGES_QUALITY_WEBP', 80),
    'quality_jpeg' => (int) env('IMAGES_QUALITY_JPEG', 82),
    // PNG is lossless; this is mapped to zlib effort, not visual quality.
    'quality_png' => (int) env('IMAGES_QUALITY_PNG', 90),

    // Variant widths (height scales to keep aspect ratio; never upscaled).
    'variants' => [
        'thumb' => (int) env('IMAGES_THUMB_WIDTH', 480),
        'medium' => (int) env('IMAGES_MEDIUM_WIDTH', 1024),
        'large' => (int) env('IMAGES_LARGE_WIDTH', 1920),
    ],

    'convert_to_webp' => (bool) env('IMAGES_CONVERT_TO_WEBP', true),
    'strip_exif' => (bool) env('IMAGES_STRIP_EXIF', true),

    /*
    | Skip re-encoding the master when the upload is already a JPEG/WebP
    | inside the size bounds, carries no EXIF, and is already compact
    | (bytes per pixel at or below the threshold). Variants are still built.
    */
    'skip_if_already_optimized' => (bool) env('IMAGES_SKIP_OPTIMIZED', true),
    'optimized_bytes_per_pixel' => (float) env('IMAGES_OPTIMIZED_BPP', 0.35),

    /*
    | Queueing. Optimization runs in App\Jobs\ProcessMedia. When true the job
    | is queued (requires a running worker); when false it runs synchronously
    | in the request. Defaults to false because a worker is not guaranteed.
    */
    'queue' => (bool) env('IMAGES_QUEUE', false),
    'queue_name' => env('IMAGES_QUEUE_NAME', 'media'),

    // Days a soft-deleted media item is kept before media:prune purges it.
    'trash_retention_days' => (int) env('IMAGES_TRASH_RETENTION_DAYS', 30),

];
