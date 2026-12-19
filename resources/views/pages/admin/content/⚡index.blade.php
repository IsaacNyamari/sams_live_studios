<?php

use App\Support\ContentTypes;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public string $type;

    public function mount(string $type): void
    {
        $this->authorize('content.manage');
        $this->type = $type;
        ContentTypes::get($type);
    }

    #[Computed]
    public function def(): array
    {
        return ContentTypes::get($this->type);
    }

    #[Computed]
    public function items()
    {
        $model = $this->def['model'];

        return $model::query()
            ->with('media')
            ->when($this->def['sortable'], fn ($q) => $q->orderBy('sort_order'))
            ->latest('id')
            ->get();
    }

    public function sort(int $id, int $position): void
    {
        $this->authorize('content.manage');
        abort_unless($this->def['sortable'], 404);

        $model = $this->def['model'];
        $ids = $model::orderBy('sort_order')->latest('id')->pluck('id')->reject(fn ($i) => $i === $id)->values()->all();
        array_splice($ids, max(0, $position), 0, [$id]);

        DB::transaction(function () use ($ids, $model) {
            foreach ($ids as $order => $itemId) {
                $model::whereKey($itemId)->update(['sort_order' => $order]);
            }
        });
        unset($this->items);
    }

    public function delete(int $id): void
    {
        $this->authorize('content.manage');

        // Deleting content detaches its images; the images stay in the media library.
        $this->def['model']::findOrFail($id)->delete();
        unset($this->items);
        Flux::toast(text: __('Deleted. Its images remain in the media library.'));
    }

    public function render()
    {
        return $this->view()->title(__($this->def['label']));
    }
}; ?>

<section class="w-full space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __($this->def['label']) }}</flux:heading>
            @if ($this->def['sortable'])
                <flux:subheading>{{ __('Drag to reorder.') }}</flux:subheading>
            @endif
        </div>
        <flux:button variant="primary" size="sm" icon="plus" :href="route('admin.'.$type.'.create')" wire:navigate>
            {{ __('New :item', ['item' => strtolower($this->def['singular'])]) }}
        </flux:button>
    </div>

    <ul class="divide-y divide-zinc-200 overflow-hidden rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700" @if ($this->def['sortable']) wire:sort="sort" @endif>
        @forelse ($this->items as $item)
            @php($thumb = $item->media->first())
            <li wire:key="item-{{ $item->id }}" @if ($this->def['sortable']) wire:sort:item="{{ $item->id }}" @endif class="flex items-center gap-4 bg-white p-3 dark:bg-zinc-900">
                @if ($this->def['sortable'])
                    <flux:icon.bars-3 class="size-5 shrink-0 cursor-grab text-zinc-400" aria-hidden="true" />
                @endif
                <div class="size-12 shrink-0 overflow-hidden rounded-lg bg-zinc-100 dark:bg-zinc-800">
                    @if ($thumb?->isReady())
                        <img src="{{ $thumb->url('thumb') }}" alt="" loading="lazy" class="size-full object-cover">
                    @endif
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate font-medium text-zinc-900 dark:text-white">{{ $item->{$this->def['title']} }}</p>
                    <p class="text-xs text-zinc-500">{{ $item->is_published ? __('Published') : __('Draft') }} · {{ __('Updated :time', ['time' => $item->updated_at?->diffForHumans()]) }}</p>
                </div>
                <div class="flex shrink-0 gap-1" wire:sort:ignore>
                    <flux:button size="sm" icon="pencil-square" :href="route('admin.'.$type.'.edit', $item->id)" wire:navigate>{{ __('Edit') }}</flux:button>
                    <flux:button size="sm" variant="ghost" icon="trash" x-on:click="askConfirm({ title: '{{ __('Delete this item?') }}', body: '{{ __('Its images stay in the media library.') }}', confirm: '{{ __('Delete') }}', run: () => $wire.delete({{ $item->id }}) })" :aria-label="__('Delete')" />
                </div>
            </li>
        @empty
            <li class="bg-white py-14 text-center dark:bg-zinc-900"><flux:text>{{ __('Nothing here yet.') }}</flux:text></li>
        @endforelse
    </ul>
</section>
