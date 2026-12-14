<?php

use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts::site')] class extends Component
{
    /** Selected giving channel; kept in the URL so a specific method can be shared. */
    #[Url(as: 'method', except: 'mpesa')]
    public string $method = 'mpesa';

    public function mount(): void
    {
        if (! collect(config('site.donate.methods'))->contains('key', $this->method)) {
            $this->method = 'mpesa';
        }
    }

    public function choose(string $key): void
    {
        if (collect(config('site.donate.methods'))->contains('key', $key)) {
            $this->method = $key;
        }
    }

    /** @return array<string, mixed> */
    #[Computed]
    public function selected(): array
    {
        return collect(config('site.donate.methods'))->firstWhere('key', $this->method);
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        return ['methods' => config('site.donate.methods')];
    }
};
?>

<div>
    <x-site.page-header
        eyebrow="Partner with us"
        title="Empower the future of broadcast."
        intro="Support our mission to advance media infrastructure in East Africa. Your partnership funds hardware expansion, studio acoustics and better creative video tools."
    />

    <section class="bg-paper py-16 text-night-700 sm:py-24">
        <div class="site-container grid gap-14 lg:grid-cols-12">
            <div class="lg:col-span-7">
                <x-site.section-heading light eyebrow="Ways to give" title="Choose how you'd like to contribute." />

                {{-- Method picker --}}
                <div class="mt-10 grid grid-cols-2 gap-px overflow-hidden rounded-sm border border-night-950/10 bg-night-950/10 sm:grid-cols-4" role="tablist" aria-label="Donation methods">
                    @foreach ($methods as $item)
                        <button
                            type="button"
                            role="tab"
                            wire:key="method-{{ $item['key'] }}"
                            wire:click="choose('{{ $item['key'] }}')"
                            aria-selected="{{ $method === $item['key'] ? 'true' : 'false' }}"
                            aria-controls="donation-details"
                            @class([
                                'px-4 py-4 text-left transition-colors',
                                'bg-night-950 text-white' => $method === $item['key'],
                                'bg-paper text-night-950 hover:bg-white' => $method !== $item['key'],
                            ])
                        >
                            <span class="block font-display font-semibold">{{ $item['title'] }}</span>
                            <span @class(['mt-0.5 block text-xs', 'text-night-300' => $method === $item['key'], 'text-night-600' => $method !== $item['key']])>{{ $item['subtitle'] }}</span>
                        </button>
                    @endforeach
                </div>

                {{-- Details --}}
                <div id="donation-details" role="tabpanel" class="mt-6 rounded-sm border border-night-950/10 bg-white p-6 sm:p-8" wire:loading.class="opacity-60" wire:target="choose">
                    <h3 class="font-display text-xl font-semibold text-night-950">{{ $this->selected['title'] }}</h3>
                    <p class="mt-2 text-night-600">{{ $this->selected['note'] }}</p>

                    <dl class="mt-6 divide-y divide-night-950/10 border-y border-night-950/10">
                        @foreach ($this->selected['fields'] as $field)
                            <div class="flex flex-col gap-1 py-4 sm:flex-row sm:items-center sm:justify-between sm:gap-6" wire:key="{{ $method }}-{{ $loop->index }}">
                                <dt class="text-sm text-night-600">{{ $field['label'] }}</dt>
                                <dd class="flex items-center gap-3">
                                    <span class="font-display text-lg font-semibold break-all text-night-950 tabular-nums">{{ $field['value'] }}</span>
                                    @if ($field['copy'] ?? false)
                                        <button
                                            type="button"
                                            x-data="{ copied: false }"
                                            x-on:click="navigator.clipboard.writeText(@js($field['value'])).then(() => { copied = true; $flux.toast({ text: @js($field['label'].' copied'), variant: 'success', duration: 2000 }); setTimeout(() => copied = false, 2000) })"
                                            class="inline-flex shrink-0 items-center gap-1 rounded-sm border border-night-950/15 px-2.5 py-1 text-xs font-medium text-night-700 hover:border-night-950"
                                            aria-label="Copy {{ strtolower($field['label']) }}"
                                        >
                                            <flux:icon.clipboard-document variant="micro" class="size-3.5" x-show="!copied" />
                                            <flux:icon.check variant="micro" class="size-3.5 text-green-700" x-show="copied" x-cloak />
                                            <span x-text="copied ? 'Copied' : 'Copy'">Copy</span>
                                        </button>
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>

                    @isset($this->selected['link'])
                        <a href="{{ $this->selected['link']['url'] }}" target="_blank" rel="noopener" class="btn-brand mt-6">
                            {{ $this->selected['link']['label'] }} <flux:icon.arrow-up-right variant="micro" />
                        </a>
                    @endisset

                    <p class="mt-6 flex gap-2 text-xs text-night-600">
                        <flux:icon.information-circle variant="micro" class="mt-px shrink-0" />
                        Payments are not processed on this website. You complete your contribution directly through M-Pesa, your bank or PayPal using the details above.
                    </p>
                </div>

                <p class="mt-8 text-sm text-night-600">
                    Partnering as an organisation, or need a receipt? <a href="{{ route('contact') }}" wire:navigate class="font-medium text-night-950 underline decoration-brand-600 decoration-2 underline-offset-2">Contact us</a> or email <a href="mailto:{{ config('site.contact.emails.general') }}" class="font-medium text-night-950 underline decoration-brand-600 decoration-2 underline-offset-2">{{ config('site.contact.emails.general') }}</a>.
                </p>
            </div>

            <aside class="lg:col-span-4 lg:col-start-9">
                <figure x-data="{ zoom: false }" class="lg:sticky lg:top-32">
                    <button type="button" x-on:click="zoom = true" class="group block w-full overflow-hidden rounded-sm border border-night-950/10 bg-white" aria-label="Enlarge the Studio Fund equipment list poster">
                        <img src="{{ asset('images/site/donation-poster.webp') }}" alt="Studio Fund poster: streaming gear equipment list and budget" width="780" height="1100" loading="lazy" class="w-full transition-opacity group-hover:opacity-90">
                    </button>
                    <figcaption class="mt-3 flex items-center justify-between text-sm text-night-600">
                        What your support funds
                        <span class="inline-flex items-center gap-1 text-xs"><flux:icon.magnifying-glass-plus variant="micro" class="size-3.5" /> Tap to enlarge</span>
                    </figcaption>

                    <div x-show="zoom" x-cloak x-transition.opacity x-on:click="zoom = false" x-on:keydown.escape.window="zoom = false" class="fixed inset-0 z-[70] flex items-center justify-center bg-black/90 p-4" role="dialog" aria-modal="true" aria-label="Studio Fund poster">
                        <img src="{{ asset('images/site/donation-poster.webp') }}" alt="Studio Fund poster: streaming gear equipment list and budget" class="max-h-[92vh] max-w-full rounded-sm object-contain">
                        <button type="button" class="absolute top-4 right-4 p-2 text-white/80 hover:text-white" aria-label="Close"><flux:icon.x-mark class="size-7" /></button>
                    </div>
                </figure>
            </aside>
        </div>
    </section>
</div>
