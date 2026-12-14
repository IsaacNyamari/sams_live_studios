<?php

namespace Database\Factories;

use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Lightweight Media rows (files are not written). For real files, upload
 * through App\Services\Media\MediaLibrary::store() instead.
 *
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    public function definition(): array
    {
        $dir = 'media/'.now()->format('Y/m').'/'.Str::uuid();
        $width = fake()->numberBetween(1200, 2560);
        $height = (int) round($width * fake()->randomElement([0.5625, 0.6667, 0.75, 1, 1.5]));

        $variants = [];
        foreach (config('images.variants') as $name => $w) {
            $vw = min($w, $width);
            $vh = (int) round($height * $vw / $width);
            $variants[$name] = [
                'webp' => ['path' => "{$dir}/abc-{$name}.webp", 'width' => $vw, 'height' => $vh, 'size' => 20_000, 'mime' => 'image/webp'],
                'fallback' => ['path' => "{$dir}/abc-{$name}.jpg", 'width' => $vw, 'height' => $vh, 'size' => 30_000, 'mime' => 'image/jpeg'],
            ];
        }

        return [
            'disk' => config('images.disk'),
            'path' => "{$dir}/abc-master.jpg",
            'original_disk' => config('images.originals_disk'),
            'original_path' => "{$dir}/original.jpg",
            'original_filename' => fake()->word().'.jpg',
            'original_size' => 2_000_000,
            'mime_type' => 'image/jpeg',
            'width' => $width,
            'height' => $height,
            'size' => 400_000,
            'hash' => hash('sha256', Str::random(40)),
            'alt_text' => fake()->sentence(4),
            'title' => fake()->words(3, true),
            'caption' => null,
            'variants' => $variants,
            'status' => Media::STATUS_READY,
            'processed_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => Media::STATUS_PENDING, 'variants' => null, 'path' => null]);
    }

    public function failed(): static
    {
        return $this->state(['status' => Media::STATUS_FAILED, 'error' => 'Processing failed.']);
    }
}
