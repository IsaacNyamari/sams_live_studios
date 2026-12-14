<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\Bookings\BookingManager;
use Illuminate\Auth\Events\Verified;

/** Once a customer proves they own an email, show them bookings made with it. */
class ClaimBookingsOnVerification
{
    public function __construct(private readonly BookingManager $bookings) {}

    public function handle(Verified $event): void
    {
        if ($event->user instanceof User) {
            $this->bookings->claimFor($event->user);
        }
    }
}
