<?php

namespace App\Services\GoogleCalendar;

use App\Models\GoogleCalendarConnection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * A small client for the Google Calendar REST API (v3) using OAuth tokens an
 * administrator granted. It talks over Laravel's HTTP client, so tests fake
 * Google with Http::fake().
 */
class GoogleCalendarClient
{
    /** Both OAuth client credentials are present in the environment. */
    public function isConfigured(): bool
    {
        return filled(config('bookings.google.client_id')) && filled(config('bookings.google.client_secret'));
    }

    public function redirectUri(): string
    {
        return (string) (config('bookings.google.redirect_uri') ?: route('admin.bookings.google.callback'));
    }

    public function authorizationUrl(string $state): string
    {
        return config('bookings.google.auth_url').'?'.http_build_query([
            'client_id' => config('bookings.google.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => implode(' ', (array) config('bookings.google.scopes')),
            // Offline access + consent so Google always returns a refresh token.
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
            'state' => $state,
        ]);
    }

    /**
     * Exchange an authorization code for tokens.
     *
     * @return array{access_token: string, refresh_token: string|null, expires_in: int, email: string|null}
     */
    public function exchangeCode(string $code): array
    {
        $response = $this->send(fn () => Http::asForm()->post((string) config('bookings.google.token_url'), [
            'code' => $code,
            'client_id' => config('bookings.google.client_id'),
            'client_secret' => config('bookings.google.client_secret'),
            'redirect_uri' => $this->redirectUri(),
            'grant_type' => 'authorization_code',
        ]));

        if ($response->failed() || ! is_string($response->json('access_token'))) {
            throw GoogleCalendarException::fromResponse('finish connecting', $response);
        }

        return [
            'access_token' => (string) $response->json('access_token'),
            'refresh_token' => $response->json('refresh_token'),
            'expires_in' => (int) $response->json('expires_in', 3600),
            'email' => $this->emailFromIdToken($response->json('id_token')),
        ];
    }

    /** Revoke a token at Google (best effort). */
    public function revoke(string $token): void
    {
        try {
            Http::asForm()->timeout(10)->post((string) config('bookings.google.revoke_url'), ['token' => $token]);
        } catch (ConnectionException $e) {
            report($e);
        }
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array<string, mixed>
     */
    public function insertEvent(GoogleCalendarConnection $connection, array $event): array
    {
        $response = $this->send(fn () => $this->api($connection)->post($this->eventsUrl($connection), $event));

        return $this->json('create the event', $response);
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array<string, mixed>
     */
    public function patchEvent(GoogleCalendarConnection $connection, string $eventId, array $event): array
    {
        $response = $this->send(fn () => $this->api($connection)->patch($this->eventsUrl($connection, $eventId), $event));

        return $this->json('update the event', $response);
    }

    /** Delete an event; one that is already gone counts as deleted. */
    public function deleteEvent(GoogleCalendarConnection $connection, string $eventId): void
    {
        $response = $this->send(fn () => $this->api($connection)->delete($this->eventsUrl($connection, $eventId)));

        if ($response->failed() && ! in_array($response->status(), [404, 410], true)) {
            throw GoogleCalendarException::fromResponse('delete the event', $response);
        }
    }

    /**
     * List events, following every page.
     *
     * @param  array<string, scalar>  $query
     * @return array{items: list<array<string, mixed>>, nextSyncToken: string|null}
     */
    public function listEvents(GoogleCalendarConnection $connection, array $query = []): array
    {
        $items = [];
        $pageToken = null;

        do {
            $params = array_filter([...$query, 'maxResults' => 2500, 'pageToken' => $pageToken], fn ($v) => $v !== null);
            $response = $this->send(fn () => $this->api($connection)->get($this->eventsUrl($connection), $params));
            $page = $this->json('list events', $response);

            foreach ((array) ($page['items'] ?? []) as $item) {
                if (is_array($item)) {
                    $items[] = $item;
                }
            }

            $pageToken = $page['nextPageToken'] ?? null;
        } while (is_string($pageToken) && $pageToken !== '');

        return ['items' => $items, 'nextSyncToken' => isset($page['nextSyncToken']) ? (string) $page['nextSyncToken'] : null];
    }

    private function api(GoogleCalendarConnection $connection): PendingRequest
    {
        return Http::withToken($this->accessToken($connection))->acceptJson()->timeout(15);
    }

    private function eventsUrl(GoogleCalendarConnection $connection, ?string $eventId = null): string
    {
        $url = config('bookings.google.api_url').'/calendars/'.rawurlencode($connection->calendar_id).'/events';

        return $eventId === null ? $url : $url.'/'.rawurlencode($eventId);
    }

    /** A valid access token, refreshed with the stored refresh token when needed. */
    private function accessToken(GoogleCalendarConnection $connection): string
    {
        if ($connection->accessTokenIsFresh()) {
            return (string) $connection->access_token;
        }

        $response = $this->send(fn () => Http::asForm()->post((string) config('bookings.google.token_url'), [
            'client_id' => config('bookings.google.client_id'),
            'client_secret' => config('bookings.google.client_secret'),
            'refresh_token' => $connection->refresh_token,
            'grant_type' => 'refresh_token',
        ]));

        if ($response->failed() || ! is_string($response->json('access_token'))) {
            $exception = GoogleCalendarException::fromResponse('refresh its access', $response);
            $connection->forceFill(['last_error' => $response->json('error') === 'invalid_grant'
                ? 'Google revoked access. Reconnect the calendar.'
                : $exception->getMessage()])->save();

            throw $exception;
        }

        $connection->forceFill([
            'access_token' => $response->json('access_token'),
            'token_expires_at' => now()->addSeconds((int) $response->json('expires_in', 3600)),
        ])->save();

        return (string) $connection->access_token;
    }

    /**
     * @param  callable(): Response  $request
     */
    private function send(callable $request): Response
    {
        try {
            return $request();
        } catch (ConnectionException $e) {
            throw new GoogleCalendarException('Google Calendar could not be reached: '.$e->getMessage());
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function json(string $action, Response $response): array
    {
        if ($response->failed()) {
            throw GoogleCalendarException::fromResponse($action, $response);
        }

        $json = $response->json();

        return is_array($json) ? $json : [];
    }

    /** The account email from the OpenID id_token (received directly from Google over TLS). */
    private function emailFromIdToken(mixed $idToken): ?string
    {
        if (! is_string($idToken) || substr_count($idToken, '.') !== 2) {
            return null;
        }

        $payload = json_decode((string) base64_decode(strtr(explode('.', $idToken)[1], '-_', '+/')), true);

        return is_array($payload) && is_string($payload['email'] ?? null) ? $payload['email'] : null;
    }
}
