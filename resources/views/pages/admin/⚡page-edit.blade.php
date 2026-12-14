<?php

use App\Models\Page;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public string $key;

    public string $title = '';

    public string $body = '';

    public ?int $hero = null;

    /** @var list<int> */
    public array $images = [];

    public function mount(string $key): void
    {
        $this->authorize('content.manage');
        abort_unless(array_key_exists($key, Page::KEYS), 404);

        $page = Page::forKey($key);
        $this->key = $key;
        $this->title = $page->title;
        $this->body = (string) $page->body;
        $this->hero = $page->mediaIds('hero')[0] ?? null;
        $this->images = $page->mediaIds('images');
    }

    public function save(): void
    {
        $this->authorize('content.manage');

        $this->validate([
            'title' => ['required', 'string', 'max:200'],
            'body' => ['nullable', 'string'],
            'hero' => ['nullable', 'integer', 'exists:media,id'],
            'images' => ['array'],
            'images.*' => ['integer', 'exists:media,id'],
        ]);

        $page = Page::forKey($this->key);
        DB::transaction(function () use ($page) {
            $page->update(['title' => $this->title, 'body' => $this->body ?: null]);
            $page->syncMedia('hero', $this->hero);
            $page->syncMedia('images', $this->images);
        });

        Flux::toast(variant: 'success', text: __('Page saved.'));
    }

    public function render()
    {
        return $this->view()->title(Page::KEYS[$this->key]);
    }
}; ?>

<section class="w-full max-w-4xl space-y-6">
    <flux:heading size="xl" level="1">{{ __(App\Models\Page::KEYS[$key]) }}</flux:heading>

    <form wire:submit="save" class="space-y-6">
        <flux:input wire:model="title" :label="__('Title')" required />
        <flux:textarea wire:model="body" :label="__('Content')" rows="10" />

        <div class="space-y-6 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            <livewire:media-field wire:model="hero" :label="__('Hero / main image')" :key="'page-hero-'.$key" />
            <livewire:media-field wire:model="images" :multiple="true" :label="__('Additional images')" :description="__('Drag to reorder.')" :key="'page-images-'.$key" />
        </div>

        <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
    </form>
</section>
