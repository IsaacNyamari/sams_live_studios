<?php

use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\Storage;

afterEach(function () {
    app()->detectEnvironment(fn () => 'testing');
});

function bootProviderInEnvironment(string $environment, string $publicUrl): void
{
    app()->detectEnvironment(fn () => $environment);
    config(['filesystems.disks.public.url' => $publicUrl]);

    (new AppServiceProvider(app()))->boot();
}

it('upgrades http storage URLs to https in production', function () {
    bootProviderInEnvironment('production', 'http://samslivestudios.com/storage');

    expect(config('filesystems.disks.public.url'))->toBe('https://samslivestudios.com/storage');
});

it('builds gallery media URLs over https in production', function () {
    bootProviderInEnvironment('production', 'http://samslivestudios.com/storage');

    $url = Storage::disk('public')->url('media/2026/12/a/k0-thumb.webp');

    expect($url)->toStartWith('https://samslivestudios.com/storage/');
});

it('leaves https storage URLs unchanged in production', function () {
    bootProviderInEnvironment('production', 'https://samslivestudios.com/storage');

    expect(config('filesystems.disks.public.url'))->toBe('https://samslivestudios.com/storage');
});

it('leaves http storage URLs alone outside production', function () {
    bootProviderInEnvironment('local', 'http://localhost:8000/storage');

    expect(config('filesystems.disks.public.url'))->toBe('http://localhost:8000/storage');
});
