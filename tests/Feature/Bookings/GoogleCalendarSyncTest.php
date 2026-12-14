<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\GoogleCalendarConnection;
use App\Services\Bookings\BookingCalendarSync;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();
    fakeGoogle();
    config([
        'bookings.google.client_id' => 'client-id.apps.googleusercontent.com',
        'bookings.google.client_secret' => 'client-secret',
    ]);
});

test('connecting redirects the admin to Google consent with a state', function () {
    $this->actingAs(userWithRole('admin'))->get(route('admin.bookings.google.connect'))
        ->assertRedirectContains('https://accounts.google.com/o/oauth2/v2/auth')
        ->assertRedirectContains('client_id=client-id.apps.googleusercontent.com')
        ->assertRedirectContains('access_type=offline')
        ->assertRedirectContains(urlencode('https://www.googleapis.com/auth/calendar.events'))
        ->assertSessionHas('google_calendar_state');
});

test('connecting explains missing credentials', function () {
    config(['bookings.google.client_id' => null]);

    $this->actingAs(userWithRole('admin'))->get(route('admin.bookings.google.connect'))
        ->assertRedirect(route('dashboard'))->assertSessionHas('google_error');
});

test('the callback rejects a forged state', function () {
    $this->actingAs(userWithRole('admin'))->withSession(['google_calendar_state' => 'expected'])
        ->get(route('admin.bookings.google.callback', ['state' => 'forged', 'code' => 'abc']))
        ->assertRedirect(route('dashboard'))->assertSessionHas('google_error');

    expect(GoogleCalendarConnection::count())->toBe(0);
    Http::assertNothingSent();
});

test('the callback stores encrypted tokens and pushes upcoming confirmed sessions', function () {
    $admin = userWithRole('admin');
    $booking = Booking::factory()->confirmed()->create();
    $idToken = 'h.'.rtrim(strtr(base64_encode(json_encode(['email' => 'studio@gmail.com'])), '+/', '-_'), '=').'.s';
    fakeGoogle(['POST https://oauth2.googleapis.com/token' => Http::response([
        'access_token' => 'access-1', 'refresh_token' => 'refresh-1', 'expires_in' => 3599, 'id_token' => $idToken,
    ])]);

    $this->actingAs($admin)->withSession(['google_calendar_state' => 'state-123'])
        ->get(route('admin.bookings.google.callback', ['state' => 'state-123', 'code' => 'auth-code']))
        ->assertRedirect(route('dashboard'))->assertSessionHas('google_status');

    $connection = GoogleCalendarConnection::sole();
    expect($connection->refresh_token)->toBe('refresh-1')
        ->and($connection->account_email)->toBe('studio@gmail.com')
        ->and($connection->connected_by)->toBe($admin->id)
        ->and(DB::table('google_calendar_connections')->value('refresh_token'))->not->toContain('refresh-1')
        ->and($booking->fresh()->google_event_id)->toBe('evt_123');

    Http::assertSent(fn (Request $r) => str_contains($r->url(), 'oauth2.googleapis.com/token')
        && $r['grant_type'] === 'authorization_code' && $r['code'] === 'auth-code'
        && $r['redirect_uri'] === route('admin.bookings.google.callback'));
});

test('an expired access token is refreshed before calling the API', function () {
    $connection = connectGoogle(['access_token' => 'old', 'token_expires_at' => now()->subMinute()]);

    app(BookingCalendarSync::class)->push(Booking::factory()->confirmed()->create());

    expect($connection->fresh()->access_token)->toBe('fresh-token');
    Http::assertSent(fn (Request $r) => ($r['grant_type'] ?? null) === 'refresh_token' && $r['refresh_token'] === 'refresh-token');
    Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r->hasHeader('Authorization', 'Bearer fresh-token'));
});

test('a revoked grant asks the admin to reconnect', function () {
    $connection = connectGoogle(['token_expires_at' => now()->subMinute()]);
    fakeGoogle(['POST https://oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant'], 400)]);

    $booking = Booking::factory()->confirmed()->create();

    expect(app(BookingCalendarSync::class)->push($booking))->toBeFalse()
        ->and($connection->fresh()->last_error)->toContain('Reconnect')
        ->and($booking->fresh()->google_sync_error)->not->toBeNull();
});

test('moves and deletions made in Google come back to the bookings', function () {
    $connection = connectGoogle();
    $moved = Booking::factory()->confirmed()->at(studioDay(5, '10:00'))->create(['google_event_id' => 'evt_moved']);
    $deleted = Booking::factory()->confirmed()->create(['google_event_id' => 'evt_deleted']);
    $untouched = Booking::factory()->confirmed()->create(['google_event_id' => 'evt_same']);
    $day = substr(studioDay(7), 0, 10);

    fakeGoogle(['GET *' => Http::response(['nextSyncToken' => 'sync-2', 'items' => [
        ['id' => 'evt_moved', 'status' => 'confirmed', 'extendedProperties' => ['private' => ['sams_booking_id' => (string) $moved->id]],
            'start' => ['dateTime' => "{$day}T16:00:00+03:00"], 'end' => ['dateTime' => "{$day}T18:30:00+03:00"]],
        ['id' => 'evt_deleted', 'status' => 'cancelled', 'extendedProperties' => ['private' => ['sams_booking_id' => (string) $deleted->id]]],
        ['id' => 'evt_same', 'status' => 'confirmed', 'extendedProperties' => ['private' => ['sams_booking_id' => (string) $untouched->id]],
            'start' => ['dateTime' => $untouched->starts_at->toIso8601String()], 'end' => ['dateTime' => $untouched->ends_at->toIso8601String()]],
        ['id' => 'not-ours', 'status' => 'confirmed', 'summary' => 'Lunch', 'start' => ['dateTime' => "{$day}T13:00:00+03:00"], 'end' => ['dateTime' => "{$day}T14:00:00+03:00"]],
    ]])]);

    $this->artisan('bookings:pull-google')->expectsOutputToContain('Updated 2 booking(s)')->assertSuccessful();

    expect($moved->fresh()->localStart()->format('Y-m-d H:i'))->toBe("{$day} 16:00")
        ->and($moved->fresh()->durationHours())->toBe(2.5)
        ->and($deleted->fresh()->status)->toBe(BookingStatus::Cancelled)
        ->and($deleted->fresh()->google_event_id)->toBeNull()
        ->and($untouched->fresh()->updated_at->equalTo($untouched->updated_at))->toBeTrue()
        ->and($connection->fresh()->sync_token)->toBe('sync-2')
        ->and($connection->fresh()->last_pulled_at)->not->toBeNull();

    // Changes from Google are not pushed back.
    Http::assertNotSent(fn (Request $r) => in_array($r->method(), ['POST', 'PATCH', 'DELETE'], true) && str_contains($r->url(), 'calendar/v3'));

    // The next pull is incremental.
    fakeGoogle();
    app(BookingCalendarSync::class)->pull();
    Http::assertSent(fn (Request $r) => str_contains($r->url(), 'syncToken=sync-2'));
});

test('an expired sync token falls back to a full sync', function () {
    $connection = connectGoogle();
    $connection->forceFill(['sync_token' => 'stale'])->save();

    fakeGoogle([
        'GET *syncToken=stale*' => Http::response(['error' => ['message' => 'Sync token is no longer valid']], 410),
        'GET *' => Http::response(['items' => [], 'nextSyncToken' => 'fresh-sync']),
    ]);

    app(BookingCalendarSync::class)->pull();

    expect($connection->fresh()->sync_token)->toBe('fresh-sync');
});

test('sync now pulls changes and pushes unsynced sessions', function () {
    connectGoogle();
    $booking = Booking::factory()->confirmed()->create();

    Livewire::actingAs(userWithRole('admin'))->test('bookings.calendar')->call('syncNow');

    expect($booking->fresh()->google_event_id)->toBe('evt_123');
});

test('admins can change the calendar and disconnect', function () {
    $connection = connectGoogle();
    $booking = Booking::factory()->confirmed()->create(['google_event_id' => 'evt_old']);
    $this->actingAs(userWithRole('admin'));

    Livewire::test('bookings.calendar')->set('calendarId', 'studio@group.calendar.google.com')->call('saveCalendarId')->assertHasNoErrors();

    expect($connection->fresh()->calendar_id)->toBe('studio@group.calendar.google.com')
        ->and($booking->fresh()->google_event_id)->toBeNull();

    $this->post(route('admin.bookings.google.disconnect'))->assertRedirect(route('dashboard'));

    expect(GoogleCalendarConnection::count())->toBe(0);
    Http::assertSent(fn (Request $r) => str_contains($r->url(), 'oauth2.googleapis.com/revoke') && $r['token'] === 'refresh-token');
});

test('the pull command is quiet when Google is not connected', function () {
    $this->artisan('bookings:pull-google')->expectsOutput('Google Calendar is not connected.')->assertSuccessful();
});
