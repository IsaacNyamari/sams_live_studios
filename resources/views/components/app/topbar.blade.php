@php($user = auth()->user())

{{-- Top-right pills: today's date, light/dark switch and the account menu. --}}
<div class="mb-8 flex items-center justify-end gap-3">
    <flux:sidebar.toggle class="me-auto lg:hidden" icon="bars-2" inset="left" />

    <span class="app-pill hidden px-4 sm:inline-flex">
        <flux:icon.calendar variant="outline" class="size-4 text-brand-500" />
        {{ now()->format('D, j M Y') }}
    </span>

    <button type="button" x-data x-on:click="$flux.dark = ! $flux.dark" class="app-pill w-11 justify-center" aria-label="{{ __('Switch light or dark mode') }}">
        <flux:icon.moon variant="outline" class="size-5" x-show="! $flux.dark" />
        <flux:icon.sun variant="outline" class="size-5" x-show="$flux.dark" x-cloak />
    </button>

    <flux:dropdown position="bottom" align="end">
        <button type="button" class="app-pill ps-1.5 pe-4" data-test="sidebar-menu-button">
            <span class="flex size-8 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 font-display text-xs font-semibold text-white">{{ $user->initials() }}</span>
            <span class="hidden font-display font-semibold sm:block">{{ $user->name }}</span>
        </button>

        <flux:menu>
            <div class="px-2 py-1.5 text-sm">
                <p class="truncate font-medium">{{ $user->name }}</p>
                <p class="truncate text-zinc-500">{{ $user->email }}</p>
            </div>
            <flux:menu.separator />
            <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>{{ __('Settings') }}</flux:menu.item>
            <flux:menu.item :href="route('home')" icon="globe-alt" wire:navigate>{{ __('Back to website') }}</flux:menu.item>
            <flux:menu.separator />
            <form method="POST" action="{{ route('logout') }}" class="w-full">
                @csrf
                <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full cursor-pointer" data-test="logout-button">
                    {{ __('Log out') }}
                </flux:menu.item>
            </form>
        </flux:menu>
    </flux:dropdown>
</div>
