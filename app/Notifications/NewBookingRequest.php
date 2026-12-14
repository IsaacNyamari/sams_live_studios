<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the studio inbox about a new booking request from the website. */
class NewBookingRequest extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking;

        return (new MailMessage)
            ->subject("Booking request {$b->reference}: {$b->serviceLabel()} — {$b->name}")
            ->replyTo($b->email, $b->name)
            ->greeting('New booking request')
            ->line("**When:** {$b->whenLabel()} ({$b->localStart()->format('T')})")
            ->line("**Service:** {$b->serviceLabel()}")
            ->line("**Customer:** {$b->name} · {$b->email}".($b->phone ? " · {$b->phone}" : ''))
            ->line('**Venue:** '.($b->venue ?: 'At the studio'))
            ->when(filled($b->notes), fn (MailMessage $m) => $m->line('**Notes:** '.$b->notes))
            ->action('Review on the dashboard', route('dashboard', ['booking' => $b->id]));
    }
}
