<?php

namespace Database\Seeders\Concerns;

use App\Models\Media;
use App\Services\Media\MediaLibrary;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Imports the organisation's own images (shipped in public/images/site)
 * into the media library. The library de-duplicates by content hash, so
 * re-running a seeder reuses the existing Media rows.
 */
trait ImportsSiteImages
{
    /**
     * @param  string  $relativePath  path under public/, e.g. images/site/logo-mark.png
     */
    protected function importImage(MediaLibrary $library, string $relativePath, string $altText, ?string $title = null): Media
    {
        $path = public_path($relativePath);

        if (! is_file($path)) {
            throw new RuntimeException("Seed image is missing: {$relativePath}");
        }

        $file = new UploadedFile($path, basename($path), null, null, true);

        $media = $library->store($file, null, array_filter([
            'alt_text' => $altText,
            'title' => $title,
        ]))->media;

        // Fill in descriptive text on media that already existed without it.
        if (blank($media->alt_text)) {
            $media->update(['alt_text' => $altText]);
        }

        return $media;
    }
}
