<?php

use App\Models\SiteSetting;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Site settings')] class extends Component {
    public string $site_name = '';

    public ?int $logo = null;

    public function mount(): void
    {
        $this->authorize('settings.manage');

        $settings = SiteSetting::current();
        $this->site_name = (string) $settings->site_name;
        $this->logo = $settings->mediaIds('logo')[0] ?? null;
    }

    public function save(): void
    {
        $this->authorize('settings.manage');

        $this->validate([
            'site_name' => ['nullable', 'string', 'max:150'],
            'logo' => ['nullable', 'integer', 'exists:media,id'],
        ]);

        $settings = SiteSetting::current();
        DB::transaction(function () use ($settings) {
            $settings->update(['site_name' => $this->site_name ?: null]);
            $settings->syncMedia('logo', $this->logo);
        });

        Flux::toast(variant: 'success', text: __('Settings saved.'));
    }
}; ?>

<section class="w-full max-w-3xl space-y-6">
    <flux:heading size="xl" level="1">{{ __('Site settings') }}</flux:heading>

    <form wire:submit="save" class="space-y-6">
        <flux:input wire:model="site_name" :label="__('Site name')" />
        <livewire:media-field wire:model="logo" :label="__('Logo')"
            :description="__('PNG or WebP with transparency recommended. SVG is not accepted for security reasons.')" key="site-logo" />
        <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
    </form>
</section>
