<?php

use App\Enums\BroadcastStatus;
use App\Models\LiveBroadcast;
use App\Services\Livestream\MediaServer;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/*
 * Staff create a broadcast here, copy the server URL and stream key into OBS or
 * vMix, and watch it come in. Comments and the live feed are removed when the
 * stream ends; only the short glimpse and the YouTube link are kept.
 */
new #[Title('Livestream')] class extends Component {
    public string $title = '';

    public string $description = '';

    public string $youtube_url = '';

    public bool $showKey = false;

    public ?int $editingId = null;

    public string $editTitle = '';

    public string $editYoutube = '';

    public function mount(): void
    {
        $this->authorize('livestream.manage');
    }

    /** The broadcast being prepared or on air (one at a time). */
    #[Computed]
    public function current(): ?LiveBroadcast
    {
        return LiveBroadcast::query()->open()->latest('id')->first();
    }

    /** @return Collection<int, \App\Models\LiveComment> */
    #[Computed]
    public function comments(): Collection
    {
        return $this->current?->comments()->latest('id')->limit(100)->get() ?? collect();
    }

    /** @return Collection<int, LiveBroadcast> */
    #[Computed]
    public function past(): Collection
    {
        return LiveBroadcast::query()
            ->where('status', BroadcastStatus::Ended)
            ->latest('ended_at')
            ->limit(24)
            ->get();
    }

    public function create(): void
    {
        $this->authorize('livestream.manage');

        if ($this->current) {
            Flux::toast(variant: 'danger', text: __('Finish the current broadcast before starting another.'));

            return;
        }

        $data = $this->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'youtube_url' => ['nullable', 'url', 'max:255'],
        ]);

        LiveBroadcast::create($data + ['created_by' => auth()->id()]);

        $this->reset('title', 'description', 'youtube_url');
        $this->showKey = false;
        unset($this->current);
        Flux::modal('new-broadcast')->close();

        Flux::toast(variant: 'success', text: __('Broadcast created. Copy the server and stream key into OBS or vMix.'));
    }

    public function toggleKey(): void
    {
        $this->showKey = ! $this->showKey;
    }

    public function regenerateKey(): void
    {
        $this->authorize('livestream.manage');

        $broadcast = $this->current;
        if (! $broadcast || $broadcast->isLive()) {
            Flux::toast(variant: 'danger', text: __('Stop the stream before changing its key.'));

            return;
        }

        $broadcast->regenerateStreamKey();
        $this->showKey = true;
        unset($this->current);

        Flux::toast(variant: 'success', text: __('New stream key created. Update OBS or vMix before going live.'));
    }

    public function endStream(): void
    {
        $this->authorize('livestream.manage');

        $broadcast = $this->current;
        if (! $broadcast || ! $broadcast->isLive()) {
            Flux::toast(variant: 'danger', text: __('There is no live broadcast to end.'));

            return;
        }

        if (! app(MediaServer::class)->dropPublisher($broadcast)) {
            Flux::toast(variant: 'danger', text: __('Could not reach the media server, so the stream is still running. Stop it in OBS or vMix, then try again.'));

            return;
        }

        $broadcast->markEnded();
        unset($this->current, $this->comments);

        Flux::toast(variant: 'success', text: __('Stream ended. Its glimpse and YouTube link will show on the live page shortly.'));
    }

    public function discardIdle(): void
    {
        $this->authorize('livestream.manage');

        $broadcast = $this->current;
        if (! $broadcast || $broadcast->isLive()) {
            return;
        }

        $broadcast->delete();
        unset($this->current, $this->comments);

        Flux::toast(variant: 'success', text: __('Broadcast removed.'));
    }

    public function deleteComment(int $id): void
    {
        $this->authorize('livestream.manage');

        $this->current?->comments()->whereKey($id)->delete();
        unset($this->comments);
    }

    public function startEdit(int $id): void
    {
        $this->authorize('livestream.manage');

        $broadcast = LiveBroadcast::query()->findOrFail($id);
        $this->editingId = $broadcast->id;
        $this->editTitle = $broadcast->title;
        $this->editYoutube = (string) $broadcast->youtube_url;

        $this->resetValidation();
        Flux::modal('edit-broadcast')->show();
    }

    public function saveEdit(): void
    {
        $this->authorize('livestream.manage');

        $broadcast = LiveBroadcast::query()->findOrFail($this->editingId);

        $data = $this->validate([
            'editTitle' => ['required', 'string', 'max:150'],
            'editYoutube' => ['nullable', 'url', 'max:255'],
        ]);

        $broadcast->update([
            'title' => $data['editTitle'],
            'youtube_url' => $data['editYoutube'] ?: null,
        ]);

        Flux::modal('edit-broadcast')->close();
        unset($this->current, $this->past);
        Flux::toast(variant: 'success', text: __('Broadcast updated.'));
    }

    public function deletePast(int $id): void
    {
        $this->authorize('livestream.manage');

        $broadcast = LiveBroadcast::query()->findOrFail($id);
        abort_if($broadcast->isLive(), 409);

        $broadcast->delete();
        unset($this->past);

        Flux::toast(variant: 'success', text: __('Broadcast deleted.'));
    }
}; ?>

@php
    $broadcast = $this->current;
    $serverUrl = config('livestream.rtmp_url');
@endphp

<div class="mx-auto w-full max-w-6xl" wire:poll.5s>
    <x-app.page-header
        icon="video-camera"
        :eyebrow="__('Studio broadcasts')"
        :title="__('Livestream')"
        :description="__('Create a broadcast, send the server and stream key to OBS or vMix, and watch it come in here.')"
    >
        <x-slot:actions>
            @unless ($broadcast)
                <flux:modal.trigger name="new-broadcast">
                    <flux:button variant="primary" icon="plus">{{ __('New broadcast') }}</flux:button>
                </flux:modal.trigger>
            @endunless
        </x-slot:actions>
    </x-app.page-header>

    @if ($broadcast)
        <section class="app-card mb-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-3">
                        <flux:heading size="xl" level="2" class="truncate">{{ $broadcast->title }}</flux:heading>
                        <flux:badge size="sm" :color="$broadcast->status->color()">
                            @if ($broadcast->isLive())
                                <span class="mr-1.5 inline-block size-2 animate-pulse rounded-full bg-white" aria-hidden="true"></span>
                            @endif
                            {{ __($broadcast->status->label()) }}
                        </flux:badge>
                    </div>
                    @if ($broadcast->description)
                        <p class="mt-2 max-w-2xl text-night-600 dark:text-night-300">{{ $broadcast->description }}</p>
                    @endif
                </div>
                <div class="flex flex-wrap gap-2">
                    <flux:button size="sm" icon="pencil-square" wire:click="startEdit({{ $broadcast->id }})">{{ __('Edit') }}</flux:button>
                    @if ($broadcast->isLive())
                        <flux:button size="sm" variant="danger" icon="stop" x-on:click="askConfirm({ title: '{{ __('End the stream now?') }}', body: '{{ __('Viewers will be taken off air and the glimpse will be saved.') }}', confirm: '{{ __('End stream') }}', run: () => $wire.endStream() })">{{ __('End stream') }}</flux:button>
                    @else
                        <flux:button size="sm" variant="ghost" icon="trash" x-on:click="askConfirm({ title: '{{ __('Remove this broadcast?') }}', body: '{{ __('Its stream key will stop working.') }}', confirm: '{{ __('Remove') }}', run: () => $wire.discardIdle() })">{{ __('Remove') }}</flux:button>
                    @endif
                </div>
            </div>

            <div class="mt-8 grid gap-6 lg:grid-cols-5">
                {{-- Encoder settings --}}
                <div class="space-y-5 lg:col-span-3">
                    <flux:heading size="lg" level="3">{{ __('Connect your encoder') }}</flux:heading>

                    <div x-data="{ done: false }" class="space-y-2">
                        <p class="font-display text-xs font-semibold tracking-[0.14em] text-night-500 uppercase dark:text-night-400">{{ __('Server URL') }}</p>
                        <div class="flex items-center gap-2 rounded-xl bg-zinc-50 p-2 ps-4 ring-1 ring-night-950/5 dark:bg-white/[0.03] dark:ring-white/10">
                            <code class="min-w-0 flex-1 truncate font-mono text-sm">{{ $serverUrl }}</code>
                            <flux:button size="sm" x-on:click="navigator.clipboard.writeText(@js($serverUrl)); done = true; setTimeout(() => done = false, 1500)">
                                <span x-show="! done">{{ __('Copy') }}</span>
                                <span x-show="done" x-cloak>{{ __('Copied') }}</span>
                            </flux:button>
                        </div>
                    </div>

                    <div x-data="{ done: false }" class="space-y-2">
                        <p class="font-display text-xs font-semibold tracking-[0.14em] text-night-500 uppercase dark:text-night-400">{{ __('Stream key') }}</p>
                        <div class="flex items-center gap-2 rounded-xl bg-zinc-50 p-2 ps-4 ring-1 ring-night-950/5 dark:bg-white/[0.03] dark:ring-white/10">
                            <code class="min-w-0 flex-1 truncate font-mono text-sm">{{ $showKey ? $broadcast->stream_key : str_repeat('•', 28) }}</code>
                            <flux:button size="sm" variant="ghost" wire:click="toggleKey">{{ $showKey ? __('Hide') : __('Show') }}</flux:button>
                            <flux:button size="sm" x-on:click="navigator.clipboard.writeText(@js($broadcast->stream_key)); done = true; setTimeout(() => done = false, 1500)">
                                <span x-show="! done">{{ __('Copy') }}</span>
                                <span x-show="done" x-cloak>{{ __('Copied') }}</span>
                            </flux:button>
                        </div>
                        <p class="text-sm text-night-600 dark:text-night-300">{{ __('Keep the key private. Anyone with it can publish to this broadcast.') }}</p>
                        @unless ($broadcast->isLive())
                            <button type="button" x-on:click="askConfirm({ title: '{{ __('Create a new key?') }}', body: '{{ __('The old key will stop working.') }}', confirm: '{{ __('Create key') }}', run: () => $wire.regenerateKey() })" class="link-arrow text-sm">{{ __('Generate a new key') }}</button>
                        @endunless
                    </div>

                    <div class="grid gap-4 rounded-2xl bg-zinc-50 p-5 text-sm leading-relaxed text-night-700 ring-1 ring-night-950/5 dark:bg-white/[0.03] dark:text-night-300 dark:ring-white/10">
                        <p><span class="font-semibold text-night-950 dark:text-white">OBS:</span> {{ __('Settings, Stream, Service "Custom", then paste the server URL and stream key. Start Streaming.') }}</p>
                        <p><span class="font-semibold text-night-950 dark:text-white">vMix:</span> {{ __('Add Output, Custom RTMP. Paste the server URL as the destination and the stream key as the key.') }}</p>
                    </div>
                </div>

                {{-- Status --}}
                <div class="lg:col-span-2">
                    @if ($broadcast->isLive())
                        <div class="rounded-2xl bg-brand-600 p-6 text-white shadow-lg shadow-brand-600/25">
                            <p class="flex items-center gap-2 font-display text-xs font-semibold tracking-[0.18em] uppercase">
                                <span class="size-2.5 animate-pulse rounded-full bg-white" aria-hidden="true"></span>
                                {{ __('On air') }}
                            </p>
                            <p class="mt-3 font-display text-3xl font-semibold tabular-nums">{{ $broadcast->started_at?->diffForHumans(null, true) }}</p>
                            <p class="mt-1 text-sm text-white/80">{{ __('Live for') }}</p>
                            <a href="{{ route('live') }}" target="_blank" rel="noopener" class="mt-6 inline-flex items-center gap-1.5 text-sm font-semibold underline underline-offset-4">{{ __('Open the live page') }} <flux:icon.arrow-up-right variant="micro" /></a>
                        </div>
                    @else
                        <div class="flex h-full flex-col justify-center rounded-2xl border border-dashed border-zinc-300 p-6 text-center dark:border-white/15">
                            <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-zinc-100 dark:bg-white/[0.06]">
                                <span class="size-3 animate-pulse rounded-full bg-night-400" aria-hidden="true"></span>
                            </span>
                            <p class="mt-4 font-display font-semibold">{{ __('Waiting for signal') }}</p>
                            <p class="mt-2 text-sm text-night-600 dark:text-night-300">{{ __('This page switches to On air as soon as your encoder connects. When the stream stops, the broadcast moves to past broadcasts.') }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- Comments --}}
        <section class="app-card">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <flux:heading size="lg" level="2">{{ __('Live comments') }}</flux:heading>
                <span class="text-sm text-night-500">{{ trans_choice(':count comment|:count comments', $this->comments->count(), ['count' => $this->comments->count()]) }}</span>
            </div>
            <flux:subheading class="mb-5">{{ __('Comments from the live page. They are removed when the broadcast ends.') }}</flux:subheading>

            <ol class="divide-y divide-night-950/5 dark:divide-white/10">
                @forelse ($this->comments as $comment)
                    <li wire:key="comment-{{ $comment->id }}" class="flex items-start gap-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="text-sm">
                                <span class="font-display font-semibold">{{ $comment->name }}</span>
                                <span class="ms-2 text-xs text-night-500">{{ $comment->created_at->format('H:i') }}</span>
                            </p>
                            <p class="mt-0.5 break-words text-night-700 dark:text-night-200">{{ $comment->body }}</p>
                        </div>
                        <flux:button size="sm" variant="ghost" icon="trash" x-on:click="askConfirm({ title: '{{ __('Delete this comment?') }}', confirm: '{{ __('Delete') }}', run: () => $wire.deleteComment({{ $comment->id }}) })" :aria-label="__('Delete comment')" />
                    </li>
                @empty
                    <li class="py-10 text-center text-night-600 dark:text-night-300">
                        {{ $broadcast->isLive() ? __('No comments yet.') : __('Comments appear here while the broadcast is on air.') }}
                    </li>
                @endforelse
            </ol>
        </section>
    @else
        <section class="app-card flex flex-col items-center px-6 py-16 text-center">
            <span class="flex size-14 items-center justify-center rounded-2xl bg-brand-500/10 text-brand-600 dark:text-brand-400">
                <flux:icon.video-camera variant="outline" class="size-7" />
            </span>
            <flux:heading size="lg" level="2" class="mt-5">{{ __('No broadcast in progress') }}</flux:heading>
            <flux:subheading class="max-w-md">{{ __('Create a broadcast to get a server URL and stream key for OBS or vMix.') }}</flux:subheading>
            <flux:modal.trigger name="new-broadcast">
                <flux:button class="mt-6" variant="primary" icon="plus">{{ __('New broadcast') }}</flux:button>
            </flux:modal.trigger>
        </section>
    @endif

    {{-- Past broadcasts --}}
    <section class="mt-12">
        <flux:heading size="lg" level="2">{{ __('Past broadcasts') }}</flux:heading>
        <flux:subheading class="mb-6">{{ __('The live page shows each glimpse, with a link to the full broadcast on YouTube.') }}</flux:subheading>

        <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($this->past as $past)
                <article wire:key="past-{{ $past->id }}" class="overflow-hidden rounded-2xl bg-white ring-1 ring-night-950/5 dark:bg-night-850 dark:ring-white/10">
                    @if ($past->glimpseUrl())
                        <video src="{{ $past->glimpseUrl() }}" controls preload="metadata" class="aspect-video w-full bg-night-950"></video>
                    @else
                        <div class="flex aspect-video items-center justify-center bg-night-950 text-sm text-night-400">
                            {{ $past->ended_at?->gt(now()->subMinutes(5)) ? __('Preparing glimpse...') : __('No glimpse') }}
                        </div>
                    @endif

                    <div class="p-5">
                        <p class="truncate font-display font-semibold">{{ $past->title }}</p>
                        <p class="text-sm text-night-600 dark:text-night-300">{{ $past->ended_at?->format('j M Y, H:i') }}</p>

                        <div class="mt-4 flex flex-wrap gap-2">
                            @if ($past->youtube_url)
                                <flux:button size="sm" variant="primary" icon="arrow-top-right-on-square" :href="$past->youtube_url" target="_blank">{{ __('Watch on YouTube') }}</flux:button>
                            @else
                                <flux:badge size="sm" color="amber">{{ __('Add the YouTube link') }}</flux:badge>
                            @endif
                            <flux:button size="sm" wire:click="startEdit({{ $past->id }})">{{ __('Edit') }}</flux:button>
                            <flux:button size="sm" variant="ghost" icon="trash" x-on:click="askConfirm({ title: '{{ __('Delete this broadcast and its glimpse?') }}', confirm: '{{ __('Delete') }}', run: () => $wire.deletePast({{ $past->id }}) })" :aria-label="__('Delete broadcast')" />
                        </div>
                    </div>
                </article>
            @empty
                <p class="col-span-full rounded-2xl border border-dashed border-zinc-300 px-6 py-12 text-center text-night-600 dark:border-white/15 dark:text-night-300">
                    {{ __('Finished broadcasts will appear here.') }}
                </p>
            @endforelse
        </div>
    </section>

    {{-- New broadcast --}}
    <flux:modal name="new-broadcast" class="md:w-[32rem]">
        <form wire:submit="create" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('New broadcast') }}</flux:heading>
                <flux:subheading>{{ __('You will get the server URL and stream key straight after.') }}</flux:subheading>
            </div>
            <flux:input wire:model="title" :label="__('Title')" required maxlength="150" />
            <flux:textarea wire:model="description" :label="__('Description')" rows="3" maxlength="1000" />
            <flux:input wire:model="youtube_url" type="url" :label="__('YouTube link')" :description="__('Can be added after the broadcast.')" placeholder="https://www.youtube.com/watch?v=" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">{{ __('Cancel') }}</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">{{ __('Create broadcast') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Edit --}}
    <flux:modal name="edit-broadcast" class="md:w-[32rem]">
        <form wire:submit="saveEdit" class="space-y-6">
            <flux:heading size="lg">{{ __('Edit broadcast') }}</flux:heading>
            <flux:input wire:model="editTitle" :label="__('Title')" required maxlength="150" />
            <flux:input wire:model="editYoutube" type="url" :label="__('YouTube link')" placeholder="https://www.youtube.com/watch?v=" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">{{ __('Cancel') }}</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
