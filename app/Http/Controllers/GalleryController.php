<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\AlbumImage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class GalleryController extends Controller
{
    /** Published albums that have at least one published image. */
    public function index(): View
    {
        $albums = Album::query()
            ->published()
            ->whereHas('publishedImages')
            ->with([
                'cover',
                'publishedImages' => fn ($q) => $q->with('media')->limit(1),
            ])
            ->withCount('publishedImages')
            ->orderBy('sort_order')->orderByDesc('published_at')
            ->paginate(12);

        return view('gallery.index', ['albums' => $albums]);
    }

    /**
     * Album page. Unpublished albums 404 for the public; signed-in gallery
     * managers see them as a draft preview.
     */
    public function show(Request $request, string $slug): View
    {
        $album = Album::where('slug', $slug)->firstOrFail();

        $isPreview = ! $album->isPubliclyVisible();
        abort_if($isPreview && ! $request->user()?->can('gallery.manage'), 404);

        $images = $album->publishedImages()->with('media')->paginate(24)->withQueryString();

        $lightbox = $images->getCollection()->map(fn (AlbumImage $image) => [
            'id' => $image->id,
            'alt' => $image->media->altText(),
            'title' => $image->displayTitle(),
            'caption' => $image->displayCaption(),
            'description' => $image->displayDescription(),
            'width' => $image->media->variantSize('large')['width'],
            'height' => $image->media->variantSize('large')['height'],
            'animated' => $image->media->is_animated,
            'src' => $image->media->is_animated ? $image->media->masterUrl() : $image->media->url('large'),
            'srcset' => $image->media->srcset('fallback', ['medium', 'large']),
            'webpSrcset' => $image->media->hasWebp() ? $image->media->srcset('webp', ['medium', 'large']) : null,
        ])->values();

        return view('gallery.show', [
            'album' => $album,
            'images' => $images,
            'lightbox' => $lightbox,
            'isPreview' => $isPreview,
        ]);
    }
}
