<?php

use App\Models\Booking;
use App\Services\Bookings\BookingManager;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/*
 * Public "Book a session" form. Requests start as pending; the studio
 * confirms them from the dashboard, which puts them on Google Calendar.
 */
new #[Layout('layouts::site'), Title('Book a session')] class extends Component
{
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    /** Pre-selected from links such as /book?service=podcast. */
    #[Url(as: 'service', except: '')]
    public string $service = '';

    public string $date = '';

    public string $time = '10:00';

    public string $hours = '2';

    public string $venue = '';

    public string $notes = '';

    /** Honeypot: hidden from people, often filled in by bots. */
    public string $website = '';

    public ?string $reference = null;

    public function mount(): void
    {
        if (! array_key_exists($this->service, config('site.enquiry_types'))) {
            $this->service = '';
        }

        if ($user = auth()->user()) {
            $this->name = $user->name;
            $this->email = $user->email;
        }

        $this->date = $this->earliest()->addDay()->format('Y-m-d');
    }

    private function earliest(): CarbonImmutable
    {
        return CarbonImmutable::now(Booking::timezone())->addHours((int) config('bookings.min_notice_hours'));
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{7,30}$/'],
            'service' => ['required', Rule::in(array_keys(config('site.enquiry_types')))],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'hours' => ['required', Rule::in(array_map('strval', config('bookings.durations')))],
            'venue' => ['nullable', 'string', 'max:190'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'service.required' => 'Please choose the kind of session you need.',
            'phone.regex' => 'Please enter a valid phone number, e.g. +254 700 000 000.',
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return ['time' => 'start time', 'hours' => 'duration', 'notes' => 'project details'];
    }

    public function book(BookingManager $bookings): void
    {
        $data = $this->validate();

        if ($this->website !== '') {
            $this->reference = 'SLS-RECEIVED';

            return;
        }

        $start = CarbonImmutable::createFromFormat('Y-m-d H:i', "{$data['date']} {$data['time']}", Booking::timezone());

        if ($start->lessThan($this->earliest())) {
            $this->addError('date', 'Please choose a time at least '.config('bookings.min_notice_hours').' hours from now. For something sooner, call us.');

            return;
        }

        if ($start->greaterThan(now()->addDays((int) config('bookings.max_days_ahead')))) {
            $this->addError('date', 'We take bookings up to '.config('bookings.max_days_ahead').' days ahead.');

            return;
        }

        $key = 'booking-form:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('form', 'You have sent several booking requests already. Please try again later, or call us directly.');

            return;
        }
        RateLimiter::hit($key, 3600);

        $booking = $bookings->request([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'service' => $data['service'],
            'venue' => $data['venue'] ?: null,
            'notes' => $data['notes'] ?: null,
            'starts_at' => $start,
            'ends_at' => $start->addHours((int) $data['hours']),
        ], auth()->user(), ip: request()->ip());

        $this->reference = $booking->reference;
        Flux::toast(variant: 'success', heading: 'Request sent', text: "We'll confirm your session shortly.");
    }

    public function startOver(): void
    {
        $this->reset('reference', 'venue', 'notes', 'website');
        $this->resetValidation();
    }
};
?>

<div>
    <x-site.page-header
        eyebrow="Book a session"
        title="Reserve your studio time."
        intro="Tell us when you'd like to come in and what you're producing. We'll check availability and confirm by email, usually the same day."
    />

    <section class="bg-paper py-16 text-night-700 sm:py-24">
        <div class="site-container grid gap-14 lg:grid-cols-12">
            <aside class="space-y-8 lg:col-span-4">
                <div>
                    <h2 class="eyebrow-dark">How it works</h2>
                    <ol class="mt-4 space-y-3 text-night-700">
                        <li><span class="font-semibold text-night-950">1. Request</span> a date and time below.</li>
                        <li><span class="font-semibold text-night-950">2. We confirm</span> by email once the crew and studio are free.</li>
                        <li><span class="font-semibold text-night-950">3. Track it</span> any time under “My bookings” when you sign in with the same email.</li>
                    </ol>
                </div>
                <div>
                    <h2 class="eyebrow-dark">Prefer to talk?</h2>
                    <p class="mt-3"><a href="tel:{{ preg_replace('/\s+/', '', config('site.contact.phones')[0] ?? '') }}" class="font-display text-xl font-semibold text-night-950 hover:text-brand-700">{{ config('site.contact.phones')[0] ?? '' }}</a></p>
                </div>
                <p class="text-sm text-night-600">Times are in Nairobi time ({{ config('bookings.timezone') }}). See our <a href="{{ route('legal.booking') }}" wire:navigate class="underline underline-offset-2">booking policy</a>.</p>
            </aside>

            <div class="lg:col-span-7 lg:col-start-6">
                <div class="rounded-sm border border-night-950/10 bg-white p-6 shadow-sm sm:p-10">
                    @if ($reference)
                        <div class="py-10 text-center" role="status">
                            <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-green-50 text-green-700">
                                <flux:icon.check class="size-7" />
                            </span>
                            <h2 class="display mt-6 text-2xl text-night-950">Request received.</h2>
                            <p class="mx-auto mt-3 max-w-md text-night-600">Your reference is <strong class="text-night-950" data-test="booking-reference">{{ $reference }}</strong>. We'll email you as soon as your session is confirmed.</p>
                            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                                <flux:button wire:click="startOver">Book another session</flux:button>
                                @auth
                                    <flux:button :href="route('bookings.mine')" variant="primary">View my bookings</flux:button>
                                @else
                                    <flux:button :href="route('register')" variant="primary">Create an account to track it</flux:button>
                                @endauth
                            </div>
                        </div>
                    @else
                        <h2 class="display text-2xl text-night-950">Request a session</h2>
                        <p class="mt-2 text-sm text-night-600">Fields marked * are required.
                            @guest Already a client? <a href="{{ route('login') }}" class="underline underline-offset-2">Sign in</a> to see your bookings. @endguest
                        </p>

                        <form wire:submit="book" class="mt-8 space-y-6" novalidate>
                            @error('form')
                                <flux:callout variant="danger" icon="exclamation-triangle" :heading="$message" />
                            @enderror
                            @error('slot')
                                <flux:callout variant="danger" icon="exclamation-triangle" :heading="$message" />
                            @enderror

                            <div class="grid gap-6 sm:grid-cols-2">
                                <flux:input wire:model.blur="name" label="Your full name *" autocomplete="name" required />
                                <flux:input wire:model.blur="email" type="email" label="Email address *" autocomplete="email" required />
                            </div>

                            <div class="grid gap-6 sm:grid-cols-2">
                                <flux:input wire:model.blur="phone" type="tel" label="Phone number *" placeholder="+254 7XX XXX XXX" autocomplete="tel" required />
                                <flux:select wire:model="service" label="Session type *" placeholder="Select a service…">
                                    @foreach (config('site.enquiry_types') as $value => $label)
                                        <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                            </div>

                            <div class="grid gap-6 sm:grid-cols-3">
                                <flux:input wire:model="date" type="date" label="Date *" :min="now(config('bookings.timezone'))->format('Y-m-d')" required />
                                <flux:input wire:model="time" type="time" label="Start time *" step="900" required />
                                <flux:select wire:model="hours" label="Duration *">
                                    @foreach (config('bookings.durations') as $h)
                                        <flux:select.option :value="(string) $h">{{ trans_choice(':count hour|:count hours', $h) }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                            </div>

                            <flux:input wire:model="venue" label="Venue" placeholder="Leave empty for our Utawala studio, or give the event venue" />

                            <flux:textarea wire:model="notes" label="Project details" rows="5" placeholder="What are you producing? Audience size, streaming platforms, crew or equipment needs…" />

                            <div class="hidden" aria-hidden="true">
                                <label for="website">Leave this field empty</label>
                                <input id="website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
                            </div>

                            <div class="flex flex-col gap-4 border-t border-night-950/10 pt-6 sm:flex-row sm:items-center sm:justify-between">
                                <p class="text-xs text-night-600">By sending this form you agree to our <a href="{{ route('legal.privacy') }}" wire:navigate class="underline underline-offset-2">privacy policy</a>.</p>
                                <button type="submit" class="btn-brand !px-6 !py-3.5" wire:loading.attr="disabled" wire:target="book">
                                    <span wire:loading.remove wire:target="book" class="inline-flex items-center gap-2">Request booking <flux:icon.calendar-days variant="micro" /></span>
                                    <span wire:loading wire:target="book" class="inline-flex items-center gap-2"><flux:icon.loading variant="micro" /> Sending…</span>
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </section>
</div>
