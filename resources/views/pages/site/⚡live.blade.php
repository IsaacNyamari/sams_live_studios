<?php

use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::site')] class extends Component
{
    /** @return array<string, mixed> */
    public function with(): array
    {
        return [
            'reel' => config('site.reel'),
            'youtube' => config('site.social.youtube.url'),
            'facebook' => config('site.social.facebook.url'),
        ];
    }
};
?>

<div>
    <x-site.page-header
        eyebrow="Live broadcast feed"
        title="Watch our productions live."
        intro="Our live broadcasts stream on YouTube and Facebook. When we aren't on air, catch a recent multi-camera studio session below."
        image="images/site/portfolio/1795540038_0_6b05c4465b55c.webp"
        image-alt="Camera recording a live church broadcast"
    />

    <section class="bg-night-950 py-14 sm:py-20">
        <div class="site-container grid gap-10 lg:grid-cols-12">
            <div class="lg:col-span-8">
                <x-site.video-embed :id="$reel['youtube_id']" :title="$reel['title']" :poster="asset($reel['poster'])" class="rounded-sm border border-white/10" />
                <p class="mt-4 text-sm text-night-400">Press play to watch. The video loads from YouTube only when you start it.</p>
            </div>

            <aside class="space-y-6 lg:col-span-4">
                <div class="rounded-sm border border-white/10 bg-night-900 p-6">
                    <p class="flex items-center gap-2 font-display text-xs font-semibold tracking-[0.18em] text-night-300 uppercase">
                        <span class="size-2 rounded-full bg-night-400" aria-hidden="true"></span>
                        Not on air right now
                    </p>
                    <p class="mt-4 leading-relaxed text-night-300">Follow our channels to be notified when the next broadcast starts.</p>
                    <div class="mt-6 flex flex-col gap-3">
                        <a href="{{ $youtube }}" target="_blank" rel="noopener" class="btn-brand">Watch on YouTube <flux:icon.arrow-up-right variant="micro" /></a>
                        <a href="{{ $facebook }}" target="_blank" rel="noopener" class="btn-line text-white">Follow on Facebook <flux:icon.arrow-up-right variant="micro" /></a>
                    </div>
                </div>

                <div class="rounded-sm border border-white/10 p-6">
                    <h2 class="font-display text-lg font-semibold text-white">Want your event streamed?</h2>
                    <p class="mt-3 leading-relaxed text-night-300">We stream to Facebook, YouTube and custom platforms with a backup path so your audience never misses a moment.</p>
                    <a href="{{ route('services') }}#live-streaming" wire:navigate class="link-arrow mt-5">Live streaming services <flux:icon.arrow-right variant="micro" /></a>
                </div>
            </aside>
        </div>
    </section>

    <x-site.cta />
</div>
