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
        intro="Our live broadcasts stream on this page. After each one, a short glimpse stays here with a link to the full broadcast on YouTube."
        image="images/site/portfolio/1795540038_0_6b05c4465b55c.webp"
        image-alt="Camera recording a live church broadcast"
    />

    <section
        class="bg-night-950 py-14 sm:py-20"
        x-data="livestreamViewer({
            status: @js(route('livestream.status')),
            comments: @js(route('livestream.comments')),
            post: @js(route('livestream.comments.store')),
        })"
    >
        <div class="site-container grid gap-10 lg:grid-cols-12">
            <div class="space-y-4 lg:col-span-8">
                {{-- On air: the HLS stream from the studio --}}
                <div x-show="state === 'live'" x-cloak class="relative aspect-video overflow-hidden rounded-sm border border-white/10 bg-black">
                    <video x-ref="video" class="absolute inset-0 size-full" controls playsinline muted autoplay aria-label="Live broadcast"></video>
                    <span class="pointer-events-none absolute top-4 left-4 flex items-center gap-2 rounded-sm bg-brand-600 px-3 py-1.5 font-display text-xs font-semibold tracking-wide text-white uppercase">
                        <span class="size-2 animate-pulse rounded-full bg-white" aria-hidden="true"></span>
                        On air
                    </span>
                </div>

                {{-- Ended: the glimpse, leading to the full broadcast on YouTube --}}
                <div x-show="state === 'ended' && glimpse" x-cloak class="space-y-4">
                    <div class="relative aspect-video overflow-hidden rounded-sm border border-white/10 bg-black">
                        <video :src="glimpse" class="absolute inset-0 size-full" controls playsinline preload="metadata" aria-label="Glimpse of the broadcast"></video>
                    </div>
                    <p class="text-sm text-night-400">
                        <span x-text="broadcast?.title"></span> · a one-minute glimpse. Watch the full broadcast on YouTube.
                    </p>
                </div>

                {{-- Off air: the featured reel --}}
                <div x-show="state !== 'live' && !(state === 'ended' && glimpse)">
                    <x-site.video-embed :id="$reel['youtube_id']" :title="$reel['title']" :poster="asset($reel['poster'])" class="rounded-sm border border-white/10" />
                    <p class="mt-4 text-sm text-night-400">Press play to watch. The video loads from YouTube only when you start it.</p>
                </div>
            </div>

            <aside class="space-y-6 lg:col-span-4">
                {{-- On air --}}
                <div x-show="state === 'live'" x-cloak class="rounded-sm border border-brand-500/40 bg-night-900 p-6">
                    <p class="flex items-center gap-2 font-display text-xs font-semibold tracking-[0.18em] text-brand-400 uppercase">
                        <span class="size-2 animate-pulse rounded-full bg-brand-500" aria-hidden="true"></span>
                        On air now
                    </p>
                    <h2 class="mt-4 font-display text-xl font-semibold text-white" x-text="broadcast?.title"></h2>
                    <p class="mt-3 leading-relaxed text-night-300" x-show="broadcast?.description" x-text="broadcast?.description"></p>
                </div>

                {{-- Ended: link to the full broadcast --}}
                <div x-show="state === 'ended' && glimpse" x-cloak class="rounded-sm border border-white/10 bg-night-900 p-6">
                    <p class="flex items-center gap-2 font-display text-xs font-semibold tracking-[0.18em] text-night-300 uppercase">
                        <span class="size-2 rounded-full bg-night-400" aria-hidden="true"></span>
                        Broadcast ended
                    </p>
                    <p class="mt-4 leading-relaxed text-night-300">Thanks for watching. The full broadcast is on YouTube.</p>
                    <div class="mt-6 flex flex-col gap-3">
                        <a x-show="broadcast?.youtube_url" :href="broadcast?.youtube_url" target="_blank" rel="noopener" class="btn-brand">Watch the full broadcast on YouTube <flux:icon.arrow-up-right variant="micro" /></a>
                        <a href="{{ $youtube }}" target="_blank" rel="noopener" class="btn-line text-white">Follow on YouTube <flux:icon.arrow-up-right variant="micro" /></a>
                    </div>
                </div>

                {{-- Off air --}}
                <div x-show="state !== 'live' && !(state === 'ended' && glimpse)" class="rounded-sm border border-white/10 bg-night-900 p-6">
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

        {{-- Live comments: only while on air --}}
        <div x-show="state === 'live'" x-cloak class="site-container mt-12 grid gap-8 border-t border-white/10 pt-12 lg:grid-cols-12">
            <div class="lg:col-span-7">
                <h2 class="font-display text-lg font-semibold text-white">Live comments</h2>
                <p class="mt-1 text-sm text-night-400">Comments are shown while we are on air and are removed when the broadcast ends.</p>

                <ol x-ref="list" class="mt-6 h-80 space-y-4 overflow-y-auto rounded-sm border border-white/10 bg-night-900 p-5">
                    <template x-for="comment in comments" :key="comment.id">
                        <li class="text-sm">
                            <span class="font-display font-semibold text-white" x-text="comment.name"></span>
                            <span class="ms-2 text-xs text-night-500" x-text="comment.time"></span>
                            <p class="mt-1 break-words text-night-200" x-text="comment.body"></p>
                        </li>
                    </template>
                    <li x-show="comments.length === 0" class="text-sm text-night-500">Be the first to say hello.</li>
                </ol>
            </div>

            <form class="space-y-4 lg:col-span-5" @submit.prevent="send()">
                <h3 class="font-display text-base font-semibold text-white">Join the conversation</h3>

                <label class="block">
                    <span class="sr-only">Your name</span>
                    <input x-model="form.name" type="text" required minlength="2" maxlength="40" autocomplete="name" placeholder="Your name"
                        class="w-full rounded-sm border border-white/15 bg-night-950 px-4 py-3 text-white placeholder:text-night-500 focus:border-brand-500 focus:outline-none">
                </label>

                <label class="block">
                    <span class="sr-only">Your comment</span>
                    <textarea x-model="form.body" required maxlength="300" rows="3" placeholder="Say something to the crew"
                        class="w-full rounded-sm border border-white/15 bg-night-950 px-4 py-3 text-white placeholder:text-night-500 focus:border-brand-500 focus:outline-none"></textarea>
                </label>

                {{-- Honeypot: hidden from people, filled in only by bots --}}
                <input x-model="form.website" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" class="hidden">

                <p x-show="error" x-text="error" class="text-sm text-brand-400" role="alert"></p>

                <button type="submit" class="btn-brand" :disabled="sending">
                    <span x-text="sending ? 'Posting...' : 'Post comment'"></span>
                </button>
            </form>
        </div>

        <p x-show="state !== 'live'" x-cloak class="site-container mt-12 border-t border-white/10 pt-12 text-sm text-night-500">
            Live comments open when we go on air.
        </p>
    </section>

    <x-site.cta />
</div>
