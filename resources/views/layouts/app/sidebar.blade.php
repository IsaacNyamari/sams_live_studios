@php
    $user = auth()->user();
    $role = $user->getRoleNames()->first();
    $roleLabel = $role ? str($role)->headline()->toString() : __('Client');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="app-shell min-h-screen text-night-950 antialiased dark:text-white">
        {{-- Floating night-navy sidebar card --}}
        <flux:sidebar sticky collapsible="mobile" class="w-[18.5rem] border-0 bg-transparent p-0 lg:h-dvh lg:p-4">
            <div class="dark flex min-h-dvh flex-1 flex-col gap-5 bg-night-900 bg-[radial-gradient(30rem_20rem_at_0%_0%,rgb(240_36_30/0.12),transparent_70%)] p-4 text-white lg:min-h-0 lg:rounded-[1.75rem] lg:shadow-2xl lg:shadow-night-950/30 lg:ring-1 lg:ring-white/5">
                <div class="flex items-center justify-between gap-2">
                    <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                    <flux:sidebar.collapse class="lg:hidden" />
                </div>

                <div class="flex items-center gap-3 rounded-2xl bg-white/[0.04] p-3 ring-1 ring-white/10">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700">
                        <flux:icon.video-camera variant="mini" class="size-5 text-white" />
                    </span>
                    <div class="min-w-0">
                        <p class="font-display text-[0.65rem] font-semibold tracking-[0.18em] text-night-400 uppercase">{{ __('Studio access') }}</p>
                        <p class="truncate font-display text-sm font-semibold text-white">{{ $roleLabel }}</p>
                    </div>
                </div>

                <nav class="-mx-1 flex flex-1 flex-col gap-6 overflow-y-auto px-1 [scrollbar-color:rgb(255_255_255/0.15)_transparent] [scrollbar-width:thin]" aria-label="{{ __('Dashboard') }}">
                    <div class="grid gap-1">
                        <p class="app-nav-heading">{{ __('Studio') }}</p>
                        <x-app.nav-item icon="squares-2x2" :href="route('dashboard')" :current="request()->routeIs('dashboard')">{{ __('Dashboard') }}</x-app.nav-item>
                        @cannot('bookings.manage')
                            <x-app.nav-item icon="calendar-days" :href="route('bookings.mine')" :current="request()->routeIs('bookings.mine')">{{ __('My bookings') }}</x-app.nav-item>
                        @endcannot
                        @can('livestream.manage')
                            <x-app.nav-item icon="video-camera" :href="route('admin.livestream.index')" :current="request()->routeIs('admin.livestream.*')">{{ __('Livestream') }}</x-app.nav-item>
                        @endcan
                    </div>

                    @canany(['media.view', 'gallery.manage'])
                        <div class="grid gap-1">
                            <p class="app-nav-heading">{{ __('Media') }}</p>
                            @can('media.view')
                                <x-app.nav-item icon="photo" :href="route('admin.media.index')" :current="request()->routeIs('admin.media.*')">{{ __('Media library') }}</x-app.nav-item>
                            @endcan
                            @can('gallery.manage')
                                <x-app.nav-item icon="rectangle-stack" :href="route('admin.gallery.index')" :current="request()->routeIs('admin.gallery.*')">{{ __('Gallery') }}</x-app.nav-item>
                            @endcan
                        </div>
                    @endcanany

                    @can('content.manage')
                        <div class="grid gap-1">
                            <p class="app-nav-heading">{{ __('Content') }}</p>
                            @foreach (App\Support\ContentTypes::all() as $type => $def)
                                <x-app.nav-item :icon="['posts' => 'newspaper', 'projects' => 'briefcase', 'services' => 'wrench-screwdriver', 'testimonials' => 'chat-bubble-left-right'][$type] ?? 'document'" :href="route('admin.'.$type.'.index')" :current="request()->routeIs('admin.'.$type.'.*')">{{ __($def['label']) }}</x-app.nav-item>
                            @endforeach
                            @foreach (App\Models\Page::KEYS as $key => $label)
                                <x-app.nav-item icon="document-text" :href="route('admin.pages.edit', $key)" :current="request()->is('admin/pages/'.$key)">{{ __($label) }}</x-app.nav-item>
                            @endforeach
                            @can('settings.manage')
                                <x-app.nav-item icon="adjustments-horizontal" :href="route('admin.settings')" :current="request()->routeIs('admin.settings')">{{ __('Site settings') }}</x-app.nav-item>
                            @endcan
                        </div>
                    @endcan

                    <div class="grid gap-1">
                        <p class="app-nav-heading">{{ __('Account') }}</p>
                        <x-app.nav-item icon="cog-6-tooth" :href="route('profile.edit')" :current="request()->routeIs('profile.edit', 'security.edit', 'appearance.edit')">{{ __('Settings') }}</x-app.nav-item>
                        <x-app.nav-item icon="globe-alt" :href="route('home')">{{ __('Back to website') }}</x-app.nav-item>
                    </div>
                </nav>

                {{-- Signed-in user --}}
                <div class="flex items-center gap-3 rounded-2xl bg-white/[0.04] p-3 ring-1 ring-white/10">
                    <a href="{{ route('profile.edit') }}" wire:navigate class="flex min-w-0 flex-1 items-center gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-brand-500 to-brand-700 font-display text-sm font-semibold text-white">{{ $user->initials() }}</span>
                        <span class="min-w-0">
                            <span class="block truncate font-display text-sm font-semibold text-white">{{ $user->name }}</span>
                            <span class="block truncate text-xs text-night-400">{{ $roleLabel }}</span>
                        </span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg p-2 text-night-300 transition-colors hover:bg-white/10 hover:text-white" aria-label="{{ __('Log out') }}">
                            <flux:icon.arrow-right-start-on-rectangle variant="outline" class="size-5" />
                        </button>
                    </form>
                </div>
            </div>
        </flux:sidebar>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        <x-confirm-dialog />
        @fluxScripts
    </body>
</html>
