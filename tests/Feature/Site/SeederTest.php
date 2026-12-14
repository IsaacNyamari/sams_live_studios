<?php

use App\Models\Album;
use App\Models\Media;
use App\Models\Page;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(config('images.disk'));
    Storage::fake(config('images.originals_disk'));
});

/** Seeding the full portfolio processes ~50 images; most tests only need a slice of it. */
function useSmallPortfolio(): void
{
    config(['site.albums' => array_map(
        fn (array $album) => [...$album, 'photos' => array_slice($album['photos'], 0, 2)],
        array_slice(config('site.albums'), 0, 2),
    )]);
}

test('the database seeder loads the real studio content and no demo data', function () {
    $this->seed(DatabaseSeeder::class);

    $albums = config('site.albums');

    expect(Album::published()->pluck('slug')->all())->toBe(array_column($albums, 'slug'))
        ->and(Album::where('title', 'like', '%Demo%')->exists())->toBeFalse()
        ->and(Media::count())->toBeGreaterThan(40)
        ->and(Media::where('status', '!=', Media::STATUS_READY)->count())->toBe(0)
        ->and(Service::where('is_published', true)->orderBy('sort_order')->pluck('title')->all())->toBe(array_column(config('site.services'), 'title'))
        ->and(Service::where('slug', 'live-streaming')->first()->firstMedia('image'))->not->toBeNull()
        ->and(SiteSetting::current()->site_name)->toBe("Sam's Live Studios")
        ->and(SiteSetting::current()->firstMedia('logo'))->not->toBeNull()
        ->and(Page::forKey('about')->body)->toContain('Samson Mutunga')
        ->and(Testimonial::count())->toBe(0);

    $wedding = Album::where('slug', 'wedding-photography')->first();
    expect($wedding->publishedImages()->count())->toBe(10)
        ->and($wedding->coverMedia()?->altText())->toContain('Wedding photography');

    $this->get(route('gallery.index'))
        ->assertOk()
        ->assertSee('Wedding photography')
        ->assertSee('Behind the scenes');

    $this->get(route('gallery.show', 'wedding-photography'))->assertOk();
});

test('running the seeders twice does not duplicate content', function () {
    useSmallPortfolio();
    $this->seed(DatabaseSeeder::class);
    $counts = [Album::count(), Media::count(), Service::count(), User::count(), DB::table('album_media')->count()];

    $this->seed(DatabaseSeeder::class);

    expect([Album::count(), Media::count(), Service::count(), User::count(), DB::table('album_media')->count()])->toBe($counts);
});

test('outside production a local admin is created when no credentials are configured', function () {
    useSmallPortfolio();
    $this->seed(DatabaseSeeder::class);

    expect(User::where('email', 'test@example.com')->first()?->hasRole('admin'))->toBeTrue();
});

test('the admin comes from configuration when it is set', function () {
    useSmallPortfolio();
    config(['site.seed_admin' => ['name' => 'Samson', 'email' => 'admin@samslivestudios.test', 'password' => 'a-long-secret-passphrase']]);

    $this->seed(DatabaseSeeder::class);

    $admin = User::where('email', 'admin@samslivestudios.test')->sole();

    expect($admin->hasRole('admin'))->toBeTrue()
        ->and($admin->name)->toBe('Samson')
        ->and(Hash::check('a-long-secret-passphrase', $admin->password))->toBeTrue()
        ->and(User::where('email', 'test@example.com')->exists())->toBeFalse();
});

test('in production no admin is seeded without configured credentials', function () {
    useSmallPortfolio();
    app()->detectEnvironment(fn () => 'production');

    $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

    expect(User::count())->toBe(0)
        ->and(Album::count())->toBe(count(config('site.albums')));
});
