<?php

use App\Http\Controllers\GalleryController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/site.php';
require __DIR__.'/bookings.php';
require __DIR__.'/livestream.php';

Route::get('gallery', [GalleryController::class, 'index'])->name('gallery.index');
Route::get('gallery/{slug}', [GalleryController::class, 'show'])->name('gallery.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';
