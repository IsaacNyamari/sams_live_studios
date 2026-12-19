<?php

use App\Models\Booking;
use App\Notifications\BookingUpdated;
use Illuminate\Notifications\AnonymousNotifiable;

test('booking emails use the studio header, footer and brand colours', function () {
    $booking = Booking::factory()->confirmed()->create(['name' => 'Amina Wanjiru']);

    $html = (new BookingUpdated($booking, 'confirmed'))
        ->toMail(new AnonymousNotifiable)
        ->render();

    expect((string) $html)
        ->toContain('Hello Amina Wanjiru,')
        ->toContain("Sam's Live") // brand name in the header
        ->toContain('logo-mark.png')
        ->toContain('#cf1d18') // brand red on the button and border
        ->toContain('Utawala, Nairobi, Kenya')
        ->toContain('info@samslivestudios.com');
});
