<?php

use App\Models\Album;
use App\Models\AlbumImage;
use App\Models\Media;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Edit album')] class extends Component {
    #[Locked]
    public int $albumId;

    public string $title = '';

    public string $slug = '';

    public string $description = '';

    public bool $is_published = false;

    public ?string $published_at = null;

    /** @var list<int> AlbumImage ids selected for bulk actions */
    public array $selected = [];

    public ?int $moveTo = null;

    // Per-image editor.
    public ?int $editingId = null;

    public string $img_title = '';

    public string $img_caption = '';

    public string $img_description = '';

    public string $img_alt = '';

    public bool $img_published = true;

    public function mount(Album $album): void
    {
        $this->authorize('gallery.manage');

        $this->albumId = $album->id;
        $this->fill([
            'title' => $album->title,
            'slug' => $album->slug,
            'description' => (string) $album->description,
            'is_published' => $album->is_published,
            'published_at' => $album->published_at?->format('Y-m-d\TH:i'),
        ]);
    }

    #[Computed]
    public function album(): Album
    {
        return Album::with('cover')->findOrFail($this->albumId);
    }

    #[Computed]
    public function images()
    {
        return $this->album->images()->with('media')->get();
    }

    #[Computed]
    public function otherAlbums()
    {
        return Album::whereKeyNot($this->albumId)->orderBy('sort_order')->get(['id', 'title']);
    }

    public function saveAlbum(): void
    {
        $this->authorize('gallery.manage');

        $data = $this->validate([
            'title' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:160', 'alpha_dash', Rule::unique('albums', 'slug')->ignore($this->albumId)],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_published' => ['boolean'],
            'published_at' => ['nullable', 'date'],
        ]);

        $album = $this->album;
        if ($data['is_published'] !== $album->is_published) {
            $this->authorize('gallery.publish');
        }

        $album->update([
            'title' => $data['title'],
            'slug' => strtolower($data['slug']),
            'description' => $data['description'] ?: null,
            'is_published' => $data['is_published'],
            'published_at' => $data['published_at'] ?: ($data['is_published'] ? now() : null),
        ]);

        $this->published_at = $album->published_at?->format('Y-m-d\TH:i');
        unset($this->album);
        Flux::toast(variant: 'success', text: __('Album saved.'));
    }

    #[On('media-uploaded')]
    public function refreshImages(?int $albumId = null): void
    {
        unset($this->images, $this->album);
    }

    #[On('media-picked')]
    public function addFromLibrary(?string $target = null, array $ids = []): void
    {
        if ($target !== 'album-'.$this->albumId) {
            return;
        }
        $this->authorize('gallery.manage');

        $existing = AlbumImage::where('album_id', $this->albumId)->pluck('media_id')->all();
        $order = (int) AlbumImage::where('album_id', $this->albumId)->max('sort_order');
        $added = 0;

        foreach (Media::whereKey($ids)->where('status', Media::STATUS_READY)->get() as $media) {
            if (in_array($media->id, $existing, true)) {
                continue;
            }
            AlbumImage::create([
                'album_id' => $this->albumId,
                'media_id' => $media->id,
                'sort_order' => ++$order,
                'is_published' => filled($media->alt_text),
            ]);
            $added++;
        }

        Flux::modal('pick-album-images')->close();
        unset($this->images);
        Flux::toast(variant: 'success', text: trans_choice(':count image added (no copies made).|:count images added (no copies made).', $added, ['count' => $added]));
    }

    /** wire:sort handler. Renumbers sort_order 0..n for the whole album. */
    public function sort(int $id, int $position): void
    {
        $this->authorize('gallery.manage');

        $ids = AlbumImage::where('album_id', $this->albumId)->orderBy('sort_order')->orderBy('id')
            ->pluck('id')->reject(fn ($i) => $i === $id)->values()->all();
        array_splice($ids, max(0, $position), 0, [$id]);

        DB::transaction(function () use ($ids) {
            foreach ($ids as $order => $imageId) {
                AlbumImage::whereKey($imageId)->where('album_id', $this->albumId)->update(['sort_order' => $order]);
            }
        });

        unset($this->images);
    }

    protected function image(int $id): AlbumImage
    {
        return AlbumImage::where('album_id', $this->albumId)->with('media')->findOrFail($id);
    }

    public function edit(int $id): void
    {
        $image = $this->image($id);
        $this->editingId = $image->id;
        $this->img_title = (string) $image->title;
        $this->img_caption = (string) $image->caption;
        $this->img_description = (string) $image->description;
        $this->img_alt = (string) $image->media->alt_text;
        $this->img_published = $image->is_published;
        $this->resetValidation();

        Flux::modal('edit-image')->show();
    }

    public function saveImage(): void
    {
        $this->authorize('gallery.manage');

        $data = $this->validate([
            'img_alt' => ['required', 'string', 'max:250'],
            'img_title' => ['nullable', 'string', 'max:200'],
            'img_caption' => ['nullable', 'string', 'max:500'],
            'img_description' => ['nullable', 'string', 'max:2000'],
            'img_published' => ['boolean'],
        ], attributes: ['img_alt' => 'alt text']);

        $image = $this->image((int) $this->editingId);
        if ($data['img_published'] !== $image->is_published) {
            $this->authorize('gallery.publish');
        }

        DB::transaction(function () use ($image, $data) {
            // Alt text describes the image itself, so it lives on the shared Media.
            $image->media->update(['alt_text' => $data['img_alt']]);
            $image->update([
                'title' => $data['img_title'] ?: null,
                'caption' => $data['img_caption'] ?: null,
                'description' => $data['img_description'] ?: null,
                'is_published' => $data['img_published'],
            ]);
        });

        Flux::modal('edit-image')->close();
        unset($this->images);
        Flux::toast(variant: 'success', text: __('Image saved.'));
    }

    public function setCover(int $id): void
    {
        $this->authorize('gallery.manage');

        $image = $this->image($id);
        DB::transaction(function () use ($image) {
            AlbumImage::where('album_id', $this->albumId)->update(['is_cover' => false]);
            $image->update(['is_cover' => true]);
            Album::whereKey($this->albumId)->update(['cover_media_id' => $image->media_id]);
        });

        unset($this->images, $this->album);
        Flux::toast(variant: 'success', text: __('Cover image set.'));
    }

    public function togglePublished(int $id): void
    {
        $this->authorize('gallery.publish');

        $image = $this->image($id);
        if (! $image->is_published && blank($image->media->alt_text)) {
            Flux::toast(variant: 'warning', text: __('Add alt text before publishing this image.'));
            $this->edit($id);

            return;
        }

        $image->update(['is_published' => ! $image->is_published]);
        unset($this->images);
    }

    public function remove(int $id): void
    {
        $this->authorize('gallery.manage');

        $this->detach([$id]);
        Flux::toast(text: __('Removed from album. The image is still in the media library.'));
    }

    /** @param list<int> $ids */
    protected function detach(array $ids): void
    {
        DB::transaction(function () use ($ids) {
            $images = AlbumImage::where('album_id', $this->albumId)->whereKey($ids)->get();
            if ($images->pluck('media_id')->contains($this->album->cover_media_id)) {
                Album::whereKey($this->albumId)->update(['cover_media_id' => null]);
            }
            AlbumImage::whereKey($images->pluck('id'))->delete();
        });

        $this->selected = array_values(array_diff($this->selected, $ids));
        unset($this->images, $this->album);
    }

    public function toggleSelectAll(): void
    {
        $all = $this->images->pluck('id')->all();
        $this->selected = count($this->selected) === count($all) ? [] : $all;
    }

    public function bulkPublish(bool $publish): void
    {
        $this->authorize('gallery.publish');

        $query = AlbumImage::where('album_id', $this->albumId)->whereKey($this->selected);
        $skipped = 0;

        if ($publish) {
            $skipped = (clone $query)->whereHas('media', fn ($q) => $q->where(fn ($w) => $w->whereNull('alt_text')->orWhere('alt_text', '')))->count();
            $query->whereHas('media', fn ($q) => $q->whereNotNull('alt_text')->where('alt_text', '!=', ''));
        }

        $count = $query->update(['is_published' => $publish]);
        unset($this->images);

        Flux::toast(
            variant: $skipped ? 'warning' : 'success',
            text: ($publish ? __(':count published.', ['count' => $count]) : __(':count unpublished.', ['count' => $count]))
                .($skipped ? ' '.__(':count skipped: add alt text first.', ['count' => $skipped]) : ''),
        );
    }

    public function bulkRemove(): void
    {
        $this->authorize('gallery.manage');

        $count = count($this->selected);
        $this->detach($this->selected);
        Flux::toast(text: __(':count removed from album. Images remain in the media library.', ['count' => $count]));
    }

    public function bulkMove(): void
    {
        $this->authorize('gallery.manage');

        $target = Album::whereKeyNot($this->albumId)->findOrFail($this->moveTo);
        $images = AlbumImage::where('album_id', $this->albumId)->whereKey($this->selected)->orderBy('sort_order')->get();
        $existing = AlbumImage::where('album_id', $target->id)->pluck('media_id')->all();
        $order = (int) AlbumImage::where('album_id', $target->id)->max('sort_order');

        DB::transaction(function () use ($images, $existing, $target, &$order) {
            foreach ($images as $image) {
                if (in_array($image->media_id, $existing, true)) {
                    continue; // already in the target album; just leaves this one
                }
                AlbumImage::create([
                    ...$image->only(['media_id', 'title', 'caption', 'description', 'is_published']),
                    'album_id' => $target->id,
                    'sort_order' => ++$order,
                    'is_cover' => false,
                ]);
            }
        });
        $this->detach($images->pluck('id')->all());

        $this->moveTo = null;
        Flux::modal('move-images')->close();
        Flux::toast(variant: 'success', text: __('Moved to “:album”.', ['album' => $target->title]));
    }
}; ?>

<section class="w-full space-y-8">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:breadcrumbs class="mb-2">
                <flux:breadcrumbs.item :href="route('admin.gallery.index')" wire:navigate>{{ __('Gallery') }}</flux:breadcrumbs.item>
                <flux:breadcrumbs.item>{{ $this->album->title }}</flux:breadcrumbs.item>
            </flux:breadcrumbs>
            <flux:heading size="xl" level="1">{{ $this->album->title }}</flux:heading>
        </div>
        <flux:button size="sm" icon="eye" :href="route('gallery.show', $this->album->slug)" target="_blank">
            {{ $this->album->isPubliclyVisible() ? __('View public page') : __('Preview draft') }}
        </flux:button>
    </div>

    <form wire:submit="saveAlbum" class="grid gap-4 rounded-xl border border-zinc-200 p-5 md:grid-cols-2 dark:border-zinc-700">
        <flux:input wire:model="title" :label="__('Title')" required />
        <flux:input wire:model="slug" :label="__('URL slug')" :description="'/gallery/'.$slug" required />
        <div class="md:col-span-2">
            <flux:textarea wire:model="description" :label="__('Description')" rows="3" />
        </div>
        @can('gallery.publish')
            <flux:switch wire:model="is_published" :label="__('Published')" />
            <flux:input type="datetime-local" wire:model="published_at" :label="__('Publish date')" :description="__('Optional. Leave empty to publish now.')" />
        @endcan
        <div class="md:col-span-2">
            <flux:button type="submit" variant="primary">{{ __('Save album') }}</flux:button>
        </div>
    </form>

    <div class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <flux:heading size="lg">{{ __('Add images') }}</flux:heading>
            <flux:modal.trigger name="pick-album-images">
                <flux:button size="sm" icon="photo">{{ __('Select from media library') }}</flux:button>
            </flux:modal.trigger>
        </div>
        @can('media.upload')
            <livewire:media-uploader :album-id="$this->albumId" :key="'album-uploader-'.$this->albumId" />
        @endcan
    </div>

    <div class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <flux:heading size="lg">
                {{ __('Images') }} <span class="text-sm font-normal text-zinc-500">({{ $this->images->count() }}) · {{ __('drag to reorder') }}</span>
            </flux:heading>
            @if ($this->images->isNotEmpty())
                <div class="flex flex-wrap items-center gap-2">
                    <flux:button size="xs" variant="ghost" wire:click="toggleSelectAll">
                        {{ count($selected) === $this->images->count() ? __('Clear selection') : __('Select all') }}
                    </flux:button>
                    @if (count($selected))
                        <span class="text-xs text-zinc-500">{{ __(':count selected', ['count' => count($selected)]) }}</span>
                        @can('gallery.publish')
                            <flux:button size="xs" wire:click="bulkPublish(true)">{{ __('Publish') }}</flux:button>
                            <flux:button size="xs" wire:click="bulkPublish(false)">{{ __('Unpublish') }}</flux:button>
                        @endcan
                        @if ($this->otherAlbums->isNotEmpty())
                            <flux:modal.trigger name="move-images"><flux:button size="xs">{{ __('Move to album…') }}</flux:button></flux:modal.trigger>
                        @endif
                        <flux:button size="xs" variant="danger" x-on:click="askConfirm({ title: '{{ __('Remove the selected images?') }}', body: '{{ __('They leave this album and stay in the media library.') }}', confirm: '{{ __('Remove') }}', run: () => $wire.bulkRemove() })">{{ __('Remove') }}</flux:button>
                    @endif
                </div>
            @endif
        </div>

        @if ($this->images->isEmpty())
            <div class="rounded-xl border border-dashed border-zinc-300 py-12 text-center dark:border-zinc-700">
                <flux:text>{{ __('This album is empty. Upload images above or select them from the media library.') }}</flux:text>
            </div>
        @else
            <ul wire:sort="sort" class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
                @foreach ($this->images as $image)
                    @php($media = $image->media)
                    <li wire:key="ai-{{ $image->id }}" wire:sort:item="{{ $image->id }}"
                        class="group relative cursor-grab overflow-hidden rounded-xl border bg-white dark:bg-zinc-900 {{ in_array($image->id, $selected, true) ? 'border-accent ring-2 ring-accent' : 'border-zinc-200 dark:border-zinc-700' }}">
                        <div class="relative aspect-square bg-zinc-100 dark:bg-zinc-800">
                            @if ($media->isReady())
                                <img src="{{ $media->url('thumb') }}" alt="{{ $media->altText() }}" loading="lazy" decoding="async" class="size-full object-cover {{ $image->is_published ? '' : 'opacity-50' }}">
                            @else
                                <div class="flex size-full items-center justify-center text-xs text-zinc-500">{{ $media->status === 'failed' ? __('Processing failed') : __('Optimizing…') }}</div>
                            @endif
                            <label class="absolute start-2 top-2 rounded bg-white/90 p-1 dark:bg-zinc-900/90" wire:sort:ignore>
                                <input type="checkbox" value="{{ $image->id }}" wire:model.live="selected" class="size-4 accent-current" aria-label="{{ __('Select image') }}">
                            </label>
                            <div class="absolute end-2 top-2 flex flex-col items-end gap-1">
                                @if ($image->is_cover || $this->album->cover_media_id === $image->media_id)
                                    <flux:badge size="sm" color="amber" icon="star">{{ __('Cover') }}</flux:badge>
                                @endif
                                @unless ($image->is_published)
                                    <flux:badge size="sm" color="zinc">{{ __('Hidden') }}</flux:badge>
                                @endunless
                                @if (blank($media->alt_text))
                                    <flux:badge size="sm" color="red">{{ __('No alt text') }}</flux:badge>
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center justify-between gap-1 p-2" wire:sort:ignore>
                            <span class="truncate text-xs text-zinc-700 dark:text-zinc-200">{{ $image->displayTitle() ?: $media->original_filename }}</span>
                            <flux:dropdown position="bottom" align="end">
                                <flux:button size="xs" variant="ghost" icon="ellipsis-horizontal" :aria-label="__('Image actions')" />
                                <flux:menu>
                                    <flux:menu.item icon="pencil-square" wire:click="edit({{ $image->id }})">{{ __('Edit details') }}</flux:menu.item>
                                    <flux:menu.item icon="star" wire:click="setCover({{ $image->id }})">{{ __('Set as cover') }}</flux:menu.item>
                                    @can('gallery.publish')
                                        <flux:menu.item :icon="$image->is_published ? 'eye-slash' : 'eye'" wire:click="togglePublished({{ $image->id }})">{{ $image->is_published ? __('Unpublish') : __('Publish') }}</flux:menu.item>
                                    @endcan
                                    <flux:menu.separator />
                                    <flux:menu.item icon="x-mark" variant="danger" wire:click="remove({{ $image->id }})">{{ __('Remove from album') }}</flux:menu.item>
                                </flux:menu>
                            </flux:dropdown>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <flux:modal name="pick-album-images" class="w-full max-w-4xl">
        <div class="space-y-4">
            <flux:heading size="lg">{{ __('Select from media library') }}</flux:heading>
            <flux:text>{{ __('Images are reused, not copied. Images already in this album are skipped.') }}</flux:text>
            <livewire:media-picker :target="'album-'.$this->albumId" :multiple="true" :key="'album-picker-'.$this->albumId" lazy />
        </div>
    </flux:modal>

    <flux:modal name="edit-image" class="w-full max-w-2xl">
        @if ($editingId && ($editing = $this->images->firstWhere('id', $editingId)))
            <form wire:submit="saveImage" class="grid gap-5 md:grid-cols-5">
                <div class="md:col-span-2">
                    <img src="{{ $editing->media->url('medium') }}" alt="" class="w-full rounded-lg">
                    <p class="mt-2 text-xs text-zinc-500">{{ $editing->media->width }}×{{ $editing->media->height }} · {{ App\Services\Media\ImageOptimizer::humanBytes((int) $editing->media->size) }}</p>
                </div>
                <div class="space-y-3 md:col-span-3">
                    <flux:heading size="lg">{{ __('Image details') }}</flux:heading>
                    <flux:input wire:model="img_alt" :label="__('Alt text (required)')" :description="__('Describes the image for screen readers. Shared wherever this image is used.')" required />
                    <flux:input wire:model="img_title" :label="__('Title')" :placeholder="$editing->media->title" />
                    <flux:input wire:model="img_caption" :label="__('Caption')" :placeholder="$editing->media->caption ?: __('Shown under the photo in the lightbox')" />
                    <flux:textarea wire:model="img_description" :label="__('Description (optional)')" rows="3" />
                    @can('gallery.publish')
                        <flux:switch wire:model="img_published" :label="__('Published')" />
                    @endcan
                    <flux:text class="text-xs">{{ __('Title, caption and description apply to this album only. Empty fields fall back to the media library values.') }}</flux:text>
                    <div class="flex justify-end gap-2">
                        <flux:modal.close><flux:button variant="ghost">{{ __('Cancel') }}</flux:button></flux:modal.close>
                        <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
                    </div>
                </div>
            </form>
        @endif
    </flux:modal>

    <flux:modal name="move-images" class="w-full max-w-md">
        <form wire:submit="bulkMove" class="space-y-4">
            <flux:heading size="lg">{{ __('Move :count image(s) to…', ['count' => count($selected)]) }}</flux:heading>
            <flux:select wire:model="moveTo" :placeholder="__('Choose an album')">
                @foreach ($this->otherAlbums as $other)
                    <flux:select.option :value="$other->id">{{ $other->title }}</flux:select.option>
                @endforeach
            </flux:select>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">{{ __('Cancel') }}</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary" :disabled="! $moveTo">{{ __('Move') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
