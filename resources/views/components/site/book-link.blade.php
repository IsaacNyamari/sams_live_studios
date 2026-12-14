@props(['icon' => true])

{{--
    "Book a session" link. Uses the in-app booking form (route bookings.create)
    when it exists, otherwise the studio's external Google booking form.
--}}
@php($internal = Route::has('bookings.create'))

<a
    href="{{ $internal ? route('bookings.create') : config('site.booking_url') }}"
    @if ($internal) wire:navigate @else target="_blank" rel="noopener" @endif
    {{ $attributes }}
>{{ $slot }}@if ($icon) @if ($internal)<flux:icon.arrow-right variant="micro" />@else<flux:icon.arrow-up-right variant="micro" />@endif @endif</a>
