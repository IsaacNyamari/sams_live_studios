<?php

use App\Http\Controllers\LivestreamController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Livestream
|--------------------------------------------------------------------------
|
| Public endpoints for the live page (status, comments). The hooks/* routes
| are called only by the nginx RTMP server on this machine (see
| deploy/livestream); they are restricted to loopback in the controller and
| excluded from CSRF in bootstrap/app.php.
|
*/

Route::prefix('livestream')->name('livestream.')->group(function () {
    Route::get('status', [LivestreamController::class, 'status'])->name('status');
    Route::get('comments', [LivestreamController::class, 'comments'])->name('comments');
    Route::post('comments', [LivestreamController::class, 'storeComment'])
        ->middleware('throttle:10,1')->name('comments.store');

    Route::match(['get', 'post'], 'hooks/{event}', [LivestreamController::class, 'hook'])
        ->whereIn('event', ['publish', 'done', 'glimpse'])->name('hooks');
});
