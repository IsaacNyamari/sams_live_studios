{{-- One calendar item (booking or Google event). Expects $item and $compact. --}}
@php($time = $item['all_day'] ? __('All day') : $item['start']->format('H:i'))
@if ($item['kind'] === 'booking')
    <button type="button" wire:click="open({{ $item['id'] }})" wire:key="chip-{{ $item['id'] }}-{{ $item['start']->format('Ymd') }}"
        title="{{ $item['title'] }} · {{ $item['subtitle'] }} · {{ $item['start']->format('H:i') }}–{{ $item['end']->format('H:i') }}"
        class="block h-full w-full overflow-hidden rounded border px-1.5 py-0.5 text-start text-xs leading-tight {{ $item['classes'] }}">
        <span class="font-medium">{{ $time }}</span> {{ $item['title'] }}
        @if ($item['sync_failed'])<flux:icon.exclamation-triangle variant="micro" class="inline size-3 text-red-600 dark:text-red-400" />@endif
        @unless ($compact)<span class="block truncate opacity-80">{{ $item['subtitle'] }}</span>@endunless
    </button>
@else
    <a @if ($item['link']) href="{{ $item['link'] }}" target="_blank" rel="noopener" @endif
        title="{{ $item['title'] }} (Google Calendar)"
        class="block h-full w-full overflow-hidden rounded border px-1.5 py-0.5 text-xs leading-tight {{ $item['classes'] }}">
        <span class="font-medium">{{ $time }}</span> {{ $item['title'] }}
    </a>
@endif
