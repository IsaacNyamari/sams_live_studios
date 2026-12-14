<?php

namespace App\Jobs;

use App\Models\Booking;
use App\Services\Bookings\BookingCalendarSync;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Pushes one booking's current state to the studio's Google Calendar.
 * Failures are recorded on the booking so the admin can retry.
 */
class SyncBookingToGoogle implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $bookingId) {}

    public function uniqueId(): string
    {
        return (string) $this->bookingId;
    }

    public function handle(BookingCalendarSync $sync): void
    {
        $booking = Booking::query()->find($this->bookingId);

        if ($booking !== null) {
            $sync->push($booking);
        }
    }
}
