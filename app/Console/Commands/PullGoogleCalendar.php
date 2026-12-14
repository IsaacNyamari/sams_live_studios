<?php

namespace App\Console\Commands;

use App\Services\Bookings\BookingCalendarSync;
use App\Services\GoogleCalendar\GoogleCalendarException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bookings:pull-google')]
#[Description('Apply moves and deletions made in Google Calendar to the bookings they belong to')]
class PullGoogleCalendar extends Command
{
    public function handle(BookingCalendarSync $sync): int
    {
        if ($sync->connection() === null) {
            $this->line('Google Calendar is not connected.');

            return self::SUCCESS;
        }

        try {
            $changed = $sync->pull();
        } catch (GoogleCalendarException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Updated {$changed} booking(s) from Google Calendar.");

        return self::SUCCESS;
    }
}
