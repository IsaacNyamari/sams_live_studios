<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Read-only access to the portfolio albums defined in config/site.php.
 * Photos live in public/images/site/portfolio as `{name}.webp` (large)
 * and `{name}-thumb.webp` (grid thumbnail).
 *
 * @phpstan-type Photo array{full: string, thumb: string}
 * @phpstan-type Album array{slug: string, title: string, description: string, category: string, cover: Photo, photos: non-empty-list<Photo>}
 */
final class Portfolio
{
    /**
     * @return Collection<int, Album>
     */
    public static function albums(): Collection
    {
        /** @var list<array{slug: string, title: string, description: string, category: string, photos: non-empty-list<string>}> $config */
        $config = config('site.albums', []);

        $albums = [];

        foreach ($config as $album) {
            $photos = array_map(self::photo(...), $album['photos']);

            $albums[] = [
                'slug' => $album['slug'],
                'title' => $album['title'],
                'description' => $album['description'],
                'category' => $album['category'],
                'cover' => $photos[0],
                'photos' => $photos,
            ];
        }

        return new Collection($albums);
    }

    /**
     * @return Album|null
     */
    public static function find(?string $slug): ?array
    {
        return $slug === null ? null : self::albums()->firstWhere('slug', $slug);
    }

    /** @return list<string> */
    public static function categories(): array
    {
        return array_values(array_unique(self::albums()->map(fn (array $album): string => $album['category'])->all()));
    }

    /** @return Photo */
    private static function photo(string $name): array
    {
        return [
            'full' => asset("images/site/portfolio/{$name}.webp"),
            'thumb' => asset("images/site/portfolio/{$name}-thumb.webp"),
        ];
    }
}
