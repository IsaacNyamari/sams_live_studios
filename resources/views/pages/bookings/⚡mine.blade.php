<?php

use App\Models\Booking;
use App\Services\Bookings\BookingManager;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/*
 * A signed-in customer's bookings: made while signed in, or with the same
 * (verified) email address.
 */
new #[Title('My bookings')] class extends Component {
    public function mount(BookingManager $bookings): void
    {
        // Staff manage every booking from the dashboard calendar instead.
        if (auth()->user()->can('bookings.manage')) {
            $this->redirectRoute('dashboard', navigate: true);

            return;
        }

        $bookings->claimFor(auth()->user());
    }

    /** @return Collection<int, Booking> */
    #[Computed]
    public function bookings(): Collection
    {
        return Booking::query()->whereBelongsTo(auth()->user())->orderByDesc('starts_at')->get();
    }

    /** @return Collection<int, Booking> */
    #[Computed]
    public function upcoming(): Collection
    {
        return $this->bookings->filter(fn (Booking $b) => $b->isUpcoming())->sortBy('starts_at')->values();
    }

    /** @return Collection<int, Booking> */
    #[Computed]
    public function past(): Collection
    {
        return $this->bookings->reject(fn (Booking $b) => $b->isUpcoming())->values();
    }

    public function withdraw(int $id, BookingManager $bookings): void
    {
        $booking = Booking::query()->whereBelongsTo(auth()->user())->findOrFail($id);

        abort_unless($booking->cancellableByCustomer(), 403);

        $bookings->cancel($booking, 'Withdrawn by the customer.', by: 'customer');
        unset($this->bookings, $this->upcoming, $this->past);

        Flux::toast(variant: 'success', text: __('Your request :ref was withdrawn.', ['ref' => $booking->reference]));
    }
}; ?>

<section class="w-full max-w-4xl space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl" level="1">{{ __('My bookings') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Times are shown in :tz.', ['tz' => config('bookings.timezone')]) }}</flux:text>
        </div>
        <flux:button variant="primary" icon="plus" :href="route('bookings.create')">{{ __('Book a session') }}</flux:button>
    </div>

    @foreach (['upcoming' => __('Upcoming'), 'past' => __('Past')] as $group => $heading)
        @php($list = $this->{$group})
        @if ($group === 'upcoming' || $list->isNotEmpty())
            <div class="space-y-3">
                <flux:heading size="lg" level="2">{{ $heading }}</flux:heading>
                @forelse ($list as $booking)
                    <div wire:key="booking-{{ $booking->id }}" class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700 {{ $group === 'past' ? 'opacity-75' : '' }}">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <flux:heading>{{ $booking->serviceLabel() }}</flux:heading>
                                    <flux:badge size="sm" :color="$booking->status->color()">{{ $booking->status->label() }}</flux:badge>
                                </div>
                                <flux:text class="font-medium text-zinc-800 dark:text-zinc-100">{{ $booking->whenLabel() }}</flux:text>
                                <flux:text>{{ __('Reference') }} {{ $booking->reference }} · {{ $booking->venue ?: __('At the studio') }}</flux:text>
                                @if ($booking->cancellation_reason)
                                    <flux:text>{{ $booking->cancellation_reason }}</flux:text>
                                @endif
                            </div>
                            @if ($booking->cancellableByCustomer())
                                <flux:button size="sm" variant="ghost" x-on:click="askConfirm({ title: '{{ __('Withdraw this booking request?') }}', confirm: '{{ __('Withdraw request') }}', run: () => $wire.withdraw({{ $booking->id }}) })">{{ __('Withdraw request') }}</flux:button>
                            @elseif ($group === 'upcoming' && $booking->status === App\Enums\BookingStatus::Confirmed)
                                <flux:text class="text-sm">{{ __('Need to change it? Call :phone.', ['phone' => config('site.contact.phones')[0] ?? '']) }}</flux:text>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="rounded-lg border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-600">
                        <flux:text>{{ __('No upcoming sessions. Bookings you make with :email appear here.', ['email' => auth()->user()->email]) }}</flux:text>
                    </div>
                @endforelse
            </div>
        @endif
    @endforeach
</section>
