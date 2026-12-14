<?php

use App\Models\GoogleCalendarConnection;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/*
 * Google Calendar fakes for the booking tests. Google is never called for
 * real: every request goes through Http::fake().
 */

/**
 * Fake Google's OAuth and Calendar endpoints. Overrides are keyed by
 * "METHOD url-pattern" (Str::is wildcards) and win over the defaults.
 *
 * @param  array<string, mixed>  $overrides
 */
function fakeGoogle(array $overrides = []): void
{
    // Start from a clean factory so a later call replaces earlier fakes.
    Http::swap(new Factory(app(Dispatcher::class)));
    Http::preventStrayRequests();

    Http::fake(function (Request $request) use ($overrides) {
        foreach ($overrides as $pattern => $response) {
            if (Str::is($pattern, $request->method().' '.$request->url())) {
                return is_callable($response) ? $response($request) : $response;
            }
        }

        $url = $request->url();

        return match (true) {
            str_contains($url, 'oauth2.googleapis.com/token') => Http::response(['access_token' => 'fresh-token', 'expires_in' => 3600]),
            str_contains($url, 'oauth2.googleapis.com/revoke') => Http::response([]),
            $request->method() === 'POST' => Http::response(['id' => 'evt_123', 'htmlLink' => 'https://calendar.google.com/event?eid=evt_123']),
            $request->method() === 'PATCH' => Http::response(['id' => 'evt_123', 'htmlLink' => 'https://calendar.google.com/event?eid=evt_123']),
            $request->method() === 'DELETE' => Http::response(null, 204),
            default => Http::response(['items' => [], 'nextSyncToken' => 'sync-1']),
        };
    });
}

function connectGoogle(array $attributes = []): GoogleCalendarConnection
{
    return GoogleCalendarConnection::create([
        'account_email' => 'studio@example.com',
        'calendar_id' => 'primary',
        'access_token' => 'valid-token',
        'refresh_token' => 'refresh-token',
        'token_expires_at' => now()->addHour(),
        ...$attributes,
    ]);
}

/** A local (studio timezone) date-time string a given number of days from now. */
function studioDay(int $daysAhead, string $time = '10:00'): string
{
    return now(config('bookings.timezone'))->addDays($daysAhead)->format('Y-m-d').' '.$time;
}
