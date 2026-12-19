<?php

use App\Models\Album;
use App\Models\AlbumImage;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Gallery')] class extends Component {
    public bool $showTrashed = false;

    public string $title = '';

    public string $description = '';

    #[Computed]
    public function albums()
    {
        return Album::query()
            ->when($this->showTrashed, fn ($q) => $q->onlyTrashed())
            ->with('cover')
            ->withCount([
                'images',
                'images as published_images_count' => fn ($q) => $q->where('is_published', true),
            ])
            ->orderBy('sort_order')->orderBy('id')
            ->get();
    }

    public function create(): void
    {
        $this->authorize('gallery.manage');

        $data = $this->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $album = Album::create([
            ...$data,
            'slug' => Album::uniqueSlug($data['title']),
            'is_published' => false,
            'sort_order' => (int) Album::max('sort_order') + 1,
        ]);

        $this->redirectRoute('admin.gallery.albums.edit', $album->id, navigate: true);
    }

    /** wire:sort handler: persist the new public listing order. */
    public function sort(int $id, int $position): void
    {
        $this->authorize('gallery.manage');

        $ids = Album::orderBy('sort_order')->orderBy('id')->pluck('id')->reject(fn ($i) => $i === $id)->values()->all();
        array_splice($ids, max(0, $position), 0, [$id]);

        DB::transaction(function () use ($ids) {
            foreach ($ids as $order => $albumId) {
                Album::whereKey($albumId)->update(['sort_order' => $order]);
            }
        });

        unset($this->albums);
    }

    public function togglePublish(int $id): void
    {
        $this->authorize('gallery.publish');

        $album = Album::findOrFail($id);
        $album->update([
            'is_published' => ! $album->is_published,
            'published_at' => ! $album->is_published ? ($album->published_at ?? now()) : $album->published_at,
        ]);

        unset($this->albums);
        Flux::toast(variant: 'success', text: $album->is_published ? __('Album published.') : __('Album unpublished.'));
    }

    public function delete(int $id): void
    {
        $this->authorize('gallery.manage');

        Album::findOrFail($id)->delete();
        unset($this->albums);
        Flux::toast(text: __('Album moved to trash. Its images stay in the media library.'));
    }

    public function restore(int $id): void
    {
        $this->authorize('gallery.manage');

        Album::onlyTrashed()->findOrFail($id)->restore();
        unset($this->albums);
        Flux::toast(variant: 'success', text: __('Album restored.'));
    }

    public function destroy(int $id): void
    {
        $this->authorize('gallery.manage');

        $album = Album::onlyTrashed()->findOrFail($id);
        DB::transaction(function () use ($album) {
            // Only the album and its placements go; shared Media is never deleted here.
            AlbumImage::where('album_id', $album->id)->delete();
            $album->forceDelete();
        });

        unset($this->albums);
        Flux::toast(text: __('Album deleted permanently. Its images remain in the media library.'));
    }
}; ?>

<section class="w-full space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Gallery albums') }}</flux:heading>
            <flux:subheading>{{ __('Albums are the gallery\'s categories. Drag to set the order shown on the public gallery.') }}</flux:subheading>
        </div>
        <div class="flex gap-2">
            <flux:button size="sm" variant="ghost" :icon="$showTrashed ? 'arrow-left' : 'trash'" wire:click="$toggle('showTrashed')">
                {{ $showTrashed ? __('Back to albums') : __('Trash') }}
            </flux:button>
            @unless ($showTrashed)
                <flux:modal.trigger name="create-album">
                    <flux:button size="sm" variant="primary" icon="plus">{{ __('New album') }}</flux:button>
                </flux:modal.trigger>
            @endunless
        </div>
    </div>

    <ul class="divide-y divide-zinc-200 overflow-hidden rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700" @unless ($showTrashed) wire:sort="sort" @endunless>
        @forelse ($this->albums as $album)
            @php($cover = $album->cover ?? $album->images()->with('media')->first()?->media)
            <li wire:key="album-{{ $album->id }}" @unless ($showTrashed) wire:sort:item="{{ $album->id }}" @endunless class="flex items-center gap-4 bg-white p-3 dark:bg-zinc-900">
                @unless ($showTrashed)
                    <flux:icon.bars-3 class="size-5 shrink-0 cursor-grab text-zinc-400" aria-hidden="true" />
                @endunless
                <div class="size-16 shrink-0 overflow-hidden rounded-lg bg-zinc-100 dark:bg-zinc-800">
                    @if ($cover?->isReady())
                        <img src="{{ $cover->url('thumb') }}" alt="" loading="lazy" class="size-full object-cover">
                    @endif
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-medium text-zinc-900 dark:text-white">{{ $album->title }}</span>
                        @if ($album->is_published)
                            <flux:badge size="sm" color="green">{{ __('Published') }}</flux:badge>
                        @else
                            <flux:badge size="sm" color="zinc">{{ __('Draft') }}</flux:badge>
                        @endif
                    </div>
                    <p class="text-xs text-zinc-500">
                        {{ trans_choice(':count image|:count images', $album->images_count, ['count' => $album->images_count]) }}
                        · {{ __(':count published', ['count' => $album->published_images_count]) }}
                        · /gallery/{{ $album->slug }}
                    </p>
                </div>
                <div class="flex shrink-0 items-center gap-1" wire:sort:ignore>
                    @if ($showTrashed)
                        <flux:button size="sm" icon="arrow-uturn-left" wire:click="restore({{ $album->id }})">{{ __('Restore') }}</flux:button>
                        <flux:button size="sm" variant="danger" x-on:click="askConfirm({ title: '{{ __('Delete this album permanently?') }}', body: '{{ __('Its images stay in the media library.') }}', confirm: '{{ __('Delete') }}', run: () => $wire.destroy({{ $album->id }}) })">{{ __('Delete') }}</flux:button>
                    @else
                        @can('gallery.publish')
                            <flux:button size="sm" variant="ghost" wire:click="togglePublish({{ $album->id }})">{{ $album->is_published ? __('Unpublish') : __('Publish') }}</flux:button>
                        @endcan
                        <flux:button size="sm" variant="ghost" icon="eye" :href="route('gallery.show', $album->slug)" target="_blank" :aria-label="__('Preview')" />
                        <flux:button size="sm" icon="pencil-square" :href="route('admin.gallery.albums.edit', $album->id)" wire:navigate>{{ __('Edit') }}</flux:button>
                        <flux:button size="sm" variant="ghost" icon="trash" x-on:click="askConfirm({ title: '{{ __('Move this album to trash?') }}', confirm: '{{ __('Move to trash') }}', run: () => $wire.delete({{ $album->id }}) })" :aria-label="__('Delete')" />
                    @endif
                </div>
            </li>
        @empty
            <li class="bg-white py-16 text-center dark:bg-zinc-900">
                <flux:icon.rectangle-stack class="mx-auto size-8 text-zinc-400" />
                <flux:text class="mt-2">{{ $showTrashed ? __('Trash is empty.') : __('No albums yet. Create one for each real event, project or activity you want to show.') }}</flux:text>
            </li>
        @endforelse
    </ul>

    <flux:modal name="create-album" class="w-full max-w-lg">
        <form wire:submit="create" class="space-y-4">
            <flux:heading size="lg">{{ __('New album') }}</flux:heading>
            <flux:input wire:model="title" :label="__('Title')" required autofocus />
            <flux:textarea wire:model="description" :label="__('Description')" rows="3" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">{{ __('Cancel') }}</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">{{ __('Create and add images') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
