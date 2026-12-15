<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/*
 * Staff with bookings.manage get the studio calendar; everyone else
 * (customers) gets their upcoming sessions.
 */
new #[Title('Dashboard')] class extends Component {
    /** @return Collection<int, Booking> */
    #[Computed]
    public function upcoming(): Collection
    {
        return Booking::query()->whereBelongsTo(auth()->user())->active()
            ->where('ends_at', '>', now())->orderBy('starts_at')->limit(5)->get();
    }
}; ?>

@php($firstName = str(auth()->user()->name)->before(' ')->toString())

<div class="mx-auto w-full max-w-6xl">
    <x-app.page-header
        icon="squares-2x2"
        :eyebrow="__('Overview')"
        :title="__('Welcome back, :name', ['name' => $firstName])"
        :description="auth()->user()->can('bookings.manage') ? __('Every session booked with the studio, in one calendar.') : __('Your sessions with Sam\'s Live Studios, all in one place.')"
    >
        <x-slot:actions>
            @cannot('bookings.manage')
                <flux:button :href="route('bookings.mine')" wire:navigate>{{ __('My bookings') }}</flux:button>
            @endcannot
            <flux:button variant="primary" icon="plus" :href="route('bookings.create')">{{ __('Book a session') }}</flux:button>
        </x-slot:actions>
    </x-app.page-header>

    @session('google_status')
        <flux:callout class="mb-6" variant="success" icon="check-circle" :heading="$value" />
    @endsession
    @session('google_error')
        <flux:callout class="mb-6" variant="danger" icon="exclamation-triangle" :heading="$value" />
    @endsession

    @can('bookings.manage')
        <section class="app-card">
            <flux:heading size="lg" level="2">{{ __('Studio calendar') }}</flux:heading>
            <flux:subheading class="mb-6">{{ __('Requests, confirmed sessions and Google Calendar sync.') }}</flux:subheading>
            <livewire:bookings.calendar />
        </section>
    @else
        <div class="grid gap-6 lg:grid-cols-3">
            <section class="app-card lg:col-span-2">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <flux:heading size="lg" level="2">{{ __('Upcoming sessions') }}</flux:heading>
                        <flux:subheading>{{ __('Your next five sessions with the studio.') }}</flux:subheading>
                    </div>
                    <a href="{{ route('bookings.mine') }}" wire:navigate class="inline-flex items-center gap-1.5 font-display text-sm font-semibold text-brand-600 hover:underline underline-offset-4 dark:text-brand-400">{{ __('All bookings') }} <flux:icon.arrow-right variant="micro" /></a>
                </div>

                <ol class="mt-6 grid gap-3">
                    @forelse ($this->upcoming as $booking)
                        <li wire:key="upcoming-{{ $booking->id }}" class="flex items-center gap-4 rounded-2xl bg-zinc-50 p-3 pe-4 ring-1 ring-night-950/5 dark:bg-white/[0.03] dark:ring-white/10">
                            <span class="flex size-14 shrink-0 flex-col items-center justify-center rounded-xl bg-white font-display tabular-nums shadow-sm ring-1 ring-night-950/5 dark:bg-night-850 dark:ring-white/10">
                                <span class="text-[0.6rem] font-semibold tracking-[0.14em] text-brand-600 uppercase dark:text-brand-400">{{ $booking->starts_at->format('M') }}</span>
                                <span class="text-xl leading-none font-semibold">{{ $booking->starts_at->format('j') }}</span>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-display font-semibold">{{ $booking->serviceLabel() }}</p>
                                <p class="truncate text-sm text-night-600 dark:text-night-300">{{ $booking->whenLabel() }}</p>
                            </div>
                            <flux:badge size="sm" :color="$booking->status->color()">{{ $booking->status->label() }}</flux:badge>
                        </li>
                    @empty
                        <li class="rounded-2xl border border-dashed border-zinc-300 px-6 py-12 text-center dark:border-white/15">
                            <flux:icon.calendar-days variant="outline" class="mx-auto size-8 text-night-400" />
                            <p class="mt-3 text-night-600 dark:text-night-300">{{ __('You have no upcoming sessions.') }}</p>
                            <flux:button class="mt-4" size="sm" variant="primary" :href="route('bookings.create')">{{ __('Book your first session') }}</flux:button>
                        </li>
                    @endforelse
                </ol>
            </section>

            <section class="app-card">
                <flux:heading size="lg" level="2">{{ __('Explore the studio') }}</flux:heading>
                <ul class="mt-5 grid gap-2">
                    @foreach ([
                        ['wrench-screwdriver', __('Services'), __('Live production, streaming, studio and photography.'), route('services')],
                        ['photo', __('Our work'), __('Albums from recent productions.'), route('portfolio')],
                        ['question-mark-circle', __('Questions'), __('Booking, deposits and cancellations.'), route('faqs')],
                    ] as [$icon, $label, $text, $url])
                        <li>
                            <a href="{{ $url }}" wire:navigate class="group flex items-start gap-3 rounded-2xl p-3 transition-colors hover:bg-zinc-50 dark:hover:bg-white/[0.04]">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-500/10 text-brand-600 dark:text-brand-400">
                                    <flux:icon :icon="$icon" variant="outline" class="size-5" />
                                </span>
                                <span>
                                    <span class="block font-display text-sm font-semibold group-hover:text-brand-600 dark:group-hover:text-brand-400">{{ $label }}</span>
                                    <span class="block text-sm text-night-600 dark:text-night-300">{{ $text }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    @endcan
</div>
