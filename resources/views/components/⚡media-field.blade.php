<?php

use App\Models\Media;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Modelable;
use Livewire\Attributes\On;
use Livewire\Component;

/*
 * Image slot for any CMS form: <livewire:media-field wire:model="featured" label="…" />
 * Value: a media id (single) or an ordered list of ids (multiple).
 * Images come from a fresh upload (optimized automatically) or the library.
 */
new class extends Component {
    #[Modelable]
    public mixed $value = null;

    #[Locked]
    public bool $multiple = false;

    #[Locked]
    public string $label = 'Image';

    #[Locked]
    public ?string $description = null;

    public function mount(bool $multiple = false, string $label = 'Image', ?string $description = null): void
    {
        $this->multiple = $multiple;
        $this->label = $label;
        $this->description = $description;
    }

    public function target(): string
    {
        return 'media-field-'.$this->getId();
    }

    /** @return list<int> */
    protected function ids(): array
    {
        return array_values(array_filter(array_map('intval', (array) $this->value)));
    }

    /** @param list<int> $ids */
    protected function setIds(array $ids): void
    {
        $ids = array_values(array_unique($ids));
        $this->value = $this->multiple ? $ids : ($ids[0] ?? null);
    }

    #[On('media-picked')]
    #[On('media-uploaded')]
    public function receive(?string $target = null, array $ids = []): void
    {
        if ($target !== $this->target() || $ids === []) {
            return;
        }

        $ids = array_map('intval', $ids);
        $this->setIds($this->multiple ? [...$this->ids(), ...$ids] : [end($ids)]);
        Flux::modal('upload-'.$this->target())->close();
        Flux::modal('pick-'.$this->target())->close();
    }

    public function remove(int $id): void
    {
        $this->setIds(array_values(array_diff($this->ids(), [$id])));
    }

    public function sort(int $id, int $position): void
    {
        $ids = array_values(array_diff($this->ids(), [$id]));
        array_splice($ids, $position, 0, [$id]);
        $this->setIds($ids);
    }

    #[Computed]
    public function items()
    {
        $ids = $this->ids();

        return Media::query()->whereKey($ids)->get()->sortBy(fn ($m) => array_search($m->id, $ids, true))->values();
    }
}; ?>

<flux:field>
    <flux:label>{{ $label }}</flux:label>
    @if ($description)
        <flux:description>{{ $description }}</flux:description>
    @endif

    <div class="mt-2 flex flex-wrap items-start gap-3" @if ($multiple) wire:sort="sort" @endif>
        @foreach ($this->items as $media)
            <div wire:key="mf-{{ $media->id }}" @if ($multiple) wire:sort:item="{{ $media->id }}" @endif class="group relative size-28 overflow-hidden rounded-lg border border-zinc-200 bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 {{ $multiple ? 'cursor-grab' : '' }}">
                @if ($media->isReady())
                    <img src="{{ $media->url('thumb') }}" alt="{{ $media->altText() }}" loading="lazy" class="size-full object-cover">
                @else
                    <div class="flex size-full items-center justify-center p-2 text-center text-xs text-zinc-500">{{ $media->status === 'failed' ? __('Processing failed') : __('Optimizing…') }}</div>
                @endif
                <button type="button" wire:click="remove({{ $media->id }})" wire:sort:ignore class="absolute end-1 top-1 rounded-full bg-black/60 p-1 text-white opacity-0 transition group-hover:opacity-100 focus:opacity-100" aria-label="{{ __('Remove image') }}">
                    <flux:icon.x-mark variant="micro" />
                </button>
            </div>
        @endforeach

        @if ($multiple || $this->items->isEmpty())
            <div class="flex size-28 flex-col items-stretch justify-center gap-1.5 rounded-lg border border-dashed border-zinc-300 p-2 dark:border-zinc-600">
                @can('media.upload')
                    <flux:modal.trigger :name="'upload-'.$this->target()">
                        <flux:button size="xs" icon="arrow-up-tray">{{ __('Upload') }}</flux:button>
                    </flux:modal.trigger>
                @endcan
                <flux:modal.trigger :name="'pick-'.$this->target()">
                    <flux:button size="xs" icon="photo">{{ __('Library') }}</flux:button>
                </flux:modal.trigger>
            </div>
        @elseif (! $multiple)
            <div class="flex flex-col gap-1.5">
                @can('media.upload')
                    <flux:modal.trigger :name="'upload-'.$this->target()">
                        <flux:button size="xs" icon="arrow-path">{{ __('Replace with upload') }}</flux:button>
                    </flux:modal.trigger>
                @endcan
                <flux:modal.trigger :name="'pick-'.$this->target()">
                    <flux:button size="xs" icon="photo">{{ __('Choose another') }}</flux:button>
                </flux:modal.trigger>
            </div>
        @endif
    </div>

    @can('media.upload')
        <flux:modal :name="'upload-'.$this->target()" class="w-full max-w-xl">
            <div class="space-y-4">
                <flux:heading size="lg">{{ __('Upload') }}: {{ $label }}</flux:heading>
                <livewire:media-uploader :target="$this->target()" :multiple="$multiple" :key="'up-'.$this->target()" />
            </div>
        </flux:modal>
    @endcan

    <flux:modal :name="'pick-'.$this->target()" class="w-full max-w-4xl">
        <div class="space-y-4">
            <flux:heading size="lg">{{ __('Choose from library') }}: {{ $label }}</flux:heading>
            <livewire:media-picker :target="$this->target()" :multiple="$multiple" :key="'pick-'.$this->target()" lazy />
        </div>
    </flux:modal>
</flux:field>
