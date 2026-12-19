<?php

namespace App\Services\Bookings;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\GoogleCalendarConnection;
use App\Services\GoogleCalendar\GoogleCalendarClient;
use App\Services\GoogleCalendar\GoogleCalendarException;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;

/**
 * Keeps bookings and the studio's Google Calendar in step.
 *
 * Push: a confirmed booking has exactly one Google event; any other status has none.
 * Pull: events the app created that were moved or deleted in Google update the booking.
 */
class BookingCalendarSync
{
    /** Private extended property that tags events created by this app. */
    public const string BOOKING_PROPERTY = 'sams_booking_id';

    public function __construct(
        private readonly GoogleCalendarClient $google,
        private readonly BookingManager $bookings,
    ) {}

    public function connection(): ?GoogleCalendarConnection
    {
        return GoogleCalendarConnection::current();
    }

    /**
     * Create, update or delete the booking's Google event to match its status.
     * Returns false (and records the error on the booking) when Google fails.
     */
    public function push(Booking $booking): bool
    {
        $connection = $this->connection();

        if ($connection === null) {
            return false;
        }

        try {
            if ($booking->belongsOnCalendar()) {
                $event = $this->upsertEvent($connection, $booking);
                $booking->forceFill([
                    'google_event_id' => $event['id'] ?? $booking->google_event_id,
                    'google_event_link' => $event['htmlLink'] ?? $booking->google_event_link,
                ]);
            } elseif ($booking->google_event_id !== null) {
                $this->google->deleteEvent($connection, $booking->google_event_id);
                $booking->forceFill(['google_event_id' => null, 'google_event_link' => null]);
            } else {
                return true;
            }
        } catch (GoogleCalendarException $e) {
            $booking->forceFill(['google_sync_error' => $e->getMessage()])->saveQuietly();
            report($e);

            return false;
        }

        $booking->forceFill(['google_synced_at' => now(), 'google_sync_error' => null])->saveQuietly();
        $this->forgetEventCache();

        return true;
    }

    /**
     * Apply changes made in Google Calendar to the bookings they belong to.
     * Returns how many bookings changed.
     */
    public function pull(): int
    {
        $connection = $this->connection();

        if ($connection === null) {
            return 0;
        }

        try {
            $result = $this->listChanges($connection);
        } catch (GoogleCalendarException $e) {
            if (! $e->isGone() || $connection->sync_token === null) {
                $connection->forceFill(['last_error' => $e->getMessage()])->save();

                throw $e;
            }

            // The sync token expired: start over with a full sync.
            $connection->forceFill(['sync_token' => null])->save();
            $result = $this->listChanges($connection);
        }

        $changed = 0;

        foreach ($result['items'] as $event) {
            if ($this->applyRemoteChange($event)) {
                $changed++;
            }
        }

        $connection->forceFill([
            'sync_token' => $result['nextSyncToken'] ?? $connection->sync_token,
            'last_pulled_at' => now(),
            'last_error' => null,
        ])->save();

        if ($changed > 0) {
            $this->forgetEventCache();
        }

        return $changed;
    }

    /**
     * Events on the studio calendar between two times that were not created
     * from a booking (meetings, holds, other work), for the admin calendar.
     *
     * @return list<array{id: string, title: string, start: CarbonImmutable, end: CarbonImmutable, all_day: bool, link: string|null}>
     */
    public function otherEventsBetween(CarbonInterface $from, CarbonInterface $to): array
    {
        $connection = $this->connection();

        if ($connection === null) {
            return [];
        }

        $key = 'bookings:google-events:'.$connection->id.':'.md5($connection->calendar_id.$from->utc()->toIso8601String().$to->utc()->toIso8601String());
        Cache::put('bookings:google-events:keys', array_unique([...(array) Cache::get('bookings:google-events:keys', []), $key]), now()->addHour());

        /** @var list<array<string, mixed>> $items */
        $items = Cache::remember($key, now()->addMinutes(2), fn () => $this->google->listEvents($connection, [
            'timeMin' => $from->utc()->toRfc3339String(),
            'timeMax' => $to->utc()->toRfc3339String(),
            'singleEvents' => 'true',
            'orderBy' => 'startTime',
        ])['items']);

        $events = [];

        foreach ($items as $item) {
            if (($item['status'] ?? null) === 'cancelled' || $this->bookingIdOf($item) !== null) {
                continue;
            }

            $allDay = isset($item['start']['date']);
            $start = $this->eventTime($item['start'] ?? null);
            $end = $this->eventTime($item['end'] ?? null);

            if ($start === null || $end === null) {
                continue;
            }

            $events[] = [
                'id' => (string) ($item['id'] ?? ''),
                'title' => (string) ($item['summary'] ?? 'Busy'),
                'start' => $start,
                'end' => $end,
                'all_day' => $allDay,
                'link' => isset($item['htmlLink']) ? (string) $item['htmlLink'] : null,
            ];
        }

        return $events;
    }

    /**
     * Removes the booking's Google event before the booking is deleted.
     * Returns false when Google refuses, so the booking is kept and no event is orphaned.
     */
    public function removeEvent(Booking $booking): bool
    {
        if ($booking->google_event_id === null) {
            return true;
        }

        $connection = $this->connection();

        if ($connection === null) {
            return true;
        }

        try {
            $this->google->deleteEvent($connection, $booking->google_event_id);
        } catch (GoogleCalendarException $e) {
            report($e);

            return false;
        }

        $this->forgetEventCache();

        return true;
    }

    public function forgetEventCache(): void
    {
        foreach ((array) Cache::pull('bookings:google-events:keys', []) as $key) {
            Cache::forget((string) $key);
        }
    }

    /**
     * The Google event body for a booking.
     *
     * @return array<string, mixed>
     */
    public function eventPayload(Booking $booking): array
    {
        $timezone = Booking::timezone();
        $lines = array_filter([
            "Booking {$booking->reference} ({$booking->serviceLabel()})",
            "Customer: {$booking->name}",
            "Email: {$booking->email}",
            $booking->phone ? "Phone: {$booking->phone}" : null,
            $booking->notes ? "\nNotes from the customer:\n{$booking->notes}" : null,
            $booking->admin_notes ? "\nStudio notes:\n{$booking->admin_notes}" : null,
            "\nManage: ".route('dashboard', ['booking' => $booking->id]),
        ]);

        return [
            'summary' => "{$booking->serviceLabel()} — {$booking->name}",
            'description' => implode("\n", $lines),
            'location' => $booking->venue ?: config('site.contact.address'),
            'start' => ['dateTime' => $booking->localStart()->toIso8601String(), 'timeZone' => $timezone],
            'end' => ['dateTime' => $booking->localEnd()->toIso8601String(), 'timeZone' => $timezone],
            'extendedProperties' => ['private' => [
                self::BOOKING_PROPERTY => (string) $booking->id,
                'sams_booking_reference' => $booking->reference,
            ]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function upsertEvent(GoogleCalendarConnection $connection, Booking $booking): array
    {
        if ($booking->google_event_id !== null) {
            try {
                return $this->google->patchEvent($connection, $booking->google_event_id, $this->eventPayload($booking));
            } catch (GoogleCalendarException $e) {
                if (! $e->isGone()) {
                    throw $e;
                }
                // Deleted on Google's side while still confirmed here: recreate it.
            }
        }

        return $this->google->insertEvent($connection, $this->eventPayload($booking));
    }

    /**
     * @return array{items: list<array<string, mixed>>, nextSyncToken: string|null}
     */
    private function listChanges(GoogleCalendarConnection $connection): array
    {
        return $this->google->listEvents($connection, $connection->sync_token !== null
            ? ['syncToken' => $connection->sync_token, 'showDeleted' => 'true']
            : ['showDeleted' => 'true', 'timeMin' => now()->subDays(30)->toRfc3339String()]);
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function applyRemoteChange(array $event): bool
    {
        $bookingId = $this->bookingIdOf($event);
        $booking = $bookingId === null ? null : Booking::query()->find($bookingId);

        // Only the event this booking currently points at may change it.
        if ($booking === null || $booking->google_event_id === null || $booking->google_event_id !== ($event['id'] ?? null)
            || $booking->status !== BookingStatus::Confirmed) {
            return false;
        }

        if (($event['status'] ?? null) === 'cancelled') {
            $booking->forceFill(['google_event_id' => null, 'google_event_link' => null]);
            $this->bookings->cancel($booking, 'Removed from the studio calendar.', by: 'google');

            return true;
        }

        $start = $this->eventTime($event['start'] ?? null);
        $end = $this->eventTime($event['end'] ?? null);

        if ($start === null || $end === null || isset($event['start']['date'])
            || ($start->equalTo($booking->starts_at) && $end->equalTo($booking->ends_at))) {
            return false;
        }

        $this->bookings->reschedule($booking, $start, $end, fromGoogle: true);

        return true;
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function bookingIdOf(array $event): ?int
    {
        $id = $event['extendedProperties']['private'][self::BOOKING_PROPERTY] ?? null;

        return is_numeric($id) ? (int) $id : null;
    }

    private function eventTime(mixed $time): ?CarbonImmutable
    {
        if (! is_array($time)) {
            return null;
        }

        if (isset($time['dateTime'])) {
            return CarbonImmutable::parse((string) $time['dateTime'])->utc();
        }

        if (isset($time['date'])) {
            return CarbonImmutable::parse((string) $time['date'], (string) ($time['timeZone'] ?? Booking::timezone()))->utc();
        }

        return null;
    }
}
