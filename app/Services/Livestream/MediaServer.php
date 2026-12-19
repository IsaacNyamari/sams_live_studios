<?php

namespace App\Services\Livestream;

use App\Models\LiveBroadcast;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Talks to the media server (humsols.com) on behalf of the dashboard.
 */
final class MediaServer
{
    /**
     * Asks the media server to disconnect the encoder publishing this broadcast.
     *
     * Returns true only when the media server confirms the disconnect. The token
     * travels in a header, not the URL, so it stays out of access logs.
     */
    public function dropPublisher(LiveBroadcast $broadcast): bool
    {
        $token = (string) config('livestream.hook_token');

        if ($token === '' || blank($broadcast->stream_key)) {
            return false;
        }

        try {
            $response = Http::timeout(8)
                ->withHeaders(['X-Livestream-Token' => $token])
                ->get(rtrim((string) config('livestream.media_url'), '/').'/control/drop/publisher', [
                    'app' => 'live',
                    'name' => $broadcast->stream_key,
                ]);
        } catch (ConnectionException $exception) {
            report($exception);

            return false;
        }

        return $response->successful();
    }
}
