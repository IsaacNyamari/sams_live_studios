<?php

namespace Database\Seeders;

use App\Models\Album;
use App\Models\AlbumImage;
use App\Services\Media\MediaLibrary;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

/**
 * DEMO ONLY: makes the public gallery reviewable in local development.
 * Albums are clearly labelled "Demo" and contain generated abstract images,
 * not invented organizational activities. Not called by DatabaseSeeder.
 *
 *   php artisan db:seed --class=DemoGallerySeeder
 */
class DemoGallerySeeder extends Seeder
{
    public function run(MediaLibrary $library): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('DemoGallerySeeder refuses to run in production.');

            return;
        }

        $albums = [
            ['Demo album A', 'Demo content for reviewing the gallery layout. Replace with real albums.', 9],
            ['Demo album B', 'Second demo album with mixed portrait and landscape images.', 7],
            ['Demo album C (draft)', 'Unpublished demo album for testing draft preview.', 4],
        ];

        foreach ($albums as $i => [$title, $description, $count]) {
            $album = Album::create([
                'title' => $title,
                'slug' => Album::uniqueSlug($title),
                'description' => $description,
                'is_published' => ! str_contains($title, 'draft'),
                'published_at' => now(),
                'sort_order' => $i,
            ]);

            for ($n = 0; $n < $count; $n++) {
                $file = $this->generateImage($i * 100 + $n);
                $result = $library->store($file, null, [
                    'title' => "{$title} image ".($n + 1),
                    'alt_text' => 'Abstract demo image '.($n + 1)." in {$title}",
                ]);
                AlbumImage::create([
                    'album_id' => $album->id,
                    'media_id' => $result->media->id,
                    'caption' => $n % 3 === 0 ? 'Demo caption '.($n + 1) : null,
                    'sort_order' => $n,
                    'is_cover' => $n === 0,
                    'is_published' => true,
                ]);
                if ($n === 0) {
                    $album->update(['cover_media_id' => $result->media->id]);
                }
            }
        }
    }

    private function generateImage(int $seed): UploadedFile
    {
        mt_srand($seed);
        $portrait = $seed % 3 === 1;
        [$w, $h] = $portrait ? [1600, 2200] : [3000, 2000];

        $img = imagecreatetruecolor($w, $h);
        [$r1, $g1, $b1] = [mt_rand(20, 120), mt_rand(20, 120), mt_rand(60, 200)];
        [$r2, $g2, $b2] = [mt_rand(120, 255), mt_rand(60, 200), mt_rand(20, 160)];
        for ($y = 0; $y < $h; $y += 4) {
            $t = $y / $h;
            $c = imagecolorallocate($img, $this->channel($r1 + ($r2 - $r1) * $t), $this->channel($g1 + ($g2 - $g1) * $t), $this->channel($b1 + ($b2 - $b1) * $t));
            if ($c !== false) {
                imagefilledrectangle($img, 0, $y, $w, $y + 3, $c);
            }
        }
        for ($k = 0; $k < 12; $k++) {
            $c = imagecolorallocatealpha($img, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255), mt_rand(60, 100));
            $d = mt_rand((int) ($w / 10), (int) ($w / 3));
            if ($c !== false) {
                imagefilledellipse($img, mt_rand(0, $w), mt_rand(0, $h), $d, $d, $c);
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'demo').'.jpg';
        imagejpeg($img, $path, 95);

        return new UploadedFile($path, "demo-{$seed}.jpg", 'image/jpeg', null, true);
    }

    /** @return int<0, 255> */
    private function channel(float $value): int
    {
        return max(0, min(255, (int) $value));
    }
}
