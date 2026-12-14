<?php

namespace App\Services\Media;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Encoders\GifEncoder;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use Throwable;

/**
 * The single image pipeline for the whole CMS.
 *
 * Format and edge-case policy:
 *  - EXIF: orientation is applied on decode (autoOrientation), then all
 *    metadata is dropped because GD never writes EXIF when re-encoding.
 *  - Animated GIF: the original GIF is kept as the master so animation
 *    survives; variants are static WebP/PNG stills of the first frame.
 *  - SVG: rejected at validation (XSS vector, not optimizable by GD).
 *  - Transparency: detected; transparent images get PNG fallbacks and
 *    alpha-preserving WebP, opaque images get JPEG fallbacks.
 *  - Already-optimized JPEG/WebP (within bounds, no EXIF, compact) keep their
 *    bytes as the master; variants are still generated.
 *  - Never upscales, never stretches: every resize is scaleDown().
 */
class ImageOptimizer
{
    private const array EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    /**
     * Validate a file by its real content. Returns trustworthy metadata.
     *
     * @throws ImageValidationException
     */
    public function inspect(string $path, string $clientFilename): ImageInspection
    {
        $config = config('images');

        if (! is_file($path) || ! is_readable($path)) {
            throw new ImageValidationException('The uploaded file could not be read.');
        }

        $extension = Str::lower(pathinfo($clientFilename, PATHINFO_EXTENSION));
        if (! in_array($extension, $config['allowed_extensions'], true)) {
            throw new ImageValidationException('Only JPEG, PNG, WebP and GIF images are allowed.');
        }

        $size = (int) filesize($path);
        if ($size <= 0) {
            throw new ImageValidationException('The file is empty.');
        }
        if ($size > $config['max_upload_bytes']) {
            throw new ImageValidationException(sprintf(
                'The file is %s; the maximum is %s.',
                self::humanBytes($size),
                self::humanBytes($config['max_upload_bytes']),
            ));
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: '';
        if (! in_array($mime, $config['allowed_mimes'], true)) {
            throw new ImageValidationException('The file content is not a supported image (detected '.($mime ?: 'unknown').').');
        }

        $info = @getimagesize($path);
        if ($info === false || $info['mime'] !== $mime) {
            throw new ImageValidationException('The image data is invalid or does not match its type.');
        }

        [$width, $height] = $info;
        if ($width < 1 || $height < 1) {
            throw new ImageValidationException('The image has invalid dimensions.');
        }
        if ($width * $height > $config['max_pixels']) {
            throw new ImageValidationException(sprintf(
                'The image is %d×%d (%.1f MP); the maximum is %.0f MP.',
                $width, $height, $width * $height / 1_000_000, $config['max_pixels'] / 1_000_000,
            ));
        }

        // Full decode proves the content is a real, intact image.
        $this->withProcessingLimits(function () use ($path) {
            try {
                $this->manager()->decodePath($path);
            } catch (Throwable) {
                throw new ImageValidationException('The image is corrupt or cannot be decoded.');
            }
        });

        $hash = hash_file('sha256', $path);
        if ($hash === false) {
            throw new ImageValidationException('The uploaded file could not be read.');
        }

        return new ImageInspection(
            mime: $mime,
            extension: $this->extensionFor($mime),
            width: $width,
            height: $height,
            size: $size,
            hash: $hash,
        );
    }

    /**
     * Produce the optimized master and all variants for a source image,
     * written to `$directory` on the configured public disk.
     *
     * @return array{path: string, width: int, height: int, size: int, has_alpha: bool, is_animated: bool, variants: array<string, array<string, array{path: string, width: int, height: int, size: int, mime: string}>>, files: list<string>}
     */
    public function optimize(string $sourcePath, string $mime, string $directory): array
    {
        return $this->withProcessingLimits(function () use ($sourcePath, $mime, $directory) {
            $config = config('images');
            $disk = Storage::disk($config['disk']);
            $token = Str::lower(Str::random(8)); // cache-busting per processing run
            $files = [];

            $image = $this->manager()->decodePath($sourcePath);
            $isAnimated = $mime === 'image/gif' && $image->isAnimated();
            if ($isAnimated) {
                $animated = $image;
                $image = (clone $image)->removeAnimation(0);
            }

            $hasAlpha = $mime !== 'image/jpeg' && $this->hasAlpha($image);
            $fallbackMime = $hasAlpha ? 'image/png' : 'image/jpeg';

            // Master.
            if ($isAnimated) {
                $masterBytes = (string) file_get_contents($sourcePath);
                $masterMime = 'image/gif';
                $masterWidth = $animated->width();
                $masterHeight = $animated->height();
            } elseif ($this->isAlreadyOptimized($sourcePath, $mime, $image)) {
                $masterBytes = (string) file_get_contents($sourcePath);
                $masterMime = $mime;
                $masterWidth = $image->width();
                $masterHeight = $image->height();
            } else {
                $master = (clone $image)->scaleDown($config['max_width'], $config['max_height']);
                $masterMime = $fallbackMime;
                $masterBytes = $this->encode($master, $masterMime);
                $masterWidth = $master->width();
                $masterHeight = $master->height();
            }

            $masterPath = "{$directory}/{$token}-master.".self::EXTENSIONS[$masterMime];
            $disk->put($masterPath, $masterBytes);
            $files[] = $masterPath;

            // Variants: each in WebP (preferred) plus a JPEG/PNG fallback.
            $variants = [];
            foreach ($config['variants'] as $name => $width) {
                $scaled = (clone $image)->scaleDown($width, (int) round($width * 4));
                $formats = $config['convert_to_webp'] ? ['webp' => 'image/webp'] : [];
                $formats['fallback'] = $fallbackMime;

                foreach ($formats as $key => $variantMime) {
                    $bytes = $this->encode($scaled, $variantMime);
                    $path = "{$directory}/{$token}-{$name}.".self::EXTENSIONS[$variantMime];
                    $disk->put($path, $bytes);
                    $files[] = $path;

                    $variants[$name][$key] = [
                        'path' => $path,
                        'width' => $scaled->width(),
                        'height' => $scaled->height(),
                        'size' => strlen($bytes),
                        'mime' => $variantMime,
                    ];
                }
            }

            return [
                'path' => $masterPath,
                'mime' => $masterMime,
                'width' => $masterWidth,
                'height' => $masterHeight,
                'size' => strlen($masterBytes),
                'has_alpha' => $hasAlpha,
                'is_animated' => $isAnimated,
                'variants' => $variants,
                'files' => $files,
            ];
        });
    }

    public function extensionFor(string $mime): string
    {
        return self::EXTENSIONS[$mime] ?? 'bin';
    }

    private function manager(): ImageManager
    {
        return new ImageManager(
            GdDriver::class,
            autoOrientation: true,
            decodeAnimation: true,
            strip: (bool) config('images.strip_exif'),
        );
    }

    private function encode(ImageInterface $image, string $mime): string
    {
        $config = config('images');

        $encoder = match ($mime) {
            'image/webp' => new WebpEncoder(quality: $config['quality_webp']),
            'image/jpeg' => new JpegEncoder(quality: $config['quality_jpeg'], progressive: true),
            'image/png' => new PngEncoder,
            'image/gif' => new GifEncoder,
            default => throw new \InvalidArgumentException("Unsupported output type {$mime}."),
        };

        return (string) $image->encode($encoder);
    }

    /**
     * Skip re-encoding the master for compact JPEG/WebP files that are within
     * bounds and carry no EXIF (so nothing private is retained).
     */
    private function isAlreadyOptimized(string $path, string $mime, ImageInterface $image): bool
    {
        $config = config('images');

        if (! $config['skip_if_already_optimized'] || ! in_array($mime, ['image/jpeg', 'image/webp'], true)) {
            return false;
        }

        if ($image->width() > $config['max_width'] || $image->height() > $config['max_height']) {
            return false;
        }

        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($path, 'IFD0,GPS,EXIF');
            if (is_array($exif) && $exif !== []) {
                return false;
            }
        }

        $bytesPerPixel = filesize($path) / max(1, $image->width() * $image->height());

        return $bytesPerPixel <= $config['optimized_bytes_per_pixel'];
    }

    /**
     * Detect real transparency by sampling a small copy for non-opaque pixels.
     */
    private function hasAlpha(ImageInterface $image): bool
    {
        $sample = (clone $image)->scaleDown(96, 96);
        $gd = $sample->core()->native();

        if (! $gd instanceof \GdImage) {
            return false;
        }

        $w = imagesx($gd);
        $h = imagesy($gd);
        $trueColor = imageistruecolor($gd);

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $index = imagecolorat($gd, $x, $y);
                if ($index === false) {
                    continue;
                }
                $alpha = $trueColor ? ($index >> 24) & 0x7F : imagecolorsforindex($gd, $index)['alpha'];
                if ($alpha > 0) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Raise the memory ceiling only while decoding/encoding.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function withProcessingLimits(callable $callback): mixed
    {
        $previous = ini_get('memory_limit');
        $target = (string) config('images.processing_memory_limit');

        if ($previous !== '-1' && self::toBytes($target) > self::toBytes((string) $previous)) {
            ini_set('memory_limit', $target);
        }

        try {
            return $callback();
        } finally {
            ini_set('memory_limit', (string) $previous);
        }
    }

    private static function toBytes(string $value): int
    {
        $value = trim($value);
        $unit = strtolower(substr($value, -1));
        $number = (int) $value;

        return match ($unit) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }

    public static function humanBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        $value = (float) $bytes;
        while ($value >= 1024 && $i < count($units) - 1) {
            $value /= 1024;
            $i++;
        }

        return ($i === 0 ? (int) $value : number_format($value, 1)).' '.$units[$i];
    }
}
