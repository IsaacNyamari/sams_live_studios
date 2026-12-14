<?php

use App\Models\Media;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/*
 * Browse the media library and pick existing images (reuse, no copies).
 * Emits `media-picked` with { target, ids }.
 */
new class extends Component {
    use WithPagination;

    #[Locked]
    public string $target = 'default';

    #[Locked]
    public bool $multiple = true;

    public string $search = '';

    /** @var list<int> */
    public array $selected = [];

    public function mount(string $target = 'default', bool $multiple = true): void
    {
        $this->authorize('media.view');
        $this->target = $target;
        $this->multiple = $multiple;
    }

    public function updatedSearch(): void
    {
        $this->resetPage(pageName: 'pick');
    }

    public function toggle(int $id): void
    {
        if (! $this->multiple) {
            $this->selected = [$id];

            return;
        }

        $this->selected = in_array($id, $this->selected, true)
            ? array_values(array_diff($this->selected, [$id]))
            : [...$this->selected, $id];
    }

    public function confirm(): void
    {
        $this->authorize('media.view');
        $ids = Media::query()->whereKey($this->selected)->where('status', Media::STATUS_READY)->pluck('id')->all();
        $ordered = array_values(array_filter($this->selected, fn ($id) => in_array($id, $ids, true)));

        $this->dispatch('media-picked', target: $this->target, ids: $ordered);
        $this->selected = [];
    }

    #[Computed]
    public function items()
    {
        return Media::query()
            ->where('status', Media::STATUS_READY)
            ->search($this->search)
            ->latest('id')
            ->paginate(24, pageName: 'pick');
    }
}; ?>

<div class="space-y-4">
    <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('Search by name, title or alt text…')" />

    <div class="grid grid-cols-3 gap-2 sm:grid-cols-4 md:grid-cols-6">
        @forelse ($this->items as $media)
            @php($isSelected = in_array($media->id, $selected, true))
            <button
                type="button"
                wire:key="pick-{{ $media->id }}"
                wire:click="toggle({{ $media->id }})"
                aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                class="group relative aspect-square overflow-hidden rounded-lg bg-zinc-100 ring-offset-2 dark:bg-zinc-800 dark:ring-offset-zinc-900 {{ $isSelected ? 'ring-2 ring-accent' : 'hover:opacity-90' }}"
            >
                <img src="{{ $media->url('thumb') }}" alt="{{ $media->altText() }}" loading="lazy" class="size-full object-cover">
                @if ($isSelected)
                    <span class="absolute end-1 top-1 rounded-full bg-accent p-0.5 text-white"><flux:icon.check variant="micro" /></span>
                @endif
                <span class="sr-only">{{ $media->title ?: $media->original_filename }}</span>
            </button>
        @empty
            <p class="col-span-full py-8 text-center text-sm text-zinc-500">{{ __('No images found.') }}</p>
        @endforelse
    </div>

    {{ $this->items->links() }}

    <div class="flex items-center justify-between gap-2">
        <flux:text>{{ trans_choice(':count image selected|:count images selected', count($selected), ['count' => count($selected)]) }}</flux:text>
        <flux:button variant="primary" wire:click="confirm" :disabled="count($selected) === 0">{{ __('Use selected') }}</flux:button>
    </div>
</div>
