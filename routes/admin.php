<?php

use App\Models\Page;
use App\Support\ContentTypes;
use Illuminate\Support\Facades\Route;

/*
| CMS administration. Every route is gated by a spatie/laravel-permission
| ability; actions inside the components re-check abilities as well.
*/
Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    Route::livewire('media', 'pages::admin.media.index')
        ->middleware('can:media.view')->name('media.index');

    Route::livewire('gallery', 'pages::admin.gallery.index')
        ->middleware('can:gallery.manage')->name('gallery.index');
    Route::livewire('gallery/albums/{album:id}', 'pages::admin.gallery.edit')
        ->middleware('can:gallery.manage')->name('gallery.albums.edit');

    foreach (array_keys(ContentTypes::all()) as $type) {
        Route::livewire($type, 'pages::admin.content.index')
            ->defaults('type', $type)->middleware('can:content.manage')->name("{$type}.index");
        Route::livewire("{$type}/create", 'pages::admin.content.edit')
            ->defaults('type', $type)->middleware('can:content.manage')->name("{$type}.create");
        Route::livewire("{$type}/{id}/edit", 'pages::admin.content.edit')
            ->defaults('type', $type)->whereNumber('id')->middleware('can:content.manage')->name("{$type}.edit");
    }

    Route::livewire('pages/{key}', 'pages::admin.page-edit')
        ->whereIn('key', array_keys(Page::KEYS))->middleware('can:content.manage')->name('pages.edit');

    Route::livewire('livestream', 'pages::admin.livestream.index')
        ->middleware('can:livestream.manage')->name('livestream.index');

    Route::livewire('settings', 'pages::admin.site-settings')
        ->middleware('can:settings.manage')->name('settings');
});
