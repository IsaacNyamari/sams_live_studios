<?php

use App\Http\Controllers\GoogleCalendarController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Session bookings
|--------------------------------------------------------------------------
|
| Customers request a session at /book and follow it under "My bookings".
| Staff with `bookings.manage` run the calendar on the dashboard and connect
| the studio's Google Calendar.
|
*/

Route::livewire('book', 'pages::bookings.create')->name('bookings.create');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('my-bookings', 'pages::bookings.mine')->name('bookings.mine');

    Route::prefix('admin/bookings/google')->name('admin.bookings.google.')->middleware('can:bookings.manage')
        ->controller(GoogleCalendarController::class)->group(function () {
            Route::get('connect', 'connect')->name('connect');
            Route::get('callback', 'callback')->name('callback');
            Route::post('disconnect', 'disconnect')->name('disconnect');
        });
});
