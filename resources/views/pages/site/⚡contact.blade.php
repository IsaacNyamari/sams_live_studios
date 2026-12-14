<?php

use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use Flux\Flux;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts::site')] class extends Component
{
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    /** Pre-selected from links such as /contact?enquiry=package-professional. */
    #[Url(as: 'enquiry', except: '')]
    public string $enquiry = '';

    public string $message = '';

    /** Honeypot: hidden from people, often filled in by bots. */
    public string $website = '';

    public bool $sent = false;

    public function mount(): void
    {
        if (! array_key_exists($this->enquiry, config('site.enquiry_types'))) {
            $this->enquiry = '';
        }
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{7,30}$/'],
            'enquiry' => ['required', Rule::in(array_keys(config('site.enquiry_types')))],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'enquiry.required' => 'Please choose the production level you need.',
            'enquiry.in' => 'Please choose one of the listed production levels.',
            'phone.regex' => 'Please enter a valid phone number, e.g. +254 700 000 000.',
            'message.min' => 'Please tell us a little more about your project (at least 10 characters).',
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return ['message' => 'project description'];
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['name', 'email', 'phone', 'enquiry', 'message'], true)) {
            $this->validateOnly($property);
        }
    }

    public function send(): void
    {
        $validated = $this->validate();

        // Silently accept honeypot submissions without storing them.
        if ($this->website !== '') {
            $this->complete();

            return;
        }

        $key = 'contact-form:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 3)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);
            $this->addError('form', "You've sent several messages already. Please try again in {$minutes} minute(s), or call us directly.");

            return;
        }

        RateLimiter::hit($key, 600);

        $contactMessage = ContactMessage::create([
            ...$validated,
            'enquiry_type' => $validated['enquiry'],
            'phone' => $validated['phone'] ?: null,
            'ip_address' => request()->ip(),
        ]);

        try {
            Mail::to(config('site.contact.inbox'))->send(new ContactMessageReceived($contactMessage));
        } catch (\Throwable $e) {
            // The message is safely stored; a mail outage should not fail the visitor's submission.
            report($e);
        }

        $this->complete();
    }

    public function startOver(): void
    {
        $this->sent = false;
    }

    private function complete(): void
    {
        $this->reset('name', 'email', 'phone', 'enquiry', 'message', 'website');
        $this->resetValidation();
        $this->sent = true;

        Flux::toast(variant: 'success', heading: 'Message sent', text: "Thank you — we'll get back to you shortly.");
    }
};
?>

<div>
    <x-site.page-header
        eyebrow="Get in touch"
        title="Let's connect your vision."
        intro="Partner with Kenya's live production and broadcast studio. Send us a message and our team will put together the right setup for your production."
    />

    <section class="bg-paper py-16 text-night-700 sm:py-24">
        <div class="site-container grid gap-14 lg:grid-cols-12">
            {{-- Contact details --}}
            <aside class="space-y-10 lg:col-span-4">
                <div>
                    <h2 class="eyebrow-dark">Call us</h2>
                    <ul class="mt-3 space-y-1">
                        @foreach (config('site.contact.phones') as $phone)
                            <li><a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" class="font-display text-xl font-semibold text-night-950 hover:text-brand-700">{{ $phone }}</a></li>
                        @endforeach
                    </ul>
                </div>
                <div>
                    <h2 class="eyebrow-dark">Email</h2>
                    <ul class="mt-3 space-y-1">
                        <li><a href="mailto:{{ config('site.contact.emails.general') }}" class="text-lg text-night-950 underline decoration-night-950/20 underline-offset-4 hover:decoration-brand-600">{{ config('site.contact.emails.general') }}</a></li>
                        <li><a href="mailto:{{ config('site.contact.emails.booking') }}" class="text-lg text-night-950 underline decoration-night-950/20 underline-offset-4 hover:decoration-brand-600">{{ config('site.contact.emails.booking') }}</a></li>
                    </ul>
                </div>
                <div>
                    <h2 class="eyebrow-dark">Our headquarters</h2>
                    <p class="mt-3 text-lg text-night-950">{{ config('site.contact.address') }}</p>
                    <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode('Utawala, Nairobi, Kenya') }}" target="_blank" rel="noopener" class="mt-2 inline-flex items-center gap-1 text-sm font-medium text-brand-700 hover:underline">Open in Google Maps <flux:icon.arrow-up-right variant="micro" class="size-3.5" /></a>
                </div>
                <div>
                    <h2 class="eyebrow-dark">Operational hours</h2>
                    <dl class="mt-3 divide-y divide-night-950/10 border-y border-night-950/10 text-sm">
                        @foreach (config('site.contact.hours') as $row)
                            <div class="flex justify-between gap-4 py-2.5">
                                <dt class="text-night-600">{{ $row['days'] }}</dt>
                                <dd class="font-medium text-night-950">{{ $row['time'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
                <div>
                    <h2 class="eyebrow-dark">Follow the studio</h2>
                    <x-site.social class="mt-4 gap-5 [&_a]:text-night-600 [&_a:hover]:text-night-950" icon-class="size-5" />
                </div>
            </aside>

            {{-- Form --}}
            <div class="lg:col-span-7 lg:col-start-6">
                <div class="rounded-sm border border-night-950/10 bg-white p-6 shadow-sm sm:p-10">
                    @if ($sent)
                        <div class="py-10 text-center" role="status">
                            <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-green-50 text-green-700">
                                <flux:icon.check class="size-7" />
                            </span>
                            <h2 class="display mt-6 text-2xl text-night-950">Thank you — your message is on its way.</h2>
                            <p class="mx-auto mt-3 max-w-md text-night-600">Our team will get back to you shortly. For urgent bookings, call us on {{ config('site.contact.phones')[0] }}.</p>
                            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                                <flux:button wire:click="startOver">Send another message</flux:button>
                                <flux:button :href="route('services')" wire:navigate variant="primary">Explore services</flux:button>
                            </div>
                        </div>
                    @else
                        <h2 class="display text-2xl text-night-950">Send us a message</h2>
                        <p class="mt-2 text-sm text-night-600">Fields marked * are required. We'll only use your details to respond to your enquiry.</p>

                        <form wire:submit="send" class="mt-8 space-y-6" novalidate>
                            @error('form')
                                <flux:callout variant="danger" icon="exclamation-triangle" :heading="$message" />
                            @enderror

                            <div class="grid gap-6 sm:grid-cols-2">
                                <flux:input wire:model.blur="name" label="Your full name *" autocomplete="name" required />
                                <flux:input wire:model.blur="email" type="email" label="Email address *" autocomplete="email" required />
                            </div>

                            <div class="grid gap-6 sm:grid-cols-2">
                                <flux:input wire:model.blur="phone" type="tel" label="Phone number" placeholder="+254 7XX XXX XXX" autocomplete="tel" />
                                <flux:select wire:model.live="enquiry" label="Required production level *" placeholder="Select a service level…">
                                    @foreach (config('site.enquiry_types') as $value => $label)
                                        <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                            </div>

                            <flux:textarea wire:model.blur="message" label="Project description *" rows="6" placeholder="Tell us about your event or production: date, venue, audience size, streaming platforms…" />

                            <div class="hidden" aria-hidden="true">
                                <label for="website">Leave this field empty</label>
                                <input id="website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
                            </div>

                            <div class="flex flex-col gap-4 border-t border-night-950/10 pt-6 sm:flex-row sm:items-center sm:justify-between">
                                <p class="text-xs text-night-600">By sending this form you agree to our <a href="{{ route('legal.privacy') }}" wire:navigate class="underline underline-offset-2">privacy policy</a>.</p>
                                <button type="submit" class="btn-brand !px-6 !py-3.5" wire:loading.attr="disabled" wire:target="send">
                                    <span wire:loading.remove wire:target="send" class="inline-flex items-center gap-2">Send message <flux:icon.paper-airplane variant="micro" /></span>
                                    <span wire:loading wire:target="send" class="inline-flex items-center gap-2"><flux:icon.loading variant="micro" /> Sending…</span>
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </section>
</div>
