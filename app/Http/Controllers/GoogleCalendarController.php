<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\GoogleCalendarConnection;
use App\Services\Bookings\BookingCalendarSync;
use App\Services\Bookings\BookingManager;
use App\Services\GoogleCalendar\GoogleCalendarClient;
use App\Services\GoogleCalendar\GoogleCalendarException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Connects the studio's Google Calendar with OAuth (an administrator signs in
 * with the studio Google account) and disconnects it again.
 */
class GoogleCalendarController extends Controller
{
    public function __construct(private readonly GoogleCalendarClient $google) {}

    public function connect(Request $request): RedirectResponse
    {
        if (! $this->google->isConfigured()) {
            return to_route('dashboard')->with('google_error', 'Add GOOGLE_CALENDAR_CLIENT_ID and GOOGLE_CALENDAR_CLIENT_SECRET to .env first.');
        }

        $state = Str::random(40);
        $request->session()->put('google_calendar_state', $state);

        return redirect()->away($this->google->authorizationUrl($state));
    }

    public function callback(Request $request, BookingManager $bookings): RedirectResponse
    {
        $expected = $request->session()->pull('google_calendar_state');

        if (! is_string($expected) || ! hash_equals($expected, (string) $request->query('state'))) {
            return to_route('dashboard')->with('google_error', 'The Google sign-in expired. Please try connecting again.');
        }

        if ($request->filled('error') || ! $request->filled('code')) {
            return to_route('dashboard')->with('google_error', 'Google Calendar was not connected ('.($request->query('error') ?: 'no code').').');
        }

        try {
            $tokens = $this->google->exchangeCode((string) $request->query('code'));
        } catch (GoogleCalendarException $e) {
            report($e);

            return to_route('dashboard')->with('google_error', $e->getMessage());
        }

        $previous = GoogleCalendarConnection::current();
        $refreshToken = $tokens['refresh_token'] ?? $previous?->refresh_token;

        if (blank($refreshToken)) {
            return to_route('dashboard')->with('google_error', 'Google did not grant offline access. Remove the app at myaccount.google.com/permissions and connect again.');
        }

        GoogleCalendarConnection::query()->delete();

        GoogleCalendarConnection::create([
            'connected_by' => $request->user()?->id,
            'account_email' => $tokens['email'],
            'calendar_id' => $previous->calendar_id ?? (string) config('bookings.google.calendar_id'),
            'access_token' => $tokens['access_token'],
            'refresh_token' => $refreshToken,
            'token_expires_at' => now()->addSeconds($tokens['expires_in']),
        ]);

        // Put every upcoming confirmed session on the calendar.
        Booking::query()->where('status', 'confirmed')->where('ends_at', '>', now())
            ->each(fn (Booking $booking) => $bookings->syncLater($booking));

        return to_route('dashboard')->with('google_status', 'Google Calendar connected'.($tokens['email'] ? " ({$tokens['email']})" : '').'.');
    }

    public function disconnect(BookingCalendarSync $sync): RedirectResponse
    {
        $connection = GoogleCalendarConnection::current();

        if ($connection !== null) {
            $this->google->revoke($connection->refresh_token);
            GoogleCalendarConnection::query()->delete();
            $sync->forgetEventCache();
        }

        return to_route('dashboard')->with('google_status', 'Google Calendar disconnected. Existing events stay on the calendar.');
    }
}
