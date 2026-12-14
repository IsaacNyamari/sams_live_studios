<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a customer what happened to their booking (requested, confirmed,
 * rescheduled, cancelled), or the studio that a customer withdrew one.
 */
class BookingUpdated extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  'requested'|'confirmed'|'rescheduled'|'cancelled'|'withdrawn'  $event
     */
    public function __construct(public Booking $booking, public string $event) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking;
        $when = "{$b->whenLabel()} ({$b->localStart()->format('T')})";

        $message = (new MailMessage)->greeting($this->event === 'withdrawn' ? 'Booking withdrawn' : "Hello {$b->name},");

        $message = match ($this->event) {
            'requested' => $message->subject("We received your booking request {$b->reference}")
                ->line("Thank you for booking a {$b->serviceLabel()} session for {$when}.")
                ->line("We'll check availability and confirm shortly. Your reference is **{$b->reference}**."),
            'confirmed' => $message->subject("Your session is confirmed — {$b->reference}")
                ->line("Your {$b->serviceLabel()} session is confirmed for **{$when}**.")
                ->line('Venue: '.($b->venue ?: (string) config('site.contact.address'))),
            'rescheduled' => $message->subject("Your session has moved — {$b->reference}")
                ->line("Your {$b->serviceLabel()} session is now on **{$when}**."),
            'cancelled' => $message->subject("Your booking {$b->reference} was cancelled")
                ->line("Your {$b->serviceLabel()} session on {$when} has been cancelled.")
                ->when(filled($b->cancellation_reason), fn (MailMessage $m) => $m->line('Reason: '.$b->cancellation_reason)),
            default => $message->subject("Booking {$b->reference} withdrawn by the customer")
                ->line("{$b->name} ({$b->email}) withdrew their request for {$when}."),
        };

        return $this->event === 'withdrawn'
            ? $message->action('Open the dashboard', route('dashboard', ['booking' => $b->id]))
            : $message->action('View my bookings', route('bookings.mine'))
                ->line('Questions? Reply to this email or call '.(config('site.contact.phones')[0] ?? 'the studio').'.');
    }
}
