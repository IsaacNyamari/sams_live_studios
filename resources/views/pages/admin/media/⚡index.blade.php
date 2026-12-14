<?php

use App\Models\Media;
use App\Services\Media\ImageOptimizer;
use App\Services\Media\ImageValidationException;
use App\Services\Media\MediaInUseException;
use App\Services\Media\MediaLibrary;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new #[Title('Media library')] class extends Component {
    use WithFileUploads, WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'all')]
    public string $filter = 'all';

    public ?int $selectedId = null;

    public string $alt_text = '';

    public string $title = '';

    public string $caption = '';

    /** @var mixed Livewire temporary upload for "Replace" */
    public $replacement = null;

    /** @var list<array{type: string, label: string, url: string|null}> */
    public array $blockingUsages = [];

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    #[On('media-uploaded')]
    public function refreshAfterUpload(): void
    {
        $this->resetPage();
        unset($this->items);
    }

    #[Computed]
    public function items()
    {
        $query = Media::query();

        match ($this->filter) {
            'unused' => $query->unused(),
            'failed' => $query->where('status', Media::STATUS_FAILED),
            'processing' => $query->whereIn('status', [Media::STATUS_PENDING, Media::STATUS_PROCESSING]),
            'trashed' => $query->onlyTrashed(),
            default => null,
        };

        return $query->search($this->search)->latest('id')->paginate(30);
    }

    #[Computed]
    public function selected(): ?Media
    {
        return $this->selectedId ? Media::withTrashed()->find($this->selectedId) : null;
    }

    #[Computed]
    public function usages()
    {
        return $this->selected ? app(MediaLibrary::class)->usages($this->selected) : collect();
    }

    public function open(int $id): void
    {
        $media = Media::withTrashed()->findOrFail($id);
        $this->selectedId = $media->id;
        $this->alt_text = (string) $media->alt_text;
        $this->title = (string) $media->title;
        $this->caption = (string) $media->caption;
        $this->blockingUsages = [];
        $this->resetValidation();
        unset($this->selected, $this->usages);

        Flux::modal('media-details')->show();
    }

    public function save(): void
    {
        $this->authorize('media.edit');

        $data = $this->validate([
            'alt_text' => ['nullable', 'string', 'max:250'],
            'title' => ['nullable', 'string', 'max:200'],
            'caption' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->selected?->update(array_map(fn ($v) => $v === '' ? null : $v, $data));
        Flux::toast(variant: 'success', text: __('Details saved.'));
    }

    public function updatedReplacement(MediaLibrary $library): void
    {
        $this->authorize('media.upload');
        $this->authorize('media.edit');

        $media = $this->selected;
        if (! $media || $media->trashed() || ! $this->replacement) {
            return;
        }

        try {
            $library->replace($media, $this->replacement);
            $media->refresh();
            $media->status === Media::STATUS_FAILED
                ? Flux::toast(variant: 'danger', text: $media->error ?? __('Processing failed.'))
                : Flux::toast(variant: 'success', text: __('Image replaced. Every page using it now shows the new image.'));
        } catch (ImageValidationException $e) {
            $this->addError('replacement', $e->getMessage());
        } finally {
            $this->replacement?->delete();
            $this->replacement = null;
            unset($this->selected, $this->items);
        }
    }

    public function reprocess(MediaLibrary $library): void
    {
        $this->authorize('media.edit');

        if ($media = $this->selected) {
            $library->dispatchProcessing($media);
            $media->refresh();
            Flux::toast(
                variant: $media->status === Media::STATUS_FAILED ? 'danger' : 'success',
                text: $media->status === Media::STATUS_FAILED ? ($media->error ?? __('Processing failed.')) : __('Image reprocessed.'),
            );
            unset($this->selected, $this->items);
        }
    }

    public function delete(MediaLibrary $library): void
    {
        $this->authorize('media.delete');

        $media = $this->selected;
        if (! $media) {
            return;
        }

        try {
            $library->delete($media);
            Flux::modal('media-details')->close();
            Flux::toast(variant: 'success', text: __('Moved to trash. It will be purged after :days days.', ['days' => config('images.trash_retention_days')]));
            $this->selectedId = null;
            unset($this->items);
        } catch (MediaInUseException $e) {
            $this->blockingUsages = $e->usages->all();
        }
    }

    public function forceDelete(MediaLibrary $library): void
    {
        $this->authorize('media.force-delete');

        if ($media = $this->selected) {
            $library->forceDelete($media);
            Flux::modal('media-details')->close();
            Flux::modal('confirm-force-delete')->close();
            Flux::toast(variant: 'success', text: __('Image permanently deleted and removed from all content.'));
            $this->selectedId = null;
            $this->blockingUsages = [];
            unset($this->items);
        }
    }

    public function restore(MediaLibrary $library): void
    {
        $this->authorize('media.delete');

        if ($media = $this->selected) {
            $library->restore($media);
            Flux::toast(variant: 'success', text: __('Image restored.'));
            unset($this->selected, $this->items);
        }
    }

    #[Computed]
    public function hasPending(): bool
    {
        return Media::whereIn('status', [Media::STATUS_PENDING, Media::STATUS_PROCESSING])->exists();
    }
}; ?>

<section class="w-full space-y-6" @if ($this->hasPending) wire:poll.5s @endif>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Media library') }}</flux:heading>
            <flux:subheading>{{ __('Every image used across the site. Uploads are validated, resized and converted to WebP automatically.') }}</flux:subheading>
        </div>
    </div>

    @can('media.upload')
        <livewire:media-uploader target="library" />
    @endcan

    <div class="flex flex-wrap items-center gap-3">
        <div class="min-w-60 flex-1">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('Search by file name, title, alt text or caption…')" />
        </div>
        <flux:select wire:model.live="filter" class="max-w-48">
            <flux:select.option value="all">{{ __('All images') }}</flux:select.option>
            <flux:select.option value="unused">{{ __('Unused') }}</flux:select.option>
            <flux:select.option value="processing">{{ __('Processing') }}</flux:select.option>
            <flux:select.option value="failed">{{ __('Failed') }}</flux:select.option>
            <flux:select.option value="trashed">{{ __('Trash') }}</flux:select.option>
        </flux:select>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6">
        @forelse ($this->items as $media)
            <button type="button" wire:key="media-{{ $media->id }}" wire:click="open({{ $media->id }})"
                    class="group overflow-hidden rounded-xl border border-zinc-200 bg-white text-start transition hover:shadow-md focus-visible:outline-2 focus-visible:outline-accent dark:border-zinc-700 dark:bg-zinc-900">
                <div class="relative aspect-[4/3] bg-zinc-100 dark:bg-zinc-800">
                    @if ($media->isReady())
                        <img src="{{ $media->url('thumb') }}" alt="{{ $media->altText() }}" loading="lazy" decoding="async"
                             width="{{ $media->variantSize('thumb')['width'] }}" height="{{ $media->variantSize('thumb')['height'] }}"
                             class="size-full object-cover {{ $media->trashed() ? 'opacity-40 grayscale' : '' }}">
                    @else
                        <div class="flex size-full items-center justify-center text-xs {{ $media->status === 'failed' ? 'text-red-600' : 'text-zinc-500' }}">
                            {{ $media->status === 'failed' ? __('Processing failed') : __('Optimizing…') }}
                        </div>
                    @endif
                    @if ($media->is_animated)
                        <span class="absolute start-1.5 top-1.5 rounded bg-black/60 px-1.5 py-0.5 text-[10px] font-semibold text-white">GIF</span>
                    @endif
                </div>
                <div class="space-y-0.5 p-2">
                    <p class="truncate text-xs font-medium text-zinc-800 dark:text-zinc-100">{{ $media->title ?: $media->original_filename }}</p>
                    <p class="text-[11px] text-zinc-500">
                        @if ($media->width) {{ $media->width }}×{{ $media->height }} · @endif
                        {{ $media->size ? ImageOptimizer::humanBytes($media->size) : ImageOptimizer::humanBytes($media->original_size) }}
                    </p>
                </div>
            </button>
        @empty
            <div class="col-span-full rounded-xl border border-dashed border-zinc-300 py-16 text-center dark:border-zinc-700">
                <flux:icon.photo class="mx-auto size-8 text-zinc-400" />
                <flux:text class="mt-2">{{ $filter === 'trashed' ? __('Trash is empty.') : __('No images yet. Upload some above.') }}</flux:text>
            </div>
        @endforelse
    </div>

    {{ $this->items->links() }}

    <flux:modal name="media-details" class="w-full max-w-4xl">
        @if ($media = $this->selected)
            <div class="grid gap-6 md:grid-cols-5">
                <div class="space-y-3 md:col-span-3">
                    <div class="flex items-center justify-center overflow-hidden rounded-lg bg-[repeating-conic-gradient(#e4e4e7_0_25%,#fff_0_50%)] bg-[length:16px_16px] dark:bg-zinc-800 dark:bg-none">
                        @if ($media->isReady())
                            <picture>
                                @if ($media->hasWebp())<source type="image/webp" srcset="{{ $media->url('medium', 'webp') }}">@endif
                                <img src="{{ $media->is_animated ? $media->masterUrl() : $media->url('medium') }}" alt="{{ $media->altText() }}" class="max-h-[55vh] w-auto">
                            </picture>
                        @else
                            <div class="p-12 text-sm text-zinc-500">{{ $media->status === 'failed' ? __('Processing failed') : __('Optimizing…') }}</div>
                        @endif
                    </div>

                    <dl class="grid grid-cols-2 gap-x-4 gap-y-1 text-xs">
                        <dt class="text-zinc-500">{{ __('Status') }}</dt>
                        <dd><flux:badge size="sm" :color="match($media->status) { 'ready' => 'green', 'failed' => 'red', default => 'amber' }">{{ ucfirst($media->status) }}</flux:badge> @if ($media->trashed()) <flux:badge size="sm" color="zinc">{{ __('In trash') }}</flux:badge> @endif</dd>
                        <dt class="text-zinc-500">{{ __('Optimized size') }}</dt>
                        <dd>{{ $media->width }}×{{ $media->height }} · {{ $media->size ? ImageOptimizer::humanBytes($media->size) : '—' }}</dd>
                        <dt class="text-zinc-500">{{ __('Original upload') }}</dt>
                        <dd>{{ $media->original_filename }} · {{ ImageOptimizer::humanBytes($media->original_size) }}</dd>
                        <dt class="text-zinc-500">{{ __('Type') }}</dt>
                        <dd>{{ $media->mime_type }}{{ $media->has_alpha ? ' · '.__('transparent') : '' }}{{ $media->is_animated ? ' · '.__('animated') : '' }}</dd>
                        @foreach ($media->variants ?? [] as $name => $formats)
                            <dt class="text-zinc-500">{{ ucfirst($name) }}</dt>
                            <dd>
                                {{ $formats['fallback']['width'] }}×{{ $formats['fallback']['height'] }} ·
                                @foreach ($formats as $fmt => $v)
                                    <a href="{{ \Illuminate\Support\Facades\Storage::disk($media->disk)->url($v['path']) }}" target="_blank" class="underline">{{ $fmt === 'webp' ? 'WebP' : strtoupper(pathinfo($v['path'], PATHINFO_EXTENSION)) }}</a> {{ ImageOptimizer::humanBytes($v['size']) }}@if (! $loop->last), @endif
                                @endforeach
                            </dd>
                        @endforeach
                        <dt class="text-zinc-500">{{ __('Uploaded') }}</dt>
                        <dd>{{ $media->created_at?->diffForHumans() }}{{ $media->uploader ? ' · '.$media->uploader->name : '' }}</dd>
                    </dl>

                    @if ($media->error)
                        <flux:callout variant="danger" icon="exclamation-triangle" :heading="$media->error" />
                    @endif
                </div>

                <div class="space-y-5 md:col-span-2">
                    @can('media.edit')
                        <form wire:submit="save" class="space-y-3">
                            <flux:input wire:model="alt_text" :label="__('Alt text')" :description="__('Describe the image for screen readers and search engines.')" />
                            <flux:input wire:model="title" :label="__('Title')" />
                            <flux:textarea wire:model="caption" :label="__('Caption')" rows="2" />
                            <flux:button type="submit" variant="primary" size="sm">{{ __('Save details') }}</flux:button>
                        </form>
                    @endcan

                    <div>
                        <flux:heading size="sm">{{ __('Used in') }}</flux:heading>
                        @if ($this->usages->isEmpty())
                            <flux:text class="text-xs">{{ __('Not used anywhere. Safe to delete.') }}</flux:text>
                        @else
                            <ul class="mt-1 space-y-1 text-xs">
                                @foreach ($this->usages as $usage)
                                    <li>
                                        <span class="text-zinc-500">{{ $usage['type'] }}:</span>
                                        @if ($usage['url'])<a href="{{ $usage['url'] }}" wire:navigate class="underline">{{ $usage['label'] }}</a>@else{{ $usage['label'] }}@endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    @if ($blockingUsages)
                        <flux:callout variant="warning" icon="exclamation-triangle" :heading="__('This image is still in use, so it was not deleted.')">
                            <flux:callout.text>{{ __('Remove it from the content listed under "Used in" first, or permanently delete it, which also removes it from that content.') }}</flux:callout.text>
                        </flux:callout>
                    @endif

                    <div class="flex flex-wrap gap-2 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                        @if ($media->trashed())
                            @can('media.delete')
                                <flux:button size="sm" icon="arrow-uturn-left" wire:click="restore">{{ __('Restore') }}</flux:button>
                            @endcan
                        @else
                            @canany(['media.upload', 'media.edit'])
                                <div x-data class="inline-flex">
                                    <input type="file" class="hidden" accept="image/jpeg,image/png,image/webp,image/gif" wire:model="replacement" x-ref="replace" aria-label="{{ __('Replace image') }}">
                                    <flux:button size="sm" icon="arrow-path" x-on:click="$refs.replace.click()" wire:loading.attr="disabled" wire:target="replacement">{{ __('Replace…') }}</flux:button>
                                </div>
                                @if ($media->status !== 'ready')
                                    <flux:button size="sm" icon="cog-6-tooth" wire:click="reprocess">{{ __('Reprocess') }}</flux:button>
                                @endif
                            @endcanany
                            @can('media.delete')
                                <flux:button size="sm" variant="danger" icon="trash" wire:click="delete">{{ __('Delete') }}</flux:button>
                            @endcan
                        @endif
                        @can('media.force-delete')
                            <flux:modal.trigger name="confirm-force-delete">
                                <flux:button size="sm" variant="ghost" class="text-red-600">{{ __('Delete permanently…') }}</flux:button>
                            </flux:modal.trigger>
                        @endcan
                    </div>
                    <div wire:loading wire:target="replacement" class="text-xs text-zinc-500">{{ __('Uploading and optimizing…') }}</div>
                    @error('replacement') <flux:text class="text-xs text-red-600">{{ $message }}</flux:text> @enderror
                </div>
            </div>
        @endif
    </flux:modal>

    <flux:modal name="confirm-force-delete" class="max-w-md">
        <div class="space-y-4">
            <flux:heading size="lg">{{ __('Delete this image permanently?') }}</flux:heading>
            <flux:text>
                {{ __('The image and all its optimized versions will be removed from storage, and it will be taken out of every post, project, service, page and album that uses it (:count). This cannot be undone.', ['count' => $this->usages->count()]) }}
            </flux:text>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">{{ __('Cancel') }}</flux:button></flux:modal.close>
                <flux:button variant="danger" wire:click="forceDelete">{{ __('Delete permanently') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</section>
