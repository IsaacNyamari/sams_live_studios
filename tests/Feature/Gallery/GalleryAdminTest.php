<?php

use App\Models\Album;
use App\Models\AlbumImage;
use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
    $this->admin = userWithRole('admin');
    $this->actingAs($this->admin);
});

function albumImages(Album $album): array
{
    return AlbumImage::where('album_id', $album->id)->orderBy('sort_order')->pluck('media_id')->all();
}

test('admins can create, publish, reorder and delete albums', function () {
    Livewire::test('pages::admin.gallery.index')
        ->set('title', 'Studio Sessions')
        ->set('description', 'Recording sessions')
        ->call('create')
        ->assertRedirect();

    $album = Album::firstWhere('title', 'Studio Sessions');
    expect($album->slug)->toBe('studio-sessions')->and($album->is_published)->toBeFalse();

    $other = Album::factory()->create(['sort_order' => 5]);

    Livewire::test('pages::admin.gallery.index')
        ->call('togglePublish', $album->id)
        ->call('sort', $other->id, 0)
        ->call('delete', $album->id);

    $album = Album::withTrashed()->find($album->id);
    expect($album->is_published)->toBeTrue()
        ->and($album->published_at)->not->toBeNull()
        ->and($album->trashed())->toBeTrue()
        ->and($other->fresh()->sort_order)->toBe(0);
});

test('permanently deleting an album never deletes shared media', function () {
    $album = Album::factory()->create();
    $media = Media::factory()->create();
    AlbumImage::create(['album_id' => $album->id, 'media_id' => $media->id]);
    $album->delete();

    Livewire::test('pages::admin.gallery.index')->call('destroy', $album->id);

    expect(Album::withTrashed()->find($album->id))->toBeNull()
        ->and(AlbumImage::count())->toBe(0)
        ->and($media->fresh())->not->toBeNull();
});

test('album details can be edited', function () {
    $album = Album::factory()->unpublished()->create();

    Livewire::test('pages::admin.gallery.edit', ['album' => $album])
        ->set('title', 'Renamed')
        ->set('slug', 'renamed-album')
        ->set('is_published', true)
        ->call('saveAlbum')
        ->assertHasNoErrors();

    expect($album->fresh())
        ->title->toBe('Renamed')
        ->slug->toBe('renamed-album')
        ->is_published->toBeTrue();
});

test('image order persists via drag and drop sorting', function () {
    $album = Album::factory()->create();
    $ids = Media::factory()->count(3)->create()->pluck('id');
    foreach ($ids as $i => $id) {
        AlbumImage::create(['album_id' => $album->id, 'media_id' => $id, 'sort_order' => $i]);
    }
    $last = AlbumImage::where('media_id', $ids[2])->first();

    Livewire::test('pages::admin.gallery.edit', ['album' => $album])->call('sort', $last->id, 0);

    expect(albumImages($album))->toBe([$ids[2], $ids[0], $ids[1]]);
});

test('existing library media can be added to an album without copies', function () {
    $album = Album::factory()->create();
    $media = Media::factory()->count(2)->create();

    Livewire::test('pages::admin.gallery.edit', ['album' => $album])
        ->dispatch('media-picked', target: 'album-'.$album->id, ids: $media->pluck('id')->all())
        ->dispatch('media-picked', target: 'album-'.$album->id, ids: [$media[0]->id]); // duplicate skipped

    expect(albumImages($album))->toBe($media->pluck('id')->all())
        ->and(Media::count())->toBe(2);
});

test('image details, alt text, cover and publish state can be managed', function () {
    $album = Album::factory()->create();
    $media = Media::factory()->create(['alt_text' => null]);
    $image = AlbumImage::create(['album_id' => $album->id, 'media_id' => $media->id, 'is_published' => false]);

    // Alt text is required.
    Livewire::test('pages::admin.gallery.edit', ['album' => $album])
        ->call('edit', $image->id)
        ->set('img_alt', '')
        ->call('saveImage')
        ->assertHasErrors(['img_alt' => 'required']);

    // Publishing without alt text is refused.
    Livewire::test('pages::admin.gallery.edit', ['album' => $album])->call('togglePublished', $image->id);
    expect($image->fresh()->is_published)->toBeFalse();

    Livewire::test('pages::admin.gallery.edit', ['album' => $album])
        ->call('edit', $image->id)
        ->set('img_alt', 'Band on stage')
        ->set('img_caption', 'Opening night')
        ->set('img_published', true)
        ->call('saveImage')
        ->assertHasNoErrors()
        ->call('setCover', $image->id);

    expect($image->fresh())
        ->caption->toBe('Opening night')
        ->is_published->toBeTrue()
        ->is_cover->toBeTrue()
        ->and($media->fresh()->alt_text)->toBe('Band on stage')
        ->and($album->fresh()->cover_media_id)->toBe($media->id);
});

test('bulk publish skips images without alt text; bulk remove keeps media', function () {
    $album = Album::factory()->create();
    $withAlt = AlbumImage::create(['album_id' => $album->id, 'media_id' => Media::factory()->create(['alt_text' => 'ok'])->id, 'is_published' => false]);
    $noAlt = AlbumImage::create(['album_id' => $album->id, 'media_id' => Media::factory()->create(['alt_text' => null])->id, 'is_published' => false]);

    Livewire::test('pages::admin.gallery.edit', ['album' => $album])
        ->set('selected', [$withAlt->id, $noAlt->id])
        ->call('bulkPublish', true);

    expect($withAlt->fresh()->is_published)->toBeTrue()
        ->and($noAlt->fresh()->is_published)->toBeFalse();

    Livewire::test('pages::admin.gallery.edit', ['album' => $album])
        ->set('selected', [$withAlt->id, $noAlt->id])
        ->call('bulkRemove');

    expect(AlbumImage::count())->toBe(0)->and(Media::count())->toBe(2);
});

test('images can be moved to another album', function () {
    $from = Album::factory()->create();
    $to = Album::factory()->create();
    $media = Media::factory()->create();
    $image = AlbumImage::create(['album_id' => $from->id, 'media_id' => $media->id, 'caption' => 'Keep me']);
    $from->update(['cover_media_id' => $media->id]);

    Livewire::test('pages::admin.gallery.edit', ['album' => $from])
        ->set('selected', [$image->id])
        ->set('moveTo', $to->id)
        ->call('bulkMove');

    expect(albumImages($from))->toBe([])
        ->and(albumImages($to))->toBe([$media->id])
        ->and(AlbumImage::where('album_id', $to->id)->first()->caption)->toBe('Keep me')
        ->and($from->fresh()->cover_media_id)->toBeNull();
});

test('bulk upload validates each file independently and adds good ones to the album', function () {
    config(['images.max_pixels' => 1_000_000]);
    $album = Album::factory()->create();

    $component = Livewire::test('media-uploader', ['albumId' => $album->id])
        ->set('files.good1', uploadFrom(fixtureJpeg(600, 400), 'good1.jpg', 'image/jpeg'))
        ->set('files.toobig', uploadFrom(fixtureJpeg(1500, 1500), 'toobig.jpg', 'image/jpeg'))
        ->set('files.good2', uploadFrom(fixturePngWithAlpha(), 'good2.png', 'image/png'));

    $r1 = $component->call('process', 'good1')->effects['returns'][0];
    $r2 = $component->call('process', 'toobig')->effects['returns'][0];
    $r3 = $component->call('process', 'good2')->effects['returns'][0];

    expect($r1['status'])->toBe('ok')
        ->and($r2['status'])->toBe('error')
        ->and($r2['message'])->toContain('MP')
        ->and($r3['status'])->toBe('ok')
        ->and(AlbumImage::where('album_id', $album->id)->count())->toBe(2)
        ->and(Media::where('status', Media::STATUS_READY)->count())->toBe(2);

    // Uploads without alt text arrive unpublished.
    expect(AlbumImage::where('is_published', true)->count())->toBe(0);
});

test('bulk upload rejects duplicates already in the album', function () {
    $album = Album::factory()->create();
    $bytes = fixtureJpeg(500, 300);

    $component = Livewire::test('media-uploader', ['albumId' => $album->id])
        ->set('files.a', uploadFrom($bytes, 'a.jpg', 'image/jpeg'))
        ->set('files.b', uploadFrom($bytes, 'b.jpg', 'image/jpeg'));

    expect($component->call('process', 'a')->effects['returns'][0]['status'])->toBe('ok')
        ->and($component->call('process', 'b')->effects['returns'][0]['status'])->toBe('duplicate')
        ->and(Media::count())->toBe(1)
        ->and(AlbumImage::count())->toBe(1);
});

test('the temporary upload rejects non-image files before processing', function () {
    Livewire::test('media-uploader')
        ->set('files.x', UploadedFile::fake()->create('script.php', 1, 'application/x-php'))
        ->assertHasErrors('files.x');

    expect(Media::count())->toBe(0);
});

test('bulk uploads are rate limited per user', function () {
    config(['images.uploads_per_minute' => 1]);

    $component = Livewire::test('media-uploader')
        ->set('files.a', uploadFrom(fixtureJpeg(300, 200), 'a.jpg', 'image/jpeg'))
        ->set('files.b', uploadFrom(fixtureJpeg(310, 200), 'b.jpg', 'image/jpeg'));

    expect($component->call('process', 'a')->effects['returns'][0]['status'])->toBe('ok')
        ->and($component->call('process', 'b')->effects['returns'][0]['message'])->toContain('Too many uploads');
});
