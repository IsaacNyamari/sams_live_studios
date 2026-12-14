<?php

namespace App\Services\Bookings;

use App\Enums\BookingStatus;
use App\Jobs\SyncBookingToGoogle;
use App\Models\Booking;
use App\Models\User;
use App\Notifications\BookingUpdated;
use App\Notifications\NewBookingRequest;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * The booking workflow: request, confirm, reschedule and cancel.
 * Every change that affects the studio calendar queues a Google sync.
 */
class BookingManager
{
    /**
     * Record a booking request from the website (or one taken by the studio).
     *
     * @param  array{name: string, email: string, phone?: string|null, service: string, venue?: string|null, notes?: string|null, starts_at: CarbonInterface, ends_at: CarbonInterface}  $data
     */
    public function request(array $data, ?User $user = null, string $source = 'website', ?string $ip = null): Booking
    {
        $this->ensureSlotIsFree($data['starts_at'], $data['ends_at']);

        $booking = Booking::create([
            ...$data,
            'starts_at' => $data['starts_at']->utc(),
            'ends_at' => $data['ends_at']->utc(),
            'user_id' => $user->id ?? $this->verifiedUserIdFor($data['email']),
            'status' => BookingStatus::Pending,
            'source' => $source,
            'ip_address' => $ip,
        ]);

        if ($source === 'website') {
            $this->notifyStudio(new NewBookingRequest($booking));
            $this->notifyCustomer($booking, 'requested');
        }

        return $booking;
    }

    public function confirm(Booking $booking): Booking
    {
        if ($booking->status === BookingStatus::Confirmed) {
            return $booking;
        }

        $this->ensureSlotIsFree($booking->starts_at, $booking->ends_at, ignore: $booking);

        $booking->forceFill([
            'status' => BookingStatus::Confirmed,
            'confirmed_at' => now(),
            'cancelled_at' => null,
            'cancellation_reason' => null,
        ])->save();

        $this->syncLater($booking);
        $this->notifyCustomer($booking, 'confirmed');

        return $booking;
    }

    /** Move a booking. Changes made in Google are applied as they are. */
    public function reschedule(Booking $booking, CarbonInterface $start, CarbonInterface $end, bool $fromGoogle = false): Booking
    {
        if ($booking->status === BookingStatus::Cancelled) {
            throw ValidationException::withMessages(['slot' => 'A cancelled booking cannot be rescheduled.']);
        }

        if ($end->lessThanOrEqualTo($start)) {
            throw ValidationException::withMessages(['slot' => 'The session must end after it starts.']);
        }

        if (! $fromGoogle) {
            $this->ensureSlotIsFree($start, $end, ignore: $booking);
        }

        $booking->forceFill(['starts_at' => $start->utc(), 'ends_at' => $end->utc()])->save();

        if (! $fromGoogle) {
            $this->syncLater($booking);
        }

        $this->notifyCustomer($booking, 'rescheduled');

        return $booking;
    }

    /**
     * @param  'studio'|'customer'|'google'  $by
     */
    public function cancel(Booking $booking, ?string $reason = null, string $by = 'studio'): Booking
    {
        if ($booking->status === BookingStatus::Cancelled) {
            return $booking;
        }

        $booking->forceFill([
            'status' => BookingStatus::Cancelled,
            'cancelled_at' => now(),
            'cancellation_reason' => filled($reason) ? $reason : null,
        ])->save();

        if ($booking->google_event_id !== null) {
            $this->syncLater($booking);
        }

        if ($by === 'customer') {
            $this->notifyStudio(new BookingUpdated($booking, 'withdrawn'));
        } else {
            $this->notifyCustomer($booking, 'cancelled');
        }

        return $booking;
    }

    /** Queue a Google sync once the surrounding transaction commits. */
    public function syncLater(Booking $booking): void
    {
        SyncBookingToGoogle::dispatch($booking->id)->afterCommit();
    }

    /** Link a newly verified user's earlier bookings made with the same email. */
    public function claimFor(User $user): int
    {
        if (! $user->hasVerifiedEmail()) {
            return 0;
        }

        return Booking::query()->whereNull('user_id')->where('email', $user->email)->update(['user_id' => $user->id]);
    }

    /**
     * Confirmed bookings that overlap the slot.
     */
    public function ensureSlotIsFree(CarbonInterface $start, CarbonInterface $end, ?Booking $ignore = null): void
    {
        $clash = Booking::query()
            ->where('status', BookingStatus::Confirmed)
            ->overlapping($start, $end)
            ->when($ignore, fn ($q) => $q->whereKeyNot($ignore->id))
            ->orderBy('starts_at')
            ->first();

        if ($clash !== null) {
            throw ValidationException::withMessages([
                'slot' => 'That time overlaps a confirmed session ('.$clash->whenLabel().'). Please choose another time.',
            ]);
        }
    }

    private function verifiedUserIdFor(string $email): ?int
    {
        return User::query()->where('email', $email)->whereNotNull('email_verified_at')->value('id');
    }

    /**
     * @param  'requested'|'confirmed'|'rescheduled'|'cancelled'  $event
     */
    private function notifyCustomer(Booking $booking, string $event): void
    {
        $this->safely(fn () => $booking->user
            ? $booking->user->notify(new BookingUpdated($booking, $event))
            : Notification::route('mail', [$booking->email => $booking->name])->notify(new BookingUpdated($booking, $event)));
    }

    private function notifyStudio(object $notification): void
    {
        $this->safely(fn () => Notification::route('mail', config('site.contact.inbox'))->notify($notification));
    }

    /** A mail outage must never undo or block a booking change. */
    private function safely(callable $send): void
    {
        DB::afterCommit(function () use ($send): void {
            try {
                $send();
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }
}
