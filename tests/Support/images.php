<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Encoders\GifEncoder;
use Intervention\Image\ImageManager;

/*
 * Image fixtures generated on the fly with GD, so the suite needs no binary
 * files in the repository.
 */

function fixtureJpeg(int $width = 800, int $height = 600, int $quality = 95, bool $noisy = true): string
{
    $img = imagecreatetruecolor($width, $height);
    for ($y = 0; $y < $height; $y += 2) {
        $c = imagecolorallocate($img, (int) (255 * $y / $height), 120, (int) (255 - 255 * $y / $height));
        imagefilledrectangle($img, 0, $y, $width, $y + 1, $c);
    }
    if ($noisy) {
        mt_srand(42);
        for ($i = 0; $i < $width * $height / 40; $i++) {
            imagesetpixel($img, mt_rand(0, $width - 1), mt_rand(0, $height - 1), imagecolorallocate($img, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255)));
        }
    }
    ob_start();
    imagejpeg($img, null, $quality);

    return (string) ob_get_clean();
}

function fixturePngWithAlpha(int $width = 600, int $height = 400): string
{
    $img = imagecreatetruecolor($width, $height);
    imagealphablending($img, false);
    imagesavealpha($img, true);
    imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
    imagefilledellipse($img, (int) ($width / 2), (int) ($height / 2), (int) ($width / 2), (int) ($height / 2), imagecolorallocatealpha($img, 200, 40, 40, 0));
    ob_start();
    imagepng($img);

    return (string) ob_get_clean();
}

/** A JPEG whose EXIF Orientation tag is set (6 = rotate 90° clockwise). */
function fixtureJpegWithOrientation(int $width, int $height, int $orientation): string
{
    $jpeg = fixtureJpeg($width, $height, 90, false);

    // Minimal little-endian TIFF with one IFD0 entry: Orientation (0x0112), SHORT, 1.
    $tiff = 'II'.pack('v', 42).pack('V', 8)
        .pack('v', 1)
        .pack('v', 0x0112).pack('v', 3).pack('V', 1).pack('v', $orientation).pack('v', 0)
        .pack('V', 0);
    $payload = "Exif\0\0".$tiff;
    $app1 = "\xFF\xE1".pack('n', strlen($payload) + 2).$payload;

    // Insert right after SOI (FFD8).
    return substr($jpeg, 0, 2).$app1.substr($jpeg, 2);
}

function fixtureAnimatedGif(): string
{
    $manager = new ImageManager(GdDriver::class);
    $frame = function (array $rgb): string {
        $img = imagecreatetruecolor(60, 40);
        imagefill($img, 0, 0, imagecolorallocate($img, ...$rgb));
        ob_start();
        imagepng($img);

        return (string) ob_get_clean();
    };

    $image = $manager->createImage(60, 40, function ($animation) use ($frame) {
        $animation->add($frame([255, 0, 0]), 0.2);
        $animation->add($frame([0, 0, 255]), 0.2);
    });

    return (string) $image->encode(new GifEncoder);
}

function uploadFrom(string $bytes, string $name, ?string $mime = null): UploadedFile
{
    // Testing\File works both with services and with Livewire's upload faking.
    return UploadedFile::fake()->createWithContent($name, $bytes);
}

function userWithRole(string $role = 'admin'): User
{
    (new RolesAndPermissionsSeeder)->run();
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}
