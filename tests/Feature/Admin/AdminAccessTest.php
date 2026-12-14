<?php

use App\Models\Album;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\Media\MediaLibrary;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
});

test('guests are redirected from admin pages', function (string $uri) {
    $this->get($uri)->assertRedirect(route('login'));
})->with(['/admin/media', '/admin/gallery', '/admin/posts', '/admin/settings']);

test('users without a CMS role are forbidden', function (string $uri) {
    (new RolesAndPermissionsSeeder)->run();
    $this->actingAs(User::factory()->create())->get($uri)->assertForbidden();
})->with(['/admin/media', '/admin/gallery', '/admin/posts', '/admin/pages/home', '/admin/settings']);

test('admins can open every admin page', function () {
    $this->actingAs(userWithRole('admin'));
    $album = Album::factory()->create();
    Media::factory()->count(3)->create();

    foreach (['/admin/media', '/admin/gallery', "/admin/gallery/albums/{$album->id}", '/admin/posts', '/admin/posts/create',
        '/admin/projects', '/admin/services', '/admin/testimonials', '/admin/pages/home', '/admin/pages/about', '/admin/settings'] as $uri) {
        $this->get($uri)->assertOk();
    }
});

test('editors cannot force delete media or change site settings', function () {
    $this->actingAs(userWithRole('editor'));
    $media = Media::factory()->create();

    Livewire::test('pages::admin.media.index')
        ->call('open', $media->id)
        ->call('forceDelete')
        ->assertForbidden();

    $this->get('/admin/settings')->assertForbidden();
    expect($media->fresh())->not->toBeNull();
});

test('the media library blocks deleting referenced media and shows usages', function () {
    $this->actingAs(userWithRole('admin'));
    $media = Media::factory()->create();
    Post::create(['title' => 'Launch post', 'slug' => 'launch'])->syncMedia('featured', $media->id);

    Livewire::test('pages::admin.media.index')
        ->call('open', $media->id)
        ->assertSee('Launch post')
        ->call('delete')
        ->assertSet('blockingUsages', fn ($u) => count($u) === 1)
        ->assertSee('still in use');

    expect($media->fresh()->trashed())->toBeFalse();
});

test('the media library edits metadata, filters unused and replaces images', function () {
    $this->actingAs(userWithRole('admin'));
    $media = app(MediaLibrary::class)->store(uploadFrom(fixtureJpeg(500, 400), 'one.jpg'))->media;
    $oldPath = $media->path;

    Livewire::test('pages::admin.media.index')
        ->call('open', $media->id)
        ->set('alt_text', 'Mixing desk')
        ->call('save')
        ->set('filter', 'unused')
        ->assertSee('Mixing desk')
        ->set('replacement', uploadFrom(fixtureJpeg(640, 480), 'two.jpg', 'image/jpeg'));

    $media->refresh();
    expect($media->alt_text)->toBe('Mixing desk')
        ->and($media->path)->not->toBe($oldPath)
        ->and($media->width)->toBe(640);
});

test('content modules save their images through the shared media library', function () {
    $this->actingAs(userWithRole('admin'));
    $featured = Media::factory()->create();
    $inline = Media::factory()->count(2)->create();

    Livewire::test('pages::admin.content.edit', ['type' => 'posts'])
        ->set('form.title', 'Our new studio')
        ->set('form.is_published', true)
        ->set('media.featured', $featured->id)
        ->set('media.content', $inline->pluck('id')->reverse()->values()->all())
        ->call('save')
        ->assertHasNoErrors();

    $post = Post::firstWhere('title', 'Our new studio');
    expect($post->slug)->toBe('our-new-studio')
        ->and($post->published_at)->not->toBeNull()
        ->and($post->firstMedia('featured')->id)->toBe($featured->id)
        ->and($post->getMedia('content')->pluck('id')->all())->toBe($inline->pluck('id')->reverse()->values()->all());
});

test('pages and site settings attach hero, images and logo', function () {
    $this->actingAs(userWithRole('admin'));
    $hero = Media::factory()->create();
    $logo = Media::factory()->create();

    Livewire::test('pages::admin.page-edit', ['key' => 'about'])
        ->set('title', 'About us')
        ->set('hero', $hero->id)
        ->call('save')
        ->assertHasNoErrors();

    Livewire::test('pages::admin.site-settings')
        ->set('logo', $logo->id)
        ->call('save')
        ->assertHasNoErrors();

    expect(Page::forKey('about')->firstMedia('hero')->id)->toBe($hero->id)
        ->and(SiteSetting::current()->firstMedia('logo')->id)->toBe($logo->id)
        ->and(app(MediaLibrary::class)->usages($logo)->first()['type'])->toBe('Site settings');
});

test('the media field accepts uploads and library picks for its own target only', function () {
    $this->actingAs(userWithRole('admin'));
    $a = Media::factory()->create();
    $b = Media::factory()->create();

    $field = Livewire::test('media-field', ['multiple' => true]);
    $target = 'media-field-'.$field->id();

    $field->dispatch('media-picked', target: 'someone-else', ids: [$a->id])
        ->assertSet('value', null)
        ->dispatch('media-picked', target: $target, ids: [$a->id])
        ->dispatch('media-uploaded', target: $target, ids: [$b->id])
        ->assertSet('value', [$a->id, $b->id])
        ->call('sort', $b->id, 0)
        ->assertSet('value', [$b->id, $a->id])
        ->call('remove', $a->id)
        ->assertSet('value', [$b->id]);
});
