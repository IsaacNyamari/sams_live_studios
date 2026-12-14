<?php

use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/*
 * Answers are drawn from the studio's Booking Policy and Terms of Service.
 */
new #[Layout('layouts::site')] class extends Component
{
    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** @return array<string, list<array{q: string, a: string}>> */
    private function faqs(): array
    {
        return [
            'Booking' => [
                ['q' => 'How do I book the studio or a production crew?', 'a' => 'Contact us by phone, email or the online booking form to check availability. Tell us your production type, duration, technical requirements and preferred date. You will receive a confirmation email with your booking details and invoice, and your session is secured once the deposit is paid.'],
                ['q' => 'How much is the deposit?', 'a' => 'Standard bookings need a 50% non-refundable deposit to secure the session. For 3 or more sessions the deposit is 30%, with the balance due on the first session date. Corporate and institutional clients may have the deposit waived with approved credit terms and a signed agreement.'],
                ['q' => 'Can I book at short notice?', 'a' => 'Yes, subject to availability. For bookings made less than 48 hours in advance, full payment is required at the time of booking.'],
                ['q' => 'What is the minimum booking time?', 'a' => 'Two hours for standard studio sessions and four hours for live production bookings. Setup and breakdown are included in your booked time.'],
                ['q' => 'How is overtime charged?', 'a' => 'Additional time is charged at 1.5× the standard hourly rate, billed in 30-minute increments.'],
            ],
            'Payments' => [
                ['q' => 'Which payment methods do you accept?', 'a' => 'M-Pesa, Visa, Mastercard and bank transfer. M-Pesa payments should include your booking reference number. Payment must be cleared before the session starts.'],
                ['q' => 'What currency are prices quoted in?', 'a' => 'All prices are quoted in Kenyan Shillings (KES). Applicable taxes are added to invoices.'],
                ['q' => 'When are corporate invoices due?', 'a' => 'Invoices for corporate clients are due within 14 days of receipt unless other arrangements have been agreed.'],
            ],
            'Changes & cancellations' => [
                ['q' => 'What happens if I cancel?', 'a' => 'More than 7 days’ notice: full refund of the deposit. Between 48 hours and 7 days: 50% of the deposit is refunded. Less than 48 hours: the deposit is not refunded. A no-show is charged the full session fee. Refunds are processed within 5–7 business days to the original payment method.'],
                ['q' => 'Can I reschedule?', 'a' => 'You can reschedule once at no cost with at least 48 hours’ notice. Rescheduling with less notice, or a second reschedule, carries a fee of 25% of the session cost. Rescheduled sessions depend on studio availability.'],
                ['q' => 'What if I arrive late?', 'a' => 'Sessions begin and end at the scheduled time regardless of late arrival. If you don’t arrive within 30 minutes of the start time without letting us know, the session is treated as cancelled and the full fee applies.'],
            ],
            'Your session' => [
                ['q' => 'What should I send before the session?', 'a' => 'At least 72 hours before your booking, send your technical specifications and equipment needs, the number of participants, any special requirements (instruments, props, set design), playback files, and your streaming destinations such as YouTube or Facebook.'],
                ['q' => 'What should I bring on the day?', 'a' => 'Your content files, any pre-approved instruments or personal equipment, external hard drives for file transfers, a list of attendees, and your booking confirmation email.'],
                ['q' => 'What facilities are available at the studio?', 'a' => 'High-speed Wi-Fi, climate-controlled studios, a client lounge, parking, coffee and refreshments, and on-site technical support. Only water is allowed in the studio areas.'],
                ['q' => 'Which platforms can you stream to?', 'a' => 'We stream to Facebook, YouTube and custom platforms, including multiple destinations at the same time.'],
                ['q' => 'Who owns the content we record?', 'a' => 'You do. You keep full ownership of your recordings and productions. We may ask permission to use short excerpts for promotion, which you are free to grant or decline.'],
            ],
        ];
    }

    /** @return array<string, list<array{q: string, a: string}>> */
    #[Computed]
    public function groups(): array
    {
        $term = Str::lower(trim($this->search));

        if ($term === '') {
            return $this->faqs();
        }

        return collect($this->faqs())
            ->map(fn (array $items) => array_values(array_filter(
                $items,
                fn (array $item) => Str::contains(Str::lower($item['q'].' '.$item['a']), $term),
            )))
            ->filter()
            ->all();
    }
};
?>

<div>
    <x-site.page-header
        eyebrow="Help centre"
        title="Frequently asked questions."
        intro="Quick answers about booking, payments, cancellations and what to expect on the day."
    />

    <section class="bg-paper py-16 text-night-700 sm:py-24">
        <div class="site-container grid gap-14 lg:grid-cols-12">
            <aside class="lg:col-span-4">
                <div class="lg:sticky lg:top-32">
                    <flux:input wire:model.live.debounce.250ms="search" icon="magnifying-glass" placeholder="Search questions…" clearable aria-label="Search frequently asked questions" />

                    <nav aria-label="FAQ categories" class="mt-8 hidden lg:block">
                        <ul class="space-y-2 text-sm">
                            @foreach (array_keys($this->groups) as $group)
                                <li><a href="#{{ Str::slug($group) }}" class="text-night-600 hover:text-night-950">{{ $group }}</a></li>
                            @endforeach
                        </ul>
                    </nav>

                    <div class="mt-10 border-t border-night-950/10 pt-8">
                        <p class="font-display font-semibold text-night-950">Still have a question?</p>
                        <p class="mt-2 text-sm text-night-600">Call {{ config('site.contact.phones')[0] }} or send us a message.</p>
                        <a href="{{ route('contact') }}" wire:navigate class="btn-brand mt-5">Contact us</a>
                    </div>
                </div>
            </aside>

            <div class="lg:col-span-8" wire:loading.class="opacity-60" wire:target="search">
                @forelse ($this->groups as $group => $items)
                    <div id="{{ Str::slug($group) }}" class="scroll-mt-28 [&:not(:first-child)]:mt-14" wire:key="group-{{ Str::slug($group) }}">
                        <h2 class="eyebrow-dark">{{ $group }}</h2>
                        <div class="mt-4 divide-y divide-night-950/10 border-y border-night-950/10">
                            @foreach ($items as $item)
                                <details class="group py-1" wire:key="faq-{{ md5($item['q']) }}" @if ($search !== '') open @endif>
                                    <summary class="flex cursor-pointer list-none items-start justify-between gap-6 py-4 font-display text-lg font-semibold text-night-950 [&::-webkit-details-marker]:hidden">
                                        {{ $item['q'] }}
                                        <flux:icon.plus class="mt-1 size-5 shrink-0 text-brand-700 transition-transform group-open:rotate-45" />
                                    </summary>
                                    <p class="pb-5 leading-relaxed text-night-700">{{ $item['a'] }}</p>
                                </details>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="rounded-sm border border-dashed border-night-950/20 p-10 text-center">
                        <p class="font-display font-semibold text-night-950">No questions match “{{ $search }}”.</p>
                        <button type="button" wire:click="$set('search', '')" class="mt-3 text-sm font-medium text-brand-700 underline underline-offset-2">Clear search</button>
                    </div>
                @endforelse

                <p class="mt-12 text-sm text-night-600">Full details are in our <a href="{{ route('legal.booking') }}" wire:navigate class="font-medium text-night-950 underline decoration-brand-600 decoration-2 underline-offset-2">Booking Policy</a> and <a href="{{ route('legal.terms') }}" wire:navigate class="font-medium text-night-950 underline decoration-brand-600 decoration-2 underline-offset-2">Terms of Service</a>.</p>
            </div>
        </div>
    </section>
</div>
