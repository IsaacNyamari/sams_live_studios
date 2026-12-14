<?php

use App\Models\Service;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts::site')] class extends Component
{
    /** The solution shown in the "in detail" tabs; kept in the URL so it can be shared. */
    #[Url(as: 'solution', except: 'streaming')]
    public string $solution = 'streaming';

    public function mount(): void
    {
        if (! collect(config('site.solutions'))->contains('key', $this->solution)) {
            $this->solution = 'streaming';
        }
    }

    public function show(string $key): void
    {
        if (collect(config('site.solutions'))->contains('key', $key)) {
            $this->solution = $key;
        }
    }

    /** @return array<string, mixed> */
    #[Computed]
    public function active(): array
    {
        return collect(config('site.solutions'))->firstWhere('key', $this->solution);
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        return [
            'services' => Service::query()->forSite()->get(),
            'solutions' => config('site.solutions'),
            'packages' => config('site.packages'),
        ];
    }
};
?>

<div>
    <x-site.page-header
        eyebrow="Our expertise"
        title="Broadcast solutions & packages."
        intro="Industry-standard production technology matched to what your event, show or brand needs to achieve."
        image="images/site/portfolio/1795540041_8_6b05c449ece02.webp"
        image-alt="Multi-camera coverage of an event at Nairobi City Center"
    >
        <nav aria-label="Services on this page" class="mt-10 flex flex-wrap gap-2">
            @foreach ($services as $service)
                <a href="#{{ $service->slug }}" class="rounded-sm border border-white/15 px-3 py-1.5 text-xs text-night-200 transition-colors hover:border-white/40 hover:text-white">{{ $service->title }}</a>
            @endforeach
        </nav>
    </x-site.page-header>

    {{-- Core services --}}
    <section class="bg-night-950 py-20 sm:py-28">
        <div class="site-container space-y-20 sm:space-y-28">
            @forelse ($services as $service)
                <article id="{{ $service->slug }}" wire:key="svc-{{ $service->id }}" class="grid scroll-mt-28 items-center gap-10 lg:grid-cols-12 lg:gap-16">
                    <figure @class(['overflow-hidden rounded-sm bg-night-800 lg:col-span-7', 'lg:order-2' => $loop->even])>
                        <x-media.picture :media="$service->firstMedia('image')" variant="large" sizes="(min-width: 1024px) 55vw, 100vw" img-class="aspect-[16/10] size-full object-cover" />
                    </figure>
                    <div class="lg:col-span-5">
                        <p class="font-display text-sm font-semibold text-brand-400 tabular-nums">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }} / {{ str_pad($services->count(), 2, '0', STR_PAD_LEFT) }}</p>
                        <h2 class="display mt-4 text-3xl text-white sm:text-4xl">{{ $service->title }}</h2>
                        @if ($service->summary)
                            <p class="mt-5 text-lg leading-relaxed text-night-200">{{ $service->summary }}</p>
                        @endif
                        @foreach ($service->paragraphs() as $paragraph)
                            <p class="mt-4 leading-relaxed text-night-300">{{ $paragraph }}</p>
                        @endforeach
                        @if ($service->ideal_for)
                            <p class="mt-6 border-l-2 border-brand-600 pl-4 text-sm text-night-300">
                                <span class="block font-display text-xs font-semibold tracking-[0.16em] text-night-400 uppercase">Ideal for</span>
                                {{ $service->ideal_for }}
                            </p>
                        @endif
                        <div class="mt-8 flex flex-wrap gap-3">
                            <x-site.book-link class="btn-brand">Book a session</x-site.book-link>
                            <a href="{{ route('contact') }}" wire:navigate class="btn-line text-white">Ask a question</a>
                        </div>
                    </div>
                </article>
            @empty
                <p class="text-night-300">Our services are being updated. Please <a href="{{ route('contact') }}" wire:navigate class="text-white underline underline-offset-4">contact us</a> about your production.</p>
            @endforelse
        </div>
    </section>

    {{-- Solutions in detail (Livewire tabs) --}}
    <section id="solutions" class="scroll-mt-24 border-t border-white/10 bg-night-900 py-20 sm:py-28">
        <div class="site-container">
            <x-site.section-heading
                eyebrow="In detail"
                title="How we deliver."
                intro="A closer look at the technical setup behind our three most requested production types."
            />

            <div role="tablist" aria-label="Production solutions" class="mt-12 flex gap-1 overflow-x-auto border-b border-white/10">
                @foreach ($solutions as $item)
                    <button
                        type="button"
                        role="tab"
                        id="tab-{{ $item['key'] }}"
                        aria-controls="solution-panel"
                        aria-selected="{{ $solution === $item['key'] ? 'true' : 'false' }}"
                        wire:key="tab-{{ $item['key'] }}"
                        wire:click="show('{{ $item['key'] }}')"
                        @class([
                            '-mb-px shrink-0 border-b-2 px-4 py-3 font-display text-sm font-semibold whitespace-nowrap transition-colors',
                            'border-brand-500 text-white' => $solution === $item['key'],
                            'border-transparent text-night-400 hover:text-white' => $solution !== $item['key'],
                        ])
                    >
                        {{ $item['label'] }}
                    </button>
                @endforeach
            </div>

            <div
                id="solution-panel"
                role="tabpanel"
                aria-labelledby="tab-{{ $this->active['key'] }}"
                wire:loading.class="opacity-60"
                wire:target="show"
                class="grid gap-10 pt-10 transition-opacity lg:grid-cols-12 lg:gap-16"
            >
                <div class="lg:col-span-6">
                    <h3 class="display text-2xl text-white sm:text-3xl">{{ $this->active['title'] }}</h3>
                    <p class="mt-5 text-lg leading-relaxed text-night-300">{{ $this->active['intro'] }}</p>
                    <ul class="mt-8 space-y-4">
                        @foreach ($this->active['features'] as $feature)
                            <li class="flex gap-3 text-night-200">
                                <flux:icon.check-circle variant="mini" class="mt-0.5 shrink-0 text-brand-500" />
                                {{ $feature }}
                            </li>
                        @endforeach
                    </ul>
                    <div class="mt-10 flex flex-col gap-6 border-t border-white/10 pt-8 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-sm">
                            <span class="block font-display text-xs font-semibold tracking-[0.16em] text-night-400 uppercase">Engineered for</span>
                            <span class="mt-1 block font-display text-lg font-semibold text-white">{{ $this->active['engineered_for'] }}</span>
                        </p>
                        <x-site.book-link class="btn-brand">Book this tier</x-site.book-link>
                    </div>
                </div>
                <figure class="overflow-hidden rounded-sm bg-night-800 lg:col-span-6">
                    <img src="{{ asset($this->active['image']) }}" alt="{{ $this->active['title'] }}" wire:key="img-{{ $this->active['key'] }}" loading="lazy" class="aspect-[4/3] size-full object-cover">
                </figure>
            </div>
        </div>
    </section>

    {{-- Packages --}}
    <section id="packages" class="scroll-mt-24 bg-paper py-20 sm:py-28">
        <div class="site-container">
            <x-site.section-heading
                light
                eyebrow="Flexible packages"
                title="Choose the production level that fits your vision."
                intro="Clear options for creators, businesses and events. Request a quote and we'll confirm pricing for your date, venue and requirements."
            />
            <div class="mt-12 grid gap-px overflow-hidden rounded-sm border border-night-950/10 bg-night-950/10 md:grid-cols-3">
                @foreach ($packages as $package)
                    <x-site.package-card :package="$package" wire:key="pkg-{{ $package['key'] }}" />
                @endforeach
            </div>
        </div>
    </section>

    <x-site.cta
        eyebrow="Custom enterprise specification"
        title="Need something bigger?"
        text="If your event calls for complex signal routing, high-capacity distribution or custom software integration, our engineering team will design a setup around it from the ground up."
    >
        <a href="{{ route('contact') }}" wire:navigate class="inline-flex items-center justify-center gap-2 rounded-sm bg-white px-5 py-3 font-display text-sm font-semibold text-night-950 transition-colors hover:bg-paper">
            Consult our technical director <flux:icon.arrow-right variant="micro" />
        </a>
    </x-site.cta>
</div>
