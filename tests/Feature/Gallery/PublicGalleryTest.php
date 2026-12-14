<?php

use App\Models\Album;
use App\Models\AlbumImage;
use App\Models\Media;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

function albumWith(array $albumAttrs = [], int $images = 2, array $imageAttrs = []): Album
{
    $album = Album::factory()->create($albumAttrs);
    for ($i = 0; $i < $images; $i++) {
        AlbumImage::create([
            'album_id' => $album->id,
            'media_id' => Media::factory()->create()->id,
            'sort_order' => $i,
            'is_published' => true,
            ...$imageAttrs,
        ]);
    }

    return $album;
}

test('the gallery lists only published albums that have published images', function () {
    $visible = albumWith(['title' => 'Visible Album']);
    albumWith(['title' => 'Draft Album', 'is_published' => false]);
    albumWith(['title' => 'Future Album', 'published_at' => now()->addWeek()]);
    albumWith(['title' => 'Hidden Images Album'], 2, ['is_published' => false]);

    $this->get(route('gallery.index'))
        ->assertOk()
        ->assertSee('Visible Album')
        ->assertDontSee('Draft Album')
        ->assertDontSee('Future Album')
        ->assertDontSee('Hidden Images Album');
});

test('the gallery shows an empty state when there are no albums', function () {
    $this->get(route('gallery.index'))->assertOk()->assertSee('No albums yet');
});

test('unpublished albums return 404 to the public', function () {
    $album = albumWith(['is_published' => false]);

    $this->get(route('gallery.show', $album->slug))->assertNotFound();
});

test('gallery managers can preview a draft album', function () {
    $album = albumWith(['is_published' => false]);

    $this->actingAs(userWithRole('editor'))
        ->get(route('gallery.show', $album->slug))
        ->assertOk()
        ->assertSee('Draft preview');
});

test('users without gallery permission cannot preview drafts', function () {
    $album = albumWith(['is_published' => false]);
    (new RolesAndPermissionsSeeder)->run();

    $this->actingAs(User::factory()->create())
        ->get(route('gallery.show', $album->slug))
        ->assertNotFound();
});

test('album pages render only published images in sort order', function () {
    $album = Album::factory()->create();
    $second = Media::factory()->create(['alt_text' => 'Second photo']);
    $first = Media::factory()->create(['alt_text' => 'First photo']);
    $hidden = Media::factory()->create(['alt_text' => 'Hidden photo']);
    AlbumImage::create(['album_id' => $album->id, 'media_id' => $second->id, 'sort_order' => 2]);
    AlbumImage::create(['album_id' => $album->id, 'media_id' => $first->id, 'sort_order' => 1]);
    AlbumImage::create(['album_id' => $album->id, 'media_id' => $hidden->id, 'sort_order' => 0, 'is_published' => false]);

    $this->get(route('gallery.show', $album->slug))
        ->assertOk()
        ->assertSeeInOrder(['First photo', 'Second photo'])
        ->assertDontSee('Hidden photo');
});

test('images whose media is not ready or trashed are not shown', function () {
    $album = Album::factory()->create();
    $pending = Media::factory()->pending()->create(['alt_text' => 'Pending photo']);
    $trashed = Media::factory()->create(['alt_text' => 'Trashed photo']);
    AlbumImage::create(['album_id' => $album->id, 'media_id' => $pending->id]);
    AlbumImage::create(['album_id' => $album->id, 'media_id' => $trashed->id]);
    $trashed->delete();

    $this->get(route('gallery.show', $album->slug))->assertOk()->assertSee('No photos in this album yet');
});

test('per-album captions override the media caption', function () {
    $album = Album::factory()->create();
    $a = Media::factory()->create(['caption' => 'Library caption A']);
    $b = Media::factory()->create(['caption' => 'Library caption B']);
    AlbumImage::create(['album_id' => $album->id, 'media_id' => $a->id, 'caption' => 'Album caption A']);
    AlbumImage::create(['album_id' => $album->id, 'media_id' => $b->id, 'caption' => null]);

    $this->get(route('gallery.show', $album->slug))
        ->assertSee('Album caption A')
        ->assertDontSee('Library caption A')
        ->assertSee('Library caption B');
});

test('the grid uses thumbnails and the lightbox uses medium/large, never originals', function () {
    $album = albumWith([], 1);
    $media = $album->images()->first()->media;

    $response = $this->get(route('gallery.show', $album->slug))->assertOk();
    $html = $response->getContent();

    expect($html)->toContain($media->variants['thumb']['webp']['path'])
        ->and($html)->toContain('loading="lazy"')
        ->and($html)->not->toContain($media->original_path)
        ->and($html)->toContain('width="'.$media->variants['thumb']['fallback']['width'].'"');

    $lightbox = $response->viewData('lightbox')->first();
    expect($lightbox['src'])->toContain('-large.')
        ->and($lightbox['webpSrcset'])->toContain('-medium.webp')
        ->and($lightbox['webpSrcset'])->toContain('-large.webp')
        ->and($lightbox['webpSrcset'])->not->toContain('-thumb.');
});

test('the lightbox dialog is accessible', function () {
    $album = albumWith([], 2);

    $this->get(route('gallery.show', $album->slug))
        ->assertSee('role="dialog"', false)
        ->assertSee('aria-modal="true"', false)
        ->assertSee('Previous photo')
        ->assertSee('Next photo')
        ->assertSee('Close (Esc)');
});

test('album images are paginated', function () {
    $album = albumWith([], 30);

    $response = $this->get(route('gallery.show', $album->slug));
    expect($response->viewData('images')->count())->toBe(24)
        ->and($response->viewData('images')->total())->toBe(30);

    expect($this->get(route('gallery.show', [$album->slug, 'page' => 2]))->viewData('images')->count())->toBe(6);
});
