<?php

use App\Support\ContentTypes;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public string $type;

    #[Locked]
    public ?int $itemId = null;

    /** @var array<string, mixed> */
    public array $form = [];

    /** @var array<string, int|list<int>|null> media ids per collection */
    public array $media = [];

    public function mount(string $type, ?int $id = null): void
    {
        $this->authorize('content.manage');
        $this->type = $type;
        $def = ContentTypes::get($type);

        $item = $id ? $def['model']::findOrFail($id) : null;
        $this->itemId = $item?->id;

        foreach ($def['fields'] as $field) {
            $value = $item?->{$field['name']};
            $this->form[$field['name']] = $field['type'] === 'switch' ? (bool) $value : (string) ($value ?? '');
        }

        foreach ($def['media'] as $collection => $slot) {
            $ids = $item ? $item->mediaIds($collection) : [];
            $this->media[$collection] = $slot['multiple'] ? $ids : ($ids[0] ?? null);
        }
    }

    #[Computed]
    public function def(): array
    {
        return ContentTypes::get($this->type);
    }

    public function save(): void
    {
        $this->authorize('content.manage');
        $def = $this->def;

        $rules = [];
        foreach ($def['fields'] as $field) {
            $rules['form.'.$field['name']] = $field['rules'];
        }
        foreach ($def['media'] as $collection => $slot) {
            $rules['media.'.$collection] = $slot['multiple'] ? ['array'] : ['nullable', 'integer', 'exists:media,id'];
            if ($slot['multiple']) {
                $rules['media.'.$collection.'.*'] = ['integer', 'exists:media,id'];
            }
        }
        $this->validate($rules, attributes: collect($def['fields'])->mapWithKeys(fn ($f) => ['form.'.$f['name'] => strtolower($f['label'])])->all());

        $model = $def['model'];
        $item = $this->itemId ? $model::findOrFail($this->itemId) : new $model;

        $data = collect($this->form)->map(fn ($v) => $v === '' ? null : $v)->all();
        if ($def['slugFrom'] && ! $item->slug) {
            $data['slug'] = $this->uniqueSlug($model, (string) $data[$def['slugFrom']]);
        }
        if ($this->type === 'posts' && ($data['is_published'] ?? false) && ! $item->published_at) {
            $data['published_at'] = now();
        }
        if ($def['sortable'] && ! $item->exists) {
            $data['sort_order'] = (int) $model::max('sort_order') + 1;
        }

        DB::transaction(function () use ($item, $data, $def) {
            $item->fill($data)->save();
            foreach (array_keys($def['media']) as $collection) {
                $item->syncMedia($collection, $this->media[$collection] ?? null);
            }
        });

        Flux::toast(variant: 'success', text: __('Saved.'));

        if (! $this->itemId) {
            $this->redirectRoute('admin.'.$this->type.'.edit', $item->id, navigate: true);
        }
    }

    private function uniqueSlug(string $model, string $from): string
    {
        $base = Str::slug($from) ?: Str::lower(Str::random(6));
        $slug = $base;
        $i = 2;
        while ($model::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function render()
    {
        $def = $this->def;

        return $this->view()->title(($this->itemId ? __('Edit') : __('New')).' '.strtolower($def['singular']));
    }
}; ?>

<section class="w-full max-w-4xl space-y-6">
    <div>
        <flux:breadcrumbs class="mb-2">
            <flux:breadcrumbs.item :href="route('admin.'.$type.'.index')" wire:navigate>{{ __($this->def['label']) }}</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>{{ $itemId ? __('Edit') : __('New') }}</flux:breadcrumbs.item>
        </flux:breadcrumbs>
        <flux:heading size="xl" level="1">{{ $itemId ? __('Edit :item', ['item' => strtolower($this->def['singular'])]) : __('New :item', ['item' => strtolower($this->def['singular'])]) }}</flux:heading>
    </div>

    <form wire:submit="save" class="space-y-6">
        @foreach ($this->def['fields'] as $field)
            @switch($field['type'])
                @case('textarea')
                    <flux:textarea wire:model="form.{{ $field['name'] }}" :label="__($field['label'])" rows="3" />
                    @break
                @case('longtext')
                    <flux:textarea wire:model="form.{{ $field['name'] }}" :label="__($field['label'])" rows="10" />
                    @break
                @case('switch')
                    <flux:switch wire:model="form.{{ $field['name'] }}" :label="__($field['label'])" />
                    @break
                @default
                    <flux:input wire:model="form.{{ $field['name'] }}" :label="__($field['label'])" />
            @endswitch
        @endforeach

        <div class="space-y-6 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            @foreach ($this->def['media'] as $collection => $slot)
                <livewire:media-field
                    wire:model="media.{{ $collection }}"
                    :label="__($slot['label'])"
                    :multiple="$slot['multiple']"
                    :description="$slot['description'] ?? null"
                    :key="'mf-'.$type.'-'.$collection"
                />
            @endforeach
        </div>

        <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
    </form>
</section>
