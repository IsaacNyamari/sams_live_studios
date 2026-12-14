<?php

use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::site')] class extends Component
{
    /** @return array<string, mixed> */
    public function with(): array
    {
        return [
            'pillars' => [
                ['title' => 'Technical excellence', 'text' => 'Broadcast-grade equipment operated by certified engineers, so every production is consistent from setup to delivery.', 'icon' => 'wrench-screwdriver'],
                ['title' => 'Constant innovation', 'text' => 'We keep investing in new tools and workflows so your content stays competitive as digital media keeps changing.', 'icon' => 'light-bulb'],
                ['title' => 'Redundant reliability', 'text' => 'Backup encoding and network paths keep your stream on air and free of lag during high-stakes sessions.', 'icon' => 'shield-check'],
            ],
            'spaces' => [
                ['title' => 'Professional control room', 'text' => 'A fully integrated master control environment for multi-destination video switching and live graphics overlays.'],
                ['title' => 'Acoustic sound studio', 'text' => 'Acoustically isolated, carefully calibrated rooms for clean tracking and high-fidelity vocal recording.'],
                ['title' => 'Post-production suite', 'text' => 'Dedicated editing stations for colour grading, mastering and finishing broadcast-ready delivery files.'],
            ],
            'hardware' => [
                ['value' => '4K UHD', 'label' => 'Studio cameras'],
                ['value' => '24/7', 'label' => 'Streaming pipeline'],
                ['value' => '32+ Ch', 'label' => 'Audio desks'],
                ['value' => 'Multi-position', 'label' => 'Camera jibs'],
            ],
        ];
    }
};
?>

<div>
    <x-site.page-header
        eyebrow="About us"
        title="Elevating visual narrative."
        intro="A Nairobi production agency working where creative storytelling, broadcast technology and dependable technical execution meet."
        image="images/site/portfolio/1795540039_3_6b05c447ce3e4.webp"
        image-alt="Sam's Live Studios camera crew filming an event"
    />

    {{-- Story --}}
    <section class="bg-paper py-20 text-night-700 sm:py-28">
        <div class="site-container grid gap-14 lg:grid-cols-12">
            <figure class="lg:col-span-5">
                <div class="aspect-[4/5] overflow-hidden rounded-sm bg-paper-200">
                    <img src="{{ asset('images/site/samson-mutunga.webp') }}" alt="Samson Mutunga, founder and lead producer of Sam's Live Studios" width="786" height="1200" loading="lazy" class="size-full object-cover object-top">
                </div>
                <figcaption class="mt-4 border-l-2 border-brand-600 pl-4 text-sm">
                    <span class="block font-display font-semibold text-night-950">Samson Mutunga</span>
                    <span class="text-night-600">Founder &amp; Lead Producer</span>
                </figcaption>
            </figure>

            <div class="lg:col-span-6 lg:col-start-7 lg:pt-6">
                <x-site.section-heading light eyebrow="Our legacy" title="Redefining broadcast standards." />
                <div class="mt-8 space-y-6 text-lg leading-relaxed">
                    <p>Sam's Live Studios was founded by <strong class="font-semibold text-night-950">Samson Mutunga</strong>, a broadcast engineer with more than five years of enterprise live-television experience. He set out to close the gap between traditional recording and premium broadcast execution.</p>
                    <p>What started as a boutique recording environment has grown into a full multi-camera production agency. Today we supply the technology and crews that drive digital engagement for television networks, corporate clients, churches and large event venues across the region.</p>
                </div>

                <div class="mt-12 grid gap-px overflow-hidden rounded-sm border border-night-950/10 bg-night-950/10 sm:grid-cols-2">
                    <div class="bg-paper p-7">
                        <h3 class="flex items-center gap-2 font-display text-sm font-semibold tracking-[0.14em] text-brand-700 uppercase"><flux:icon.flag variant="micro" /> Our mission</h3>
                        <p class="mt-4 leading-relaxed text-night-800">To produce world-class live productions and dependable broadcast infrastructure that commands attention — serving corporate, creative and television partners with technical precision.</p>
                    </div>
                    <div class="bg-paper p-7">
                        <h3 class="flex items-center gap-2 font-display text-sm font-semibold tracking-[0.14em] text-brand-700 uppercase"><flux:icon.eye variant="micro" /> Our vision</h3>
                        <p class="mt-4 leading-relaxed text-night-800">To remain East Africa's benchmark for production quality, recognised for innovation, excellent technical systems and flawless execution.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Pillars --}}
    <section class="bg-night-950 py-20 sm:py-28">
        <div class="site-container">
            <x-site.section-heading
                eyebrow="Our pillars"
                title="The standards we maintain."
                intro="Professional media environments with high-capacity workflows, built to keep every production running."
            />
            <div class="mt-14 grid gap-12 md:grid-cols-3 md:gap-8">
                @foreach ($pillars as $pillar)
                    <div class="border-t border-white/15 pt-8">
                        <flux:icon :name="$pillar['icon']" class="size-7 text-brand-500" />
                        <h3 class="mt-6 font-display text-xl font-semibold text-white">{{ $pillar['title'] }}</h3>
                        <p class="mt-3 leading-relaxed text-night-300">{{ $pillar['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Facility --}}
    <section id="facility" class="scroll-mt-24 border-t border-white/10 bg-night-900 py-20 sm:py-28">
        <div class="site-container">
            <x-site.section-heading
                eyebrow="The spaces"
                title="Inside our facility."
                intro="A look at the rooms and routing behind our broadcast delivery."
            />

            <div class="mt-12 grid gap-8 lg:grid-cols-12">
                <figure class="overflow-hidden rounded-sm bg-night-800 lg:col-span-7">
                    <img src="{{ asset('images/site/studio-interior.webp') }}" alt="Sam's Live Studios facility" width="1671" height="941" loading="lazy" class="aspect-[16/10] size-full object-cover">
                </figure>
                <ol class="divide-y divide-white/10 border-y border-white/10 lg:col-span-5">
                    @foreach ($spaces as $space)
                        <li class="flex gap-6 py-7">
                            <span class="font-display text-sm font-semibold text-brand-400 tabular-nums">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <div>
                                <h3 class="font-display text-lg font-semibold text-white">{{ $space['title'] }}</h3>
                                <p class="mt-2 leading-relaxed text-night-300">{{ $space['text'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>

            <div class="mt-16">
                <h3 class="font-display text-xs font-semibold tracking-[0.18em] text-night-400 uppercase">Broadcast-grade hardware</h3>
                <dl class="mt-5 grid grid-cols-2 gap-px overflow-hidden rounded-sm border border-white/10 bg-white/10 lg:grid-cols-4">
                    @foreach ($hardware as $item)
                        <div class="flex flex-col bg-night-900 px-6 py-7">
                            <dt class="order-2 mt-1 text-sm text-night-400">{{ $item['label'] }}</dt>
                            <dd class="order-1 font-display text-2xl font-semibold text-white sm:text-3xl">{{ $item['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </div>
    </section>

    <x-site.cta />
</div>
