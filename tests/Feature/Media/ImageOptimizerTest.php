<?php

use App\Models\Media;
use App\Services\Media\ImageOptimizer;
use App\Services\Media\ImageValidationException;
use App\Services\Media\MediaLibrary;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
});

function storeImage(string $bytes, string $name): Media
{
    return app(MediaLibrary::class)->store(uploadFrom($bytes, $name))->media;
}

function imageSizeOn(string $disk, string $path): array
{
    return getimagesizefromstring(Storage::disk($disk)->get($path));
}

test('it produces thumb, medium and large variants in WebP and a fallback format', function () {
    $media = storeImage(fixtureJpeg(3000, 2000), 'photo.jpg');

    expect($media->status)->toBe(Media::STATUS_READY)
        ->and(array_keys($media->variants))->toBe(['thumb', 'medium', 'large']);

    foreach (config('images.variants') as $name => $width) {
        $webp = $media->variants[$name]['webp'];
        $fallback = $media->variants[$name]['fallback'];

        expect($webp['mime'])->toBe('image/webp')
            ->and($fallback['mime'])->toBe('image/jpeg')
            ->and($webp['width'])->toBe($width)
            ->and($webp['height'])->toBe((int) round($width * 2000 / 3000));

        Storage::disk('public')->assertExists([$webp['path'], $fallback['path']]);
        expect(substr(Storage::disk('public')->get($webp['path']), 8, 4))->toBe('WEBP');
        expect(imageSizeOn('public', $fallback['path'])[0])->toBe($width);
    }
});

test('it resizes oversized images to the configured maximum while keeping aspect ratio', function () {
    $media = storeImage(fixtureJpeg(4000, 3000), 'huge.jpg');

    expect($media->width)->toBe(2560)->and($media->height)->toBe(1920);
    [$w, $h] = imageSizeOn('public', $media->path);
    expect([$w, $h])->toBe([2560, 1920]);
});

test('it never upscales small images', function () {
    $media = storeImage(fixtureJpeg(300, 200), 'small.jpg');

    expect($media->variants['large']['fallback']['width'])->toBe(300)
        ->and($media->variants['thumb']['fallback']['width'])->toBe(300)
        ->and($media->width)->toBe(300);
});

test('it reduces file size of heavy uploads', function () {
    $bytes = fixtureJpeg(2400, 1600, 100);
    $media = storeImage($bytes, 'heavy.jpg');

    expect($media->size)->toBeLessThan(strlen($bytes))
        ->and($media->variants['large']['webp']['size'])->toBeLessThan($media->variants['large']['fallback']['size']);
});

test('it preserves transparency with PNG fallbacks and alpha WebP', function () {
    $media = storeImage(fixturePngWithAlpha(), 'logo.png');

    expect($media->has_alpha)->toBeTrue()
        ->and($media->variants['thumb']['fallback']['mime'])->toBe('image/png');

    $webp = imagecreatefromstring(Storage::disk('public')->get($media->variants['medium']['webp']['path']));
    $corner = imagecolorat($webp, 1, 1);
    expect(($corner >> 24) & 0x7F)->toBe(127); // fully transparent corner survived

    $png = imagecreatefromstring(Storage::disk('public')->get($media->variants['medium']['fallback']['path']));
    expect((imagecolorat($png, 1, 1) >> 24) & 0x7F)->toBe(127);
});

test('opaque images get JPEG fallbacks', function () {
    $media = storeImage(fixtureJpeg(800, 600), 'opaque.jpg');

    expect($media->has_alpha)->toBeFalse()
        ->and($media->variants['medium']['fallback']['mime'])->toBe('image/jpeg');
});

test('it applies EXIF orientation before stripping metadata', function () {
    // 400x200 landscape pixels tagged "rotate 90° CW" => should display as 200x400 portrait.
    $media = storeImage(fixtureJpegWithOrientation(400, 200, 6), 'phone.jpg');

    expect($media->width)->toBe(200)->and($media->height)->toBe(400);

    $master = Storage::disk('public')->get($media->path);
    $tmp = tempnam(sys_get_temp_dir(), 'exif');
    file_put_contents($tmp, $master);
    $exif = @exif_read_data($tmp);
    expect($exif['Orientation'] ?? null)->toBeNull(); // metadata stripped
});

test('it skips re-encoding already optimized images but still builds variants', function () {
    $bytes = fixtureJpeg(1200, 800, 60, false); // compact, no EXIF, within bounds
    $media = storeImage($bytes, 'optimized.jpg');

    expect(Storage::disk('public')->get($media->path))->toBe($bytes)
        ->and($media->variants)->toHaveKeys(['thumb', 'medium', 'large']);
});

test('it re-encodes images that carry EXIF even when compact', function () {
    $bytes = fixtureJpegWithOrientation(1200, 800, 1);
    $media = storeImage($bytes, 'with-exif.jpg');

    expect(Storage::disk('public')->get($media->path))->not->toBe($bytes);
});

test('animated GIFs keep their animation and get static previews', function () {
    $gif = fixtureAnimatedGif();
    $media = storeImage($gif, 'anim.gif');

    expect($media->is_animated)->toBeTrue()
        ->and(Storage::disk('public')->get($media->path))->toBe($gif)
        ->and($media->variants['thumb']['webp']['mime'])->toBe('image/webp');
});

test('it keeps the untouched original privately', function () {
    $bytes = fixtureJpeg(500, 400);
    $media = storeImage($bytes, 'orig.jpg');

    expect($media->original_disk)->toBe('local')
        ->and(Storage::disk('local')->get($media->original_path))->toBe($bytes)
        ->and($media->storedFiles()['public'])->not->toContain($media->original_path);
});

test('it uses generated filenames, never the client filename', function () {
    $media = storeImage(fixtureJpeg(400, 300), '../../evil name.php.jpg');

    expect($media->path)->not->toContain('evil')
        ->and($media->original_path)->toEndWith('/original.jpg')
        ->and($media->original_filename)->toBe('evil name.php.jpg');
});

test('it rejects invalid input with a clear message', function (string $bytes, string $name, string $message) {
    expect(fn () => app(ImageOptimizer::class)->inspect(tap(tempnam(sys_get_temp_dir(), 'bad'), fn ($p) => file_put_contents($p, $bytes)), $name))
        ->toThrow(ImageValidationException::class, $message);
})->with([
    'text disguised as jpg' => fn () => ['<?php echo "x"; ?>', 'evil.jpg', 'not a supported image'],
    'svg' => fn () => ['<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', 'logo.svg', 'Only JPEG, PNG, WebP and GIF'],
    'executable extension' => fn () => [fixtureJpeg(50, 50), 'shell.php', 'Only JPEG, PNG, WebP and GIF'],
    'empty file' => fn () => ['', 'empty.jpg', 'empty'],
    'truncated jpeg' => fn () => [substr(fixtureJpeg(400, 300), 0, 300), 'cut.jpg', ''],
]);

test('it rejects images over the pixel and byte limits', function () {
    config(['images.max_pixels' => 100_000]);
    expect(fn () => storeImage(fixtureJpeg(500, 500), 'big.jpg'))->toThrow(ImageValidationException::class, 'MP');

    config(['images.max_pixels' => 40_000_000, 'images.max_upload_bytes' => 1000]);
    expect(fn () => storeImage(fixtureJpeg(500, 500), 'heavy.jpg'))->toThrow(ImageValidationException::class, 'maximum');

    expect(Media::count())->toBe(0);
});

test('processing failures are recorded, logged and keep the original', function () {
    $media = storeImage(fixtureJpeg(600, 400), 'ok.jpg');
    $goodVariants = $media->variants;

    // Corrupt the stored original, then reprocess.
    Storage::disk('local')->put($media->original_path, 'garbage');
    $ok = app(MediaLibrary::class)->process($media->fresh());

    $media->refresh();
    expect($ok)->toBeFalse()
        ->and($media->status)->toBe(Media::STATUS_FAILED)
        ->and($media->error)->not->toBeEmpty()
        ->and($media->variants)->toBe($goodVariants);
    Storage::disk('public')->assertExists($goodVariants['thumb']['webp']['path']);
});
