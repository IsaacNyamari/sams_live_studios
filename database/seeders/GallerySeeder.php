<?php

namespace Database\Seeders;

use App\Models\Album;
use App\Models\AlbumImage;
use App\Services\Media\MediaLibrary;
use Database\Seeders\Concerns\ImportsSiteImages;
use Illuminate\Database\Seeder;

/**
 * The studio's real portfolio albums (from samslivestudios.com/portfolio),
 * defined in config/site.php. Safe to re-run: albums are matched by slug
 * and photos by content hash.
 */
class GallerySeeder extends Seeder
{
    use ImportsSiteImages;

    public function run(MediaLibrary $library): void
    {
        foreach (config('site.albums') as $order => $data) {
            $album = Album::withTrashed()->updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'is_published' => true,
                    'sort_order' => $order,
                ],
            );

            if ($album->trashed()) {
                $album->restore();
            }

            if ($album->published_at === null) {
                $album->update(['published_at' => now()]);
            }

            $total = count($data['photos']);

            foreach ($data['photos'] as $position => $name) {
                $media = $this->importImage(
                    $library,
                    "images/site/portfolio/{$name}.webp",
                    "{$data['title']} — {$data['description']} Photo ".($position + 1)." of {$total}.",
                    "{$data['title']} ".($position + 1),
                );

                AlbumImage::updateOrCreate(
                    ['album_id' => $album->id, 'media_id' => $media->id],
                    ['sort_order' => $position, 'is_cover' => $position === 0, 'is_published' => true],
                );

                if ($position === 0) {
                    $album->update(['cover_media_id' => $media->id]);
                }
            }

            $this->command?->info("Album: {$album->title} ({$total} photos)");
        }
    }
}
