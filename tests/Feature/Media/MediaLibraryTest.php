<?php

use App\Jobs\ProcessMedia;
use App\Models\Album;
use App\Models\AlbumImage;
use App\Models\Media;
use App\Models\Post;
use App\Models\Project;
use App\Services\Media\MediaInUseException;
use App\Services\Media\MediaLibrary;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
    $this->library = app(MediaLibrary::class);
});

test('identical uploads are deduplicated by content hash', function () {
    $bytes = fixtureJpeg(500, 400);

    $first = $this->library->store(uploadFrom($bytes, 'a.jpg'));
    $second = $this->library->store(uploadFrom($bytes, 'copy-of-a.jpg'));

    expect($first->duplicate)->toBeFalse()
        ->and($second->duplicate)->toBeTrue()
        ->and($second->media->id)->toBe($first->media->id)
        ->and(Media::count())->toBe(1);
});

test('re-uploading a trashed image restores it instead of duplicating', function () {
    $bytes = fixtureJpeg(500, 400);
    $media = $this->library->store(uploadFrom($bytes, 'a.jpg'))->media;
    $this->library->delete($media);

    $again = $this->library->store(uploadFrom($bytes, 'a.jpg'));

    expect($again->media->id)->toBe($media->id)
        ->and($again->media->trashed())->toBeFalse()
        ->and(Media::withTrashed()->count())->toBe(1);
});

test('one media item can be reused across posts, projects and albums', function () {
    $media = $this->library->store(uploadFrom(fixtureJpeg(), 'shared.jpg'))->media;

    $post = Post::create(['title' => 'P', 'slug' => 'p']);
    $project = Project::create(['title' => 'Pr', 'slug' => 'pr']);
    $album = Album::factory()->create();

    $post->syncMedia('featured', $media->id);
    $project->syncMedia('gallery', [$media->id]);
    AlbumImage::create(['album_id' => $album->id, 'media_id' => $media->id]);

    expect($post->firstMedia('featured')->id)->toBe($media->id)
        ->and($project->getMedia('gallery')->pluck('id')->all())->toBe([$media->id])
        ->and($media->usageCount())->toBe(3)
        ->and(Media::count())->toBe(1);

    $types = $this->library->usages($media)->pluck('type')->all();
    expect($types)->toContain('Blog post', 'Project', 'Gallery album');
});

test('syncMedia keeps the requested order and ignores unknown ids', function () {
    $a = Media::factory()->create();
    $b = Media::factory()->create();
    $c = Media::factory()->create();
    $project = Project::create(['title' => 'Pr', 'slug' => 'pr']);

    $project->syncMedia('gallery', [$c->id, 99999, $a->id, $b->id]);

    expect($project->getMedia('gallery')->pluck('id')->all())->toBe([$c->id, $a->id, $b->id]);
});

test('deleting referenced media is blocked and lists where it is used', function () {
    $media = Media::factory()->create();
    $post = Post::create(['title' => 'Hello', 'slug' => 'hello']);
    $post->syncMedia('featured', $media->id);

    try {
        $this->library->delete($media);
        $this->fail('Expected MediaInUseException');
    } catch (MediaInUseException $e) {
        expect($e->usages)->toHaveCount(1)
            ->and($e->usages->first()['label'])->toContain('Hello');
    }

    expect($media->fresh()->trashed())->toBeFalse();
});

test('album cover references also block deletion', function () {
    $media = Media::factory()->create();
    Album::factory()->create(['cover_media_id' => $media->id]);

    expect(fn () => $this->library->delete($media))->toThrow(MediaInUseException::class);
});

test('unreferenced media is soft deleted', function () {
    $media = Media::factory()->create();

    $this->library->delete($media);

    expect($media->fresh()->trashed())->toBeTrue();
});

test('force delete detaches every reference and removes all files', function () {
    $media = $this->library->store(uploadFrom(fixtureJpeg(), 'gone.jpg'))->media;
    $files = $media->storedFiles();
    $post = Post::create(['title' => 'Hello', 'slug' => 'hello']);
    $post->syncMedia('featured', $media->id);
    $album = Album::factory()->create(['cover_media_id' => $media->id]);
    AlbumImage::create(['album_id' => $album->id, 'media_id' => $media->id]);

    $this->library->forceDelete($media);

    expect(Media::withTrashed()->find($media->id))->toBeNull()
        ->and($post->fresh()->getMedia('featured'))->toBeEmpty()
        ->and($album->fresh()->cover_media_id)->toBeNull()
        ->and(AlbumImage::count())->toBe(0)
        ->and(Post::count())->toBe(1);

    Storage::disk('public')->assertMissing($files['public']);
    Storage::disk('local')->assertMissing($files['local']);
});

test('deleting content keeps the shared media', function () {
    $media = Media::factory()->create();
    $post = Post::create(['title' => 'Hello', 'slug' => 'hello']);
    $post->syncMedia('featured', $media->id);

    $post->delete();

    expect($media->fresh())->not->toBeNull()
        ->and($media->fresh()->usageCount())->toBe(0);
});

test('replacing an image keeps the record and references, with new cache-busted files', function () {
    $media = $this->library->store(uploadFrom(fixtureJpeg(800, 600), 'v1.jpg'))->media;
    $post = Post::create(['title' => 'Hello', 'slug' => 'hello']);
    $post->syncMedia('featured', $media->id);
    $oldFiles = $media->storedFiles();
    $oldPath = $media->path;

    $replaced = $this->library->replace($media, uploadFrom(fixturePngWithAlpha(640, 480), 'v2.png'));

    expect($replaced->id)->toBe($media->id)
        ->and($replaced->status)->toBe(Media::STATUS_READY)
        ->and($replaced->mime_type)->toBe('image/png')
        ->and($replaced->path)->not->toBe($oldPath)
        ->and($post->fresh()->firstMedia('featured')->id)->toBe($media->id);

    Storage::disk('public')->assertMissing($oldFiles['public']);
    Storage::disk('local')->assertMissing($oldFiles['local']);
    Storage::disk('public')->assertExists($replaced->storedFiles()['public']);
});

test('optimization is queued when a queue is configured', function () {
    Queue::fake();
    config(['images.queue' => true]);

    $media = $this->library->store(uploadFrom(fixtureJpeg(), 'q.jpg'))->media;

    expect($media->status)->toBe(Media::STATUS_PENDING)->and($media->variants)->toBeNull();
    Queue::assertPushed(ProcessMedia::class, fn ($job) => $job->mediaId === $media->id);

    (new ProcessMedia($media->id))->handle($this->library);
    expect($media->fresh()->status)->toBe(Media::STATUS_READY);
});

test('the unused scope finds media referenced nowhere', function () {
    $used = Media::factory()->create();
    $unused = Media::factory()->create();
    Post::create(['title' => 'x', 'slug' => 'x'])->syncMedia('featured', $used->id);

    expect(Media::unused()->pluck('id')->all())->toBe([$unused->id]);
});

test('media:optimize backfills unprocessed images', function () {
    config(['images.queue' => true]);
    Queue::fake();
    $media = $this->library->store(uploadFrom(fixtureJpeg(), 'later.jpg'))->media;
    expect($media->status)->toBe(Media::STATUS_PENDING);

    $this->artisan('media:optimize')->assertSuccessful();

    expect($media->fresh()->status)->toBe(Media::STATUS_READY)
        ->and($media->fresh()->variants)->toHaveKeys(['thumb', 'medium', 'large']);
});

test('media:prune purges expired trash and orphaned files but keeps live files', function () {
    $live = $this->library->store(uploadFrom(fixtureJpeg(400, 300), 'live.jpg'))->media;
    $trashed = $this->library->store(uploadFrom(fixtureJpeg(300, 200), 'old.jpg'))->media;
    $trashed->delete();
    Media::withTrashed()->whereKey($trashed->id)->update(['deleted_at' => now()->subDays(40)]);

    Storage::disk('public')->put('media/2020/01/orphan/stray.webp', 'x');
    touch(Storage::disk('public')->path('media/2020/01/orphan/stray.webp'), now()->subDays(3)->timestamp);
    Storage::disk('public')->put('media/2020/01/fresh/in-flight.webp', 'x');

    $this->artisan('media:prune')->assertSuccessful();

    expect(Media::withTrashed()->find($trashed->id))->toBeNull();
    Storage::disk('public')->assertMissing('media/2020/01/orphan/stray.webp');
    Storage::disk('public')->assertExists('media/2020/01/fresh/in-flight.webp');
    Storage::disk('public')->assertExists($live->storedFiles()['public']);
});
