<?php

namespace App\Services\Media;

/**
 * Facts about an upload derived from its real content, never from the client.
 */
final readonly class ImageInspection
{
    public function __construct(
        public string $mime,
        public string $extension,
        public int $width,
        public int $height,
        public int $size,
        public string $hash,
    ) {}
}
