<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\GoogleCalendarConnection;
use App\Services\Bookings\BookingCalendarSync;
use App\Services\Bookings\BookingManager;
use App\Services\GoogleCalendar\GoogleCalendarException;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/*
 * The studio's booking calendar (month / week) for staff with bookings.manage.
 * Shows bookings plus other events from the connected Google Calendar, and
 * confirms, reschedules and cancels bookings (each change syncs to Google).
 */
new class extends Component {
    #[Url]
    public string $view = 'month';

    #[Url(as: 'date', except: '')]
    public string $date = '';

    #[Url(as: 'booking', except: null)]
    public ?int $selected = null;

    public bool $showCancelled = false;

    // Reschedule / cancel / notes fields for the selected booking.
    public string $moveDate = '';

    public string $moveTime = '';

    public string $moveHours = '2';

    public string $cancelReason = '';

    public string $adminNotes = '';

    /** @var array<string, string> New booking taken by the studio (phone, walk-in). */
    public array $new = [];

    public string $calendarId = '';

    public ?string $googleError = null;

    public function mount(): void
    {
        $this->authorize('bookings.manage');

        if (! in_array($this->view, ['month', 'week'], true)) {
            $this->view = 'month';
        }

        $this->resetNew();
        $this->calendarId = GoogleCalendarConnection::current()->calendar_id ?? (string) config('bookings.google.calendar_id');

        if ($this->selected !== null) {
            $this->selectedBooking ? $this->fillSelected() : $this->selected = null;
        }
    }

    // ---------------------------------------------------------------- Navigation

    #[Computed]
    public function cursor(): CarbonImmutable
    {
        try {
            return CarbonImmutable::createFromFormat('Y-m-d', $this->date, Booking::timezone())?->startOfDay()
                ?? $this->today();
        } catch (\Throwable) {
            return $this->today();
        }
    }

    public function previous(): void
    {
        $this->moveCursor(-1);
    }

    public function next(): void
    {
        $this->moveCursor(1);
    }

    public function goToday(): void
    {
        $this->date = '';
        $this->resetComputed();
    }

    public function setView(string $view): void
    {
        $this->view = $view === 'week' ? 'week' : 'month';
        $this->resetComputed();
    }

    public function showWeek(string $date): void
    {
        $this->date = $date;
        $this->view = 'week';
        $this->resetComputed();
    }

    /** Filters changed from the browser (wire:model.live). */
    public function updated(): void
    {
        $this->resetComputed();
    }

    private function moveCursor(int $step): void
    {
        $cursor = $this->view === 'week' ? $this->cursor->addWeeks($step) : $this->cursor->startOfMonth()->addMonthsNoOverflow($step);
        $this->date = $cursor->format('Y-m-d');
        $this->resetComputed();
    }

    private function today(): CarbonImmutable
    {
        return CarbonImmutable::now(Booking::timezone())->startOfDay();
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} Local start (inclusive) and end (exclusive). */
    #[Computed]
    public function range(): array
    {
        $cursor = $this->cursor;

        return $this->view === 'week'
            ? [$cursor->startOfWeek(CarbonImmutable::MONDAY), $cursor->startOfWeek(CarbonImmutable::MONDAY)->addWeek()]
            : [$cursor->startOfMonth()->startOfWeek(CarbonImmutable::MONDAY), $cursor->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY)->addSecond()->startOfDay()];
    }

    /** @return list<CarbonImmutable> */
    #[Computed]
    public function days(): array
    {
        [$from, $to] = $this->range;
        $days = [];
        for ($day = $from; $day->lessThan($to); $day = $day->addDay()) {
            $days[] = $day;
        }

        return $days;
    }

    public function title(): string
    {
        [$from, $to] = $this->range;
        $last = $to->subDay();

        return $this->view === 'month'
            ? $this->cursor->format('F Y')
            : ($from->isSameMonth($last) ? $from->format('j').' – '.$last->format('j M Y') : $from->format('j M').' – '.$last->format('j M Y'));
    }

    // ---------------------------------------------------------------- Data

    /** @return Collection<int, Booking> */
    #[Computed]
    public function bookings(): Collection
    {
        [$from, $to] = $this->range;

        return Booking::query()
            ->overlapping($from, $to)
            ->when(! $this->showCancelled, fn ($q) => $q->active())
            ->orderBy('starts_at')
            ->get();
    }

    /** @return list<array{id: string, title: string, start: CarbonImmutable, end: CarbonImmutable, all_day: bool, link: string|null}> */
    #[Computed]
    public function googleEvents(): array
    {
        [$from, $to] = $this->range;

        try {
            return app(BookingCalendarSync::class)->otherEventsBetween($from, $to);
        } catch (GoogleCalendarException $e) {
            $this->googleError = $e->getMessage();

            return [];
        }
    }

    /**
     * Calendar items grouped by local day (Y-m-d). A multi-day item appears on each day.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    #[Computed]
    public function itemsByDay(): array
    {
        $items = [];

        foreach ($this->bookings as $booking) {
            $items[] = [
                'kind' => 'booking',
                'id' => $booking->id,
                'title' => $booking->name,
                'subtitle' => $booking->serviceLabel(),
                'start' => $booking->localStart(),
                'end' => $booking->localEnd(),
                'status' => $booking->status,
                'all_day' => false,
                'sync_failed' => $booking->google_sync_error !== null,
            ];
        }

        foreach ($this->googleEvents as $event) {
            $items[] = [
                'kind' => 'google',
                'id' => $event['id'],
                'title' => $event['title'],
                'subtitle' => 'Google Calendar',
                'start' => Booking::local($event['start']),
                'end' => Booking::local($event['end']),
                'status' => null,
                'all_day' => $event['all_day'],
                'link' => $event['link'],
            ];
        }

        usort($items, fn ($a, $b) => $a['start'] <=> $b['start']);
        $items = array_map(fn ($item) => $item + ['classes' => $this->chipClasses($item)], $items);

        $byDay = [];
        foreach ($this->days as $day) {
            $next = $day->addDay();
            $byDay[$day->format('Y-m-d')] = array_values(array_filter($items, fn ($i) => $i['start']->lessThan($next) && $i['end']->greaterThan($day)));
        }

        return $byDay;
    }

    /**
     * Week view geometry: items placed in lanes so overlapping ones sit side by side.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    public function positioned(array $items, CarbonImmutable $day): array
    {
        [$firstHour, $lastHour] = config('bookings.calendar_hours');
        $dayStart = $day->setTime($firstHour, 0);
        $dayEnd = $day->setTime(0, 0)->addHours($lastHour);
        $span = $dayStart->diffInMinutes($dayEnd);

        $timed = array_values(array_filter($items, fn ($i) => ! $i['all_day'] && $i['start']->lessThan($dayEnd) && $i['end']->greaterThan($dayStart)));
        $laneEnds = [];

        foreach ($timed as $index => $item) {
            $start = $item['start']->max($dayStart);
            $end = $item['end']->min($dayEnd);
            $lane = 0;
            while (isset($laneEnds[$lane]) && $laneEnds[$lane]->greaterThan($start)) {
                $lane++;
            }
            $laneEnds[$lane] = $end;
            $timed[$index] += [
                'top' => round($dayStart->diffInMinutes($start) / $span * 100, 3),
                'height' => max(round($start->diffInMinutes($end) / $span * 100, 3), 3.5),
                'lane' => $lane,
            ];
        }

        $lanes = max(count($laneEnds), 1);

        return array_map(fn ($item) => $item + ['lanes' => $lanes], $timed);
    }

    /** @return Collection<int, Booking> */
    #[Computed]
    public function pending(): Collection
    {
        return Booking::query()->where('status', BookingStatus::Pending)->where('ends_at', '>', now())
            ->orderBy('starts_at')->limit(12)->get();
    }

    #[Computed]
    public function unsyncedCount(): int
    {
        return Booking::query()->where('status', BookingStatus::Confirmed)->where('ends_at', '>', now())
            ->where(fn ($q) => $q->whereNull('google_event_id')->orWhereNotNull('google_sync_error'))->count();
    }

    #[Computed]
    public function selectedBooking(): ?Booking
    {
        return $this->selected ? Booking::query()->with('user')->find($this->selected) : null;
    }

    #[Computed]
    public function connection(): ?GoogleCalendarConnection
    {
        return GoogleCalendarConnection::current();
    }

    // ---------------------------------------------------------------- Booking actions

    public function open(int $id): void
    {
        $this->selected = $id;
        unset($this->selectedBooking);

        if ($this->selectedBooking === null) {
            $this->selected = null;

            return;
        }

        $this->fillSelected();
        Flux::modal('booking-details')->show();
    }

    public function closeBooking(): void
    {
        $this->selected = null;
    }

    public function confirm(BookingManager $bookings): void
    {
        $booking = $this->authorizedBooking();
        $bookings->confirm($booking);
        $this->refreshAfterChange('Booking confirmed'.($this->connection ? ' and added to Google Calendar.' : '.'));
    }

    public function reschedule(BookingManager $bookings): void
    {
        $booking = $this->authorizedBooking();

        $this->validate([
            'moveDate' => ['required', 'date_format:Y-m-d'],
            'moveTime' => ['required', 'date_format:H:i'],
            'moveHours' => ['required', 'numeric', 'min:0.5', 'max:24'],
        ], [], ['moveDate' => 'date', 'moveTime' => 'start time', 'moveHours' => 'duration']);

        $start = CarbonImmutable::createFromFormat('Y-m-d H:i', "{$this->moveDate} {$this->moveTime}", Booking::timezone());
        $bookings->reschedule($booking, $start, $start->addMinutes((int) round((float) $this->moveHours * 60)));

        $this->refreshAfterChange('Booking moved to '.$booking->whenLabel().'.');
    }

    public function cancel(BookingManager $bookings): void
    {
        $booking = $this->authorizedBooking();
        $this->validate(['cancelReason' => ['nullable', 'string', 'max:255']]);
        $bookings->cancel($booking, $this->cancelReason);
        $this->refreshAfterChange('Booking cancelled.');
    }

    /** Permanently deletes a booking and its Google event. Keeps the booking if Google refuses. */
    public function deleteBooking(BookingCalendarSync $sync): void
    {
        $booking = $this->authorizedBooking();

        if (! $sync->removeEvent($booking)) {
            Flux::toast(variant: 'danger', text: 'Could not remove the Google Calendar event, so the booking was kept. Try again.');

            return;
        }

        $booking->delete();
        $this->closeBooking();
        $this->resetComputed();
        Flux::modal('booking-details')->close();
        Flux::toast(variant: 'success', text: 'Booking deleted.');
    }

    public function saveNotes(BookingManager $bookings): void
    {
        $booking = $this->authorizedBooking();
        $this->validate(['adminNotes' => ['nullable', 'string', 'max:5000']]);
        $booking->forceFill(['admin_notes' => $this->adminNotes ?: null])->save();

        if ($booking->google_event_id !== null) {
            $bookings->syncLater($booking);
        }

        Flux::toast(variant: 'success', text: 'Notes saved.');
    }

    public function retrySync(BookingCalendarSync $sync): void
    {
        $booking = $this->authorizedBooking();

        $sync->push($booking)
            ? Flux::toast(variant: 'success', text: 'Synced with Google Calendar.')
            : Flux::toast(variant: 'danger', text: $booking->google_sync_error ?? 'Google Calendar is not connected.');

        $this->resetComputed();
    }

    public function createBooking(BookingManager $bookings): void
    {
        $this->authorize('bookings.manage');

        $data = $this->validate([
            'new.name' => ['required', 'string', 'max:120'],
            'new.email' => ['required', 'email', 'max:190'],
            'new.phone' => ['nullable', 'string', 'max:30'],
            'new.service' => ['required', Rule::in(array_keys(config('site.enquiry_types')))],
            'new.date' => ['required', 'date_format:Y-m-d'],
            'new.time' => ['required', 'date_format:H:i'],
            'new.hours' => ['required', 'numeric', 'min:0.5', 'max:24'],
            'new.venue' => ['nullable', 'string', 'max:190'],
            'new.notes' => ['nullable', 'string', 'max:5000'],
            'new.confirm' => ['boolean'],
        ], [], [
            'new.name' => 'name', 'new.email' => 'email', 'new.service' => 'service', 'new.date' => 'date',
            'new.time' => 'start time', 'new.hours' => 'duration',
        ])['new'];

        $start = CarbonImmutable::createFromFormat('Y-m-d H:i', "{$data['date']} {$data['time']}", Booking::timezone());

        $booking = $bookings->request([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?: null,
            'service' => $data['service'],
            'venue' => $data['venue'] ?: null,
            'notes' => $data['notes'] ?: null,
            'starts_at' => $start,
            'ends_at' => $start->addMinutes((int) round((float) $data['hours'] * 60)),
        ], source: 'studio');

        if ($data['confirm']) {
            $bookings->confirm($booking);
        }

        Flux::modal('new-booking')->close();
        $this->date = $booking->localStart()->format('Y-m-d');
        $this->resetComputed();
        $this->resetNew();
        Flux::toast(variant: 'success', text: "Booking {$booking->reference} added.");
    }

    // ---------------------------------------------------------------- Google connection

    public function syncNow(BookingCalendarSync $sync): void
    {
        $this->authorize('bookings.manage');

        try {
            $changed = $sync->pull();
        } catch (GoogleCalendarException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        $failed = 0;
        Booking::query()->where('status', BookingStatus::Confirmed)->where('ends_at', '>', now())
            ->where(fn ($q) => $q->whereNull('google_event_id')->orWhereNotNull('google_sync_error'))
            ->each(function (Booking $booking) use ($sync, &$failed) {
                $failed += $sync->push($booking) ? 0 : 1;
            });

        $sync->forgetEventCache();
        $this->resetComputed();

        Flux::toast(
            variant: $failed ? 'warning' : 'success',
            text: "Synced with Google Calendar: {$changed} booking(s) updated from Google".($failed ? ", {$failed} could not be pushed." : '.'),
        );
    }

    public function saveCalendarId(BookingCalendarSync $sync): void
    {
        $this->authorize('bookings.manage');
        $this->validate(['calendarId' => ['required', 'string', 'max:255']], [], ['calendarId' => 'calendar ID']);

        $connection = $this->connection;
        if ($connection === null) {
            return;
        }

        if ($connection->calendar_id !== $this->calendarId) {
            // Events already pushed stay on the old calendar; new changes go to the new one.
            $connection->forceFill(['calendar_id' => $this->calendarId, 'sync_token' => null])->save();
            Booking::query()->whereNotNull('google_event_id')->update(['google_event_id' => null, 'google_event_link' => null]);
            $sync->forgetEventCache();
        }

        Flux::modal('google-settings')->close();
        $this->resetComputed();
        Flux::toast(variant: 'success', text: 'Calendar updated. Use "Sync now" to copy upcoming confirmed sessions to it.');
    }

    // ---------------------------------------------------------------- Helpers

    private function authorizedBooking(): Booking
    {
        $this->authorize('bookings.manage');

        return $this->selectedBooking ?? abort(404);
    }

    private function fillSelected(): void
    {
        $booking = $this->selectedBooking;
        if ($booking === null) {
            return;
        }

        $this->moveDate = $booking->localStart()->format('Y-m-d');
        $this->moveTime = $booking->localStart()->format('H:i');
        $this->moveHours = (string) $booking->durationHours();
        $this->adminNotes = (string) $booking->admin_notes;
        $this->cancelReason = '';
        $this->resetValidation();
    }

    private function refreshAfterChange(string $message): void
    {
        $this->resetComputed();
        $this->fillSelected();
        Flux::toast(variant: 'success', text: $message);
    }

    private function resetComputed(): void
    {
        unset($this->cursor, $this->range, $this->days, $this->bookings, $this->itemsByDay, $this->googleEvents, $this->pending, $this->selectedBooking, $this->unsyncedCount, $this->connection);
    }

    private function resetNew(): void
    {
        $this->new = [
            'name' => '', 'email' => '', 'phone' => '', 'service' => array_key_first(config('site.enquiry_types')) ?? '',
            'date' => $this->cursor->format('Y-m-d'), 'time' => '10:00', 'hours' => '2', 'venue' => '', 'notes' => '', 'confirm' => true,
        ];
    }

    /**
     * Tailwind classes for a calendar chip, light and dark.
     *
     * @param  array<string, mixed>  $item
     */
    private function chipClasses(array $item): string
    {
        return match (true) {
            $item['kind'] === 'google' => 'border-sky-200 bg-sky-50 text-sky-900 dark:border-sky-400/30 dark:bg-sky-400/10 dark:text-sky-100',
            $item['status'] === BookingStatus::Confirmed => 'border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-400/40 dark:bg-emerald-400/15 dark:text-emerald-100',
            $item['status'] === BookingStatus::Pending => 'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-400/40 dark:bg-amber-400/15 dark:text-amber-100',
            default => 'border-zinc-200 bg-zinc-50 text-zinc-500 line-through dark:border-zinc-600 dark:bg-zinc-700/40 dark:text-zinc-400',
        };
    }
}; ?>

<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <flux:button.group>
                <flux:button size="sm" icon="chevron-left" wire:click="previous" :aria-label="__('Previous')" />
                <flux:button size="sm" wire:click="goToday">{{ __('Today') }}</flux:button>
                <flux:button size="sm" icon="chevron-right" wire:click="next" :aria-label="__('Next')" />
            </flux:button.group>
            <flux:heading size="lg" level="2" data-test="calendar-title">{{ $this->title() }}</flux:heading>
            <flux:icon.loading variant="micro" class="text-zinc-400" wire:loading />
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <flux:button.group>
                <flux:button size="sm" wire:click="setView('month')" :variant="$view === 'month' ? 'primary' : 'outline'">{{ __('Month') }}</flux:button>
                <flux:button size="sm" wire:click="setView('week')" :variant="$view === 'week' ? 'primary' : 'outline'">{{ __('Week') }}</flux:button>
            </flux:button.group>
            <flux:checkbox wire:model.live="showCancelled" :label="__('Show cancelled')" />
            <flux:modal.trigger name="new-booking">
                <flux:button size="sm" variant="primary" icon="plus">{{ __('New booking') }}</flux:button>
            </flux:modal.trigger>
        </div>
    </div>

    {{-- Google Calendar status --}}
    @if ($this->connection)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-zinc-200 px-4 py-3 text-sm dark:border-zinc-700">
            <div class="flex items-center gap-2 text-zinc-600 dark:text-zinc-300">
                <flux:icon.calendar-days variant="mini" class="text-emerald-600 dark:text-emerald-400" />
                <span>
                    {{ __('Synced with Google Calendar') }}
                    <span class="font-medium text-zinc-800 dark:text-white">{{ $this->connection->account_email ?? __('studio account') }}</span>
                    · {{ $this->connection->calendar_id }}
                    @if ($this->connection->last_pulled_at)
                        · {{ __('checked :time', ['time' => $this->connection->last_pulled_at->diffForHumans()]) }}
                    @endif
                </span>
                @if ($this->unsyncedCount > 0)
                    <flux:badge size="sm" color="amber">{{ trans_choice(':count session not synced|:count sessions not synced', $this->unsyncedCount) }}</flux:badge>
                @endif
            </div>
            <div class="flex items-center gap-2">
                <flux:button size="sm" icon="arrow-path" wire:click="syncNow">{{ __('Sync now') }}</flux:button>
                <flux:modal.trigger name="google-settings">
                    <flux:button size="sm" variant="ghost" icon="cog-6-tooth" :aria-label="__('Google Calendar settings')" />
                </flux:modal.trigger>
            </div>
        </div>
        @if ($this->connection->last_error || $googleError)
            <flux:callout variant="danger" icon="exclamation-triangle" :heading="__('Google Calendar problem')" :text="$googleError ?? $this->connection->last_error" />
        @endif
    @else
        <flux:callout icon="calendar-days" color="sky">
            <flux:callout.heading>{{ __('Connect the studio Google Calendar') }}</flux:callout.heading>
            <flux:callout.text>{{ __('Confirmed sessions will be added to Google Calendar automatically, and moves or deletions made there come back here.') }}</flux:callout.text>
            <x-slot name="actions">
                <flux:button size="sm" variant="primary" :href="route('admin.bookings.google.connect')">{{ __('Connect Google Calendar') }}</flux:button>
            </x-slot>
        </flux:callout>
    @endif

    <div class="grid gap-6 xl:grid-cols-[1fr_18rem]">
        {{-- Calendar --}}
        <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
            <div class="min-w-[48rem]">
                <div class="grid grid-cols-7 border-b border-zinc-200 bg-zinc-50 text-xs font-medium uppercase tracking-wide text-zinc-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-400">
                    @foreach (array_slice($this->days, 0, 7) as $day)
                        <div class="px-2 py-2 {{ $view === 'week' && $day->isToday() ? 'text-zinc-900 dark:text-white' : '' }}">
                            {{ $view === 'week' ? $day->format('D j') : $day->format('D') }}
                        </div>
                    @endforeach
                </div>

                @if ($view === 'month')
                    <div class="grid grid-cols-7">
                        @foreach ($this->days as $day)
                            @php($items = $this->itemsByDay[$day->format('Y-m-d')] ?? [])
                            <div wire:key="day-{{ $day->format('Ymd') }}" class="min-h-28 border-b border-e border-zinc-200 p-1.5 dark:border-zinc-700 {{ $day->isSameMonth($this->cursor) ? '' : 'bg-zinc-50/70 dark:bg-zinc-900/40' }}">
                                <button type="button" wire:click="showWeek('{{ $day->format('Y-m-d') }}')"
                                    class="mb-1 inline-flex size-6 items-center justify-center rounded-full text-xs {{ $day->isToday() ? 'bg-zinc-900 font-semibold text-white dark:bg-white dark:text-zinc-900' : ($day->isSameMonth($this->cursor) ? 'text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-700' : 'text-zinc-400 dark:text-zinc-500') }}">
                                    {{ $day->day }}
                                </button>
                                <div class="space-y-1">
                                    @foreach (array_slice($items, 0, 3) as $item)
                                        @include('components.bookings.chip', ['item' => $item, 'compact' => true])
                                    @endforeach
                                    @if (count($items) > 3)
                                        <button type="button" wire:click="showWeek('{{ $day->format('Y-m-d') }}')" class="px-1 text-xs text-zinc-500 hover:underline dark:text-zinc-400">
                                            {{ __('+:count more', ['count' => count($items) - 3]) }}
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    @php([$firstHour, $lastHour] = config('bookings.calendar_hours'))
                    {{-- All-day Google events --}}
                    <div class="grid grid-cols-7 border-b border-zinc-200 dark:border-zinc-700">
                        @foreach ($this->days as $day)
                            <div class="min-h-6 space-y-1 border-e border-zinc-200 p-1 dark:border-zinc-700">
                                @foreach (array_filter($this->itemsByDay[$day->format('Y-m-d')] ?? [], fn ($i) => $i['all_day']) as $item)
                                    @include('components.bookings.chip', ['item' => $item, 'compact' => true])
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                    <div class="relative grid grid-cols-7" style="height: {{ ($lastHour - $firstHour) * 3 }}rem">
                        {{-- Hour lines --}}
                        <div class="pointer-events-none absolute inset-0">
                            @for ($h = $firstHour; $h < $lastHour; $h++)
                                <div class="relative h-12 border-b border-zinc-100 dark:border-zinc-700/60">
                                    <span class="absolute start-1 top-0.5 text-[10px] text-zinc-400 dark:text-zinc-500">{{ sprintf('%02d:00', $h) }}</span>
                                </div>
                            @endfor
                        </div>
                        @foreach ($this->days as $day)
                            <div wire:key="week-{{ $day->format('Ymd') }}" class="relative border-e border-zinc-200 dark:border-zinc-700 {{ $day->isToday() ? 'bg-zinc-50/60 dark:bg-white/[0.03]' : '' }}">
                                @foreach ($this->positioned($this->itemsByDay[$day->format('Y-m-d')] ?? [], $day) as $item)
                                    <div class="absolute px-0.5" style="top: {{ $item['top'] }}%; height: {{ $item['height'] }}%; left: {{ $item['lane'] / $item['lanes'] * 100 }}%; width: {{ 100 / $item['lanes'] }}%">
                                        @include('components.bookings.chip', ['item' => $item, 'compact' => false])
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Requests awaiting confirmation --}}
        <aside class="space-y-3">
            <flux:heading size="sm" level="3">{{ __('Awaiting confirmation') }}</flux:heading>
            @forelse ($this->pending as $booking)
                <button type="button" wire:key="pending-{{ $booking->id }}" wire:click="open({{ $booking->id }})"
                    class="block w-full rounded-lg border border-amber-200 bg-amber-50/60 p-3 text-start text-sm hover:border-amber-300 dark:border-amber-400/30 dark:bg-amber-400/10 dark:hover:border-amber-400/60">
                    <span class="block font-medium text-zinc-900 dark:text-white">{{ $booking->name }}</span>
                    <span class="block text-zinc-600 dark:text-zinc-300">{{ $booking->serviceLabel() }}</span>
                    <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ $booking->whenLabel() }}</span>
                </button>
            @empty
                <flux:text>{{ __('No requests waiting.') }}</flux:text>
            @endforelse

            <div class="space-y-1.5 pt-2 text-xs text-zinc-500 dark:text-zinc-400">
                <div class="flex items-center gap-2"><span class="size-3 rounded-sm border border-emerald-300 bg-emerald-50 dark:border-emerald-400/40 dark:bg-emerald-400/15"></span>{{ __('Confirmed') }}</div>
                <div class="flex items-center gap-2"><span class="size-3 rounded-sm border border-amber-300 bg-amber-50 dark:border-amber-400/40 dark:bg-amber-400/15"></span>{{ __('Awaiting confirmation') }}</div>
                <div class="flex items-center gap-2"><span class="size-3 rounded-sm border border-sky-200 bg-sky-50 dark:border-sky-400/30 dark:bg-sky-400/10"></span>{{ __('Other Google Calendar events') }}</div>
            </div>
        </aside>
    </div>

    {{-- Open from a link such as /dashboard?booking=12 --}}
    @if ($selected)
        <div x-data x-init="$nextTick(() => $flux.modal('booking-details').show())"></div>
    @endif

    {{-- Booking details --}}
    <flux:modal name="booking-details" class="w-full max-w-xl" @close="$wire.closeBooking()">
        @if ($booking = $this->selectedBooking)
            <div class="space-y-6" wire:key="details-{{ $booking->id }}">
                <div>
                    <div class="flex items-center gap-2">
                        <flux:heading size="lg">{{ $booking->name }}</flux:heading>
                        <flux:badge size="sm" :color="$booking->status->color()">{{ $booking->status->label() }}</flux:badge>
                    </div>
                    <flux:text class="mt-1">{{ $booking->reference }} · {{ $booking->serviceLabel() }}</flux:text>
                </div>

                <dl class="grid grid-cols-[7rem_1fr] gap-x-4 gap-y-2 text-sm">
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('When') }}</dt>
                    <dd class="text-zinc-900 dark:text-white">{{ $booking->whenLabel() }} <span class="text-zinc-500 dark:text-zinc-400">({{ $booking->localStart()->format('T') }})</span></dd>
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Contact') }}</dt>
                    <dd class="text-zinc-900 dark:text-white">
                        <a href="mailto:{{ $booking->email }}" class="underline underline-offset-2">{{ $booking->email }}</a>
                        @if ($booking->phone) · <a href="tel:{{ preg_replace('/\s+/', '', $booking->phone) }}">{{ $booking->phone }}</a>@endif
                        @if ($booking->user) <flux:badge size="sm" class="ms-1">{{ __('Account') }}</flux:badge>@endif
                    </dd>
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Venue') }}</dt>
                    <dd class="text-zinc-900 dark:text-white">{{ $booking->venue ?: __('At the studio') }}</dd>
                    @if ($booking->notes)
                        <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Notes') }}</dt>
                        <dd class="whitespace-pre-line text-zinc-900 dark:text-white">{{ $booking->notes }}</dd>
                    @endif
                    @if ($booking->cancellation_reason)
                        <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Cancelled') }}</dt>
                        <dd class="text-zinc-900 dark:text-white">{{ $booking->cancellation_reason }}</dd>
                    @endif
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Google') }}</dt>
                    <dd class="text-zinc-900 dark:text-white">
                        @if ($booking->google_sync_error)
                            <span class="text-red-600 dark:text-red-400">{{ $booking->google_sync_error }}</span>
                            <flux:button size="xs" class="ms-1" wire:click="retrySync">{{ __('Retry') }}</flux:button>
                        @elseif ($booking->google_event_link)
                            <a href="{{ $booking->google_event_link }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 underline underline-offset-2">{{ __('Open event') }} <flux:icon.arrow-top-right-on-square variant="micro" /></a>
                        @elseif ($booking->status === App\Enums\BookingStatus::Confirmed)
                            <span class="text-zinc-500 dark:text-zinc-400">{{ $this->connection ? __('Not synced yet') : __('Calendar not connected') }}</span>
                            @if ($this->connection)<flux:button size="xs" class="ms-1" wire:click="retrySync">{{ __('Sync') }}</flux:button>@endif
                        @else
                            <span class="text-zinc-500 dark:text-zinc-400">{{ __('Added once confirmed') }}</span>
                        @endif
                    </dd>
                </dl>

                @error('slot')
                    <flux:callout variant="danger" icon="exclamation-triangle" :heading="$message" />
                @enderror

                @if ($booking->status === App\Enums\BookingStatus::Pending)
                    <flux:button variant="primary" icon="check" wire:click="confirm" class="w-full">{{ __('Confirm booking') }}</flux:button>
                @endif

                @if ($booking->status !== App\Enums\BookingStatus::Cancelled)
                    <form wire:submit="reschedule" class="space-y-3 border-t border-zinc-200 pt-5 dark:border-zinc-700">
                        <flux:heading size="sm">{{ __('Reschedule') }}</flux:heading>
                        <div class="grid grid-cols-3 gap-3">
                            <flux:input type="date" wire:model="moveDate" :label="__('Date')" />
                            <flux:input type="time" wire:model="moveTime" :label="__('Start')" step="900" />
                            <flux:input type="number" wire:model="moveHours" :label="__('Hours')" min="0.5" max="24" step="0.5" />
                        </div>
                        <flux:button type="submit" size="sm">{{ __('Move booking') }}</flux:button>
                    </form>
                @endif

                <form wire:submit="saveNotes" class="space-y-3 border-t border-zinc-200 pt-5 dark:border-zinc-700">
                    <flux:textarea wire:model="adminNotes" :label="__('Studio notes')" :description="__('Visible to staff and on the Google event, never to the customer.')" rows="3" />
                    <flux:button type="submit" size="sm">{{ __('Save notes') }}</flux:button>
                </form>

                @if ($booking->status !== App\Enums\BookingStatus::Cancelled)
                    <form x-on:submit.prevent class="space-y-3 border-t border-zinc-200 pt-5 dark:border-zinc-700">
                        <flux:input wire:model="cancelReason" :label="__('Cancellation reason (sent to the customer)')" :placeholder="__('Optional')" />
                        <flux:button type="button" size="sm" variant="danger" x-on:click="askConfirm({ title: '{{ __('Cancel this booking?') }}', body: '{{ __('It is removed from Google Calendar and the customer is told.') }}', confirm: '{{ __('Cancel booking') }}', run: () => $wire.cancel() })">{{ __('Cancel booking') }}</flux:button>
                    </form>
                @endif

                <div class="border-t border-zinc-200 pt-5 dark:border-zinc-700">
                    <flux:button size="sm" variant="danger" icon="trash" x-on:click="askConfirm({ title: '{{ __('Delete this booking permanently?') }}', body: '{{ __('It cannot be undone. Its Google Calendar event will be removed, and the customer will not be emailed.') }}', confirm: '{{ __('Delete booking') }}', run: () => $wire.deleteBooking() })">{{ __('Delete booking') }}</flux:button>
                </div>
            </div>
        @endif
    </flux:modal>

    {{-- New booking (taken by phone, walk-in…) --}}
    <flux:modal name="new-booking" class="w-full max-w-xl">
        <form wire:submit="createBooking" class="space-y-5">
            <flux:heading size="lg">{{ __('New booking') }}</flux:heading>
            @error('slot')
                <flux:callout variant="danger" icon="exclamation-triangle" :heading="$message" />
            @enderror
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="new.name" :label="__('Customer name')" />
                <flux:input wire:model="new.email" type="email" :label="__('Email')" />
                <flux:input wire:model="new.phone" type="tel" :label="__('Phone')" />
                <flux:select wire:model="new.service" :label="__('Service')">
                    @foreach (config('site.enquiry_types') as $value => $label)
                        <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="grid grid-cols-3 gap-4">
                <flux:input type="date" wire:model="new.date" :label="__('Date')" />
                <flux:input type="time" wire:model="new.time" :label="__('Start')" step="900" />
                <flux:input type="number" wire:model="new.hours" :label="__('Hours')" min="0.5" max="24" step="0.5" />
            </div>
            <flux:input wire:model="new.venue" :label="__('Venue')" :placeholder="__('At the studio')" />
            <flux:textarea wire:model="new.notes" :label="__('Notes')" rows="2" />
            <flux:checkbox wire:model="new.confirm" :label="__('Confirm now (adds it to Google Calendar)')" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">{{ __('Close') }}</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">{{ __('Add booking') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Google Calendar settings --}}
    @if ($this->connection)
        <flux:modal name="google-settings" class="w-full max-w-md">
            <div class="space-y-5">
                <flux:heading size="lg">{{ __('Google Calendar') }}</flux:heading>
                <flux:text>{{ __('Connected as :email.', ['email' => $this->connection->account_email ?? __('the studio account')]) }}</flux:text>
                <form wire:submit="saveCalendarId" class="space-y-3">
                    <flux:input wire:model="calendarId" :label="__('Calendar ID')" :description="__('“primary” is the account’s main calendar. For another calendar, copy its ID from Google Calendar → Settings → Integrate calendar.')" />
                    <flux:button type="submit" size="sm">{{ __('Save') }}</flux:button>
                </form>
                <form method="POST" action="{{ route('admin.bookings.google.disconnect') }}" class="border-t border-zinc-200 pt-5 dark:border-zinc-700">
                    @csrf
                    <flux:button type="submit" size="sm" variant="danger">{{ __('Disconnect Google Calendar') }}</flux:button>
                </form>
            </div>
        </flux:modal>
    @endif
</div>
