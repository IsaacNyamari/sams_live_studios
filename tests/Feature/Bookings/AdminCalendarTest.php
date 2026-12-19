<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use App\Notifications\BookingUpdated;
use App\Notifications\NewBookingRequest;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();
    fakeGoogle();
});

test('only staff with bookings.manage get the calendar', function () {
    (new RolesAndPermissionsSeeder)->run();

    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk()->assertDontSee('Awaiting confirmation');
    Livewire::actingAs(User::factory()->create())->test('bookings.calendar')->assertForbidden();

    $this->actingAs(userWithRole('editor'))->get(route('admin.bookings.google.connect'))->assertForbidden();
    $this->actingAs(userWithRole('admin'))->get(route('dashboard'))->assertOk()->assertSee('Awaiting confirmation');
});

test('the month and week views show bookings and other Google events', function () {
    connectGoogle();
    $day = now(config('bookings.timezone'))->addDays(3);
    $booking = Booking::factory()->confirmed()->at($day->format('Y-m-d').' 14:00')->create(['name' => 'Kamau Choir', 'google_event_id' => 'evt_1']);
    Booking::factory()->cancelled()->at($day->format('Y-m-d').' 09:00')->create(['name' => 'Cancelled Client']);

    fakeGoogle(['GET *calendar/v3/calendars/primary/events*' => Http::response(['items' => [
        ['id' => 'evt_1', 'summary' => 'Our own event', 'start' => ['dateTime' => $booking->starts_at->toIso8601String()], 'end' => ['dateTime' => $booking->ends_at->toIso8601String()],
            'extendedProperties' => ['private' => ['sams_booking_id' => (string) $booking->id]]],
        ['id' => 'other', 'summary' => 'Equipment service', 'htmlLink' => 'https://calendar.google.com/x',
            'start' => ['dateTime' => $day->setTime(8, 0)->toIso8601String()], 'end' => ['dateTime' => $day->setTime(9, 0)->toIso8601String()]],
    ]])]);

    $calendar = Livewire::actingAs(userWithRole('admin'))
        ->withQueryParams(['date' => $day->format('Y-m-d')])
        ->test('bookings.calendar')
        ->assertSee('Kamau Choir')
        ->assertSee('Equipment service')
        ->assertDontSee('Our own event')
        ->assertDontSee('Cancelled Client')
        ->assertSee($day->format('F Y'));

    $calendar->call('setView', 'week')->assertSee('Kamau Choir')->assertSee('14:00')
        ->set('showCancelled', true)->assertSee('Cancelled Client')
        ->call('next')->assertDontSee('Kamau Choir');
});

test('confirming a booking creates the Google event', function () {
    connectGoogle();
    $booking = Booking::factory()->at(studioDay(4, '10:00'), 3)->create(['name' => 'Jane Wanjiku', 'service' => 'podcast']);

    Livewire::actingAs(userWithRole('admin'))->test('bookings.calendar')
        ->call('open', $booking->id)
        ->call('confirm')
        ->assertHasNoErrors();

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Confirmed)
        ->and($booking->google_event_id)->toBe('evt_123')
        ->and($booking->google_event_link)->toContain('evt_123')
        ->and($booking->google_sync_error)->toBeNull();

    Http::assertSent(fn (Request $r) => $r->method() === 'POST'
        && $r->url() === 'https://www.googleapis.com/calendar/v3/calendars/primary/events'
        && $r->hasHeader('Authorization', 'Bearer valid-token')
        && $r['summary'] === 'Podcast Recording — Jane Wanjiku'
        && $r['start']['timeZone'] === 'Africa/Nairobi'
        && str_starts_with($r['start']['dateTime'], substr(studioDay(4), 0, 10).'T10:00:00+03:00')
        && str_starts_with($r['end']['dateTime'], substr(studioDay(4), 0, 10).'T13:00:00+03:00')
        && $r['extendedProperties']['private']['sams_booking_id'] === (string) $booking->id);

    Notification::assertSentOnDemand(BookingUpdated::class, fn (BookingUpdated $n) => $n->event === 'confirmed');
});

test('rescheduling and cancelling update and delete the Google event', function () {
    connectGoogle();
    $booking = Booking::factory()->confirmed()->at(studioDay(4, '10:00'))->create(['google_event_id' => 'evt_9']);

    $calendar = Livewire::actingAs(userWithRole('admin'))->test('bookings.calendar')
        ->call('open', $booking->id)
        ->set('moveDate', substr(studioDay(6), 0, 10))->set('moveTime', '15:30')->set('moveHours', '1.5')
        ->call('reschedule')->assertHasNoErrors();

    expect($booking->fresh()->localStart()->format('Y-m-d H:i'))->toBe(substr(studioDay(6), 0, 10).' 15:30')
        ->and($booking->fresh()->durationHours())->toBe(1.5);
    Http::assertSent(fn (Request $r) => $r->method() === 'PATCH' && str_ends_with($r->url(), '/events/evt_9')
        && str_contains($r['start']['dateTime'], 'T15:30:00+03:00'));

    $calendar->set('cancelReason', 'Studio maintenance')->call('cancel')->assertHasNoErrors();

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Cancelled)
        ->and($booking->cancellation_reason)->toBe('Studio maintenance')
        ->and($booking->google_event_id)->toBeNull();
    Http::assertSent(fn (Request $r) => $r->method() === 'DELETE' && str_ends_with($r->url(), '/events/evt_123'));
    Notification::assertSentOnDemand(BookingUpdated::class, fn (BookingUpdated $n) => $n->event === 'cancelled');
});

test('a confirmed booking deleted in Google is recreated on the next change', function () {
    connectGoogle();
    $booking = Booking::factory()->confirmed()->create(['google_event_id' => 'gone']);
    fakeGoogle(['PATCH *' => Http::response(['error' => ['message' => 'Not Found']], 404)]);

    Livewire::actingAs(userWithRole('admin'))->test('bookings.calendar')->call('open', $booking->id)->call('retrySync');

    expect($booking->fresh()->google_event_id)->toBe('evt_123');
});

test('confirming cannot double-book the studio', function () {
    Booking::factory()->confirmed()->at(studioDay(4, '10:00'), 4)->create();
    $clash = Booking::factory()->at(studioDay(4, '12:00'))->create();

    Livewire::actingAs(userWithRole('admin'))->test('bookings.calendar')
        ->call('open', $clash->id)->call('confirm')->assertHasErrors('slot');

    expect($clash->fresh()->status)->toBe(BookingStatus::Pending);
});

test('a Google failure is recorded and can be retried', function () {
    connectGoogle();
    $booking = Booking::factory()->create();
    fakeGoogle(['POST *calendar/v3*' => Http::response(['error' => ['message' => 'Rate limit exceeded']], 429)]);

    $calendar = Livewire::actingAs(userWithRole('admin'))->test('bookings.calendar')
        ->call('open', $booking->id)->call('confirm')->assertHasNoErrors();

    expect($booking->fresh()->status)->toBe(BookingStatus::Confirmed)
        ->and($booking->fresh()->google_sync_error)->toContain('Rate limit exceeded')
        ->and($booking->fresh()->google_event_id)->toBeNull();
    $calendar->assertSee('Rate limit exceeded')->assertSee('1 session not synced');

    fakeGoogle();
    $calendar->call('retrySync');

    expect($booking->fresh()->google_event_id)->toBe('evt_123')->and($booking->fresh()->google_sync_error)->toBeNull();
});

test('without a Google connection bookings still work and nothing is sent', function () {
    $booking = Booking::factory()->create();

    Livewire::actingAs(userWithRole('admin'))->test('bookings.calendar')
        ->assertSee('Connect Google Calendar')
        ->call('open', $booking->id)->call('confirm');

    expect($booking->fresh()->status)->toBe(BookingStatus::Confirmed);
    Http::assertNothingSent();
});

test('staff can add a confirmed booking taken by phone', function () {
    connectGoogle();

    Livewire::actingAs(userWithRole('admin'))->test('bookings.calendar')
        ->set('new.name', 'Walk-in Client')->set('new.email', 'walkin@example.com')
        ->set('new.service', 'music')->set('new.date', substr(studioDay(2), 0, 10))->set('new.time', '18:00')->set('new.hours', '2')
        ->call('createBooking')->assertHasNoErrors();

    $booking = Booking::sole();
    expect($booking->source)->toBe('studio')
        ->and($booking->status)->toBe(BookingStatus::Confirmed)
        ->and($booking->google_event_id)->toBe('evt_123');
    Notification::assertNotSentTo(Notification::route('mail', config('site.contact.inbox')), NewBookingRequest::class);
});

test('a link to a booking opens it on the calendar', function () {
    $booking = Booking::factory()->create(['name' => 'Linked Customer']);

    Livewire::actingAs(userWithRole('admin'))->withQueryParams(['booking' => $booking->id])
        ->test('bookings.calendar')->assertSet('selected', $booking->id)->assertSee($booking->reference);
});

test('an admin can delete a booking and its Google event', function () {
    connectGoogle();
    $booking = Booking::factory()->confirmed()->at(studioDay(4, '10:00'))->create(['google_event_id' => 'evt_9']);

    Livewire::actingAs(userWithRole('admin'))->test('bookings.calendar')
        ->call('open', $booking->id)
        ->call('deleteBooking')->assertHasNoErrors();

    expect(Booking::query()->find($booking->id))->toBeNull();
    Http::assertSent(fn (Request $r) => $r->method() === 'DELETE' && str_ends_with($r->url(), '/events/evt_9'));
});

test('a booking is kept when Google refuses to delete its event', function () {
    connectGoogle();
    fakeGoogle(['DELETE *events/evt_9' => Http::response('error', 500)]);
    $booking = Booking::factory()->confirmed()->at(studioDay(4, '10:00'))->create(['google_event_id' => 'evt_9']);

    Livewire::actingAs(userWithRole('admin'))->test('bookings.calendar')
        ->call('open', $booking->id)
        ->call('deleteBooking');

    expect(Booking::query()->find($booking->id))->not->toBeNull();
});

test('a booking without a Google event is deleted directly', function () {
    $booking = Booking::factory()->create(['google_event_id' => null]);

    Livewire::actingAs(userWithRole('admin'))->test('bookings.calendar')
        ->call('open', $booking->id)
        ->call('deleteBooking');

    expect(Booking::query()->find($booking->id))->toBeNull();
});
