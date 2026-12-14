<?php

namespace App\Support;

use App\Models\Album;
use App\Models\AlbumImage;
use App\Models\Media;
use Illuminate\Support\Collection;

/**
 * Portfolio data for the public site, read from the gallery albums that
 * admins manage (published albums with at least one published image).
 *
 * @phpstan-type Photo array{full: string, thumb: string, alt: string}
 * @phpstan-type AlbumSummary array{slug: string, title: string, description: string, count: int, cover: Photo|null}
 * @phpstan-type AlbumDetail array{slug: string, title: string, description: string, count: int, cover: Photo|null, photos: list<Photo>}
 */
final class Portfolio
{
    /**
     * Published albums with their cover and photo count, in admin order.
     *
     * @return Collection<int, AlbumSummary>
     */
    public static function albums(): Collection
    {
        return Album::query()
            ->published()
            ->whereHas('publishedImages')
            ->with(['cover', 'publishedImages' => fn ($query) => $query->with('media')->limit(1)])
            ->withCount('publishedImages')
            ->orderBy('sort_order')
            ->orderByDesc('published_at')
            ->get()
            ->map(fn (Album $album): array => [
                'slug' => $album->slug,
                'title' => $album->title,
                'description' => (string) $album->description,
                'count' => (int) $album->getAttribute('published_images_count'),
                'cover' => self::photo($album->cover?->isReady() ? $album->cover : $album->publishedImages->first()?->media),
            ])
            ->values();
    }

    /**
     * One published album with all of its published photos.
     *
     * @return AlbumDetail|null
     */
    public static function find(?string $slug): ?array
    {
        if (blank($slug)) {
            return null;
        }

        $album = Album::query()->published()->where('slug', $slug)->first();

        if ($album === null) {
            return null;
        }

        $photos = array_values(array_filter(
            $album->publishedImages()->with('media')->get()
                ->map(fn (AlbumImage $image): ?array => self::photo($image->media, $image->displayCaption()))
                ->all(),
        ));

        if ($photos === []) {
            return null;
        }

        return [
            'slug' => $album->slug,
            'title' => $album->title,
            'description' => (string) $album->description,
            'count' => count($photos),
            'cover' => $photos[0],
            'photos' => $photos,
        ];
    }

    /** @return Photo|null */
    private static function photo(?Media $media, ?string $caption = null): ?array
    {
        if ($media === null || ! $media->isReady()) {
            return null;
        }

        $format = $media->hasWebp() ? 'webp' : 'fallback';

        return [
            'full' => (string) $media->url('large', $format),
            'thumb' => (string) $media->url('medium', $format),
            'alt' => $caption ?: $media->altText(),
        ];
    }
}
