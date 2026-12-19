<?php

namespace App\Http\Controllers;

use App\Enums\BroadcastStatus;
use App\Models\LiveBroadcast;
use App\Models\LiveComment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Public livestream endpoints used by the live page, plus the token-protected hooks
 * that the nginx RTMP module calls when a broadcast starts, stops or leaves a glimpse.
 */
class LivestreamController extends Controller
{
    /**
     * What the live page shows: the broadcast on air, else the latest glimpse.
     */
    public function status(): JsonResponse
    {
        $broadcast = LiveBroadcast::query()->live()->latest('started_at')->first()
            ?? LiveBroadcast::query()
                ->where('status', BroadcastStatus::Ended)
                ->whereNotNull('glimpse_path')
                ->latest('ended_at')
                ->first();

        if (! $broadcast) {
            return response()->json(['state' => 'off', 'broadcast' => null]);
        }

        return response()->json([
            'state' => $broadcast->isLive() ? 'live' : 'ended',
            'broadcast' => [
                'id' => $broadcast->id,
                'title' => $broadcast->title,
                'description' => $broadcast->description,
                'started_at' => $broadcast->started_at?->toIso8601String(),
                'playback_url' => $broadcast->playbackUrl(),
                'glimpse_url' => $broadcast->glimpseUrl(),
                'youtube_url' => $broadcast->youtube_url,
            ],
        ]);
    }

    /**
     * Comments for the broadcast on air, newer than ?after=<id>.
     */
    public function comments(Request $request): JsonResponse
    {
        $broadcast = LiveBroadcast::query()->live()->latest('started_at')->first();

        if (! $broadcast) {
            return response()->json(['comments' => []]);
        }

        $comments = $broadcast->comments()
            ->where('id', '>', (int) $request->integer('after'))
            ->limit(100)
            ->get(['id', 'name', 'body', 'created_at'])
            ->map(fn (LiveComment $comment) => [
                'id' => $comment->id,
                'name' => $comment->name,
                'body' => $comment->body,
                'time' => $comment->created_at->format('H:i'),
            ]);

        return response()->json(['comments' => $comments]);
    }

    public function storeComment(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:40'],
            'body' => ['required', 'string', 'min:1', 'max:300'],
            // Honeypot: real visitors leave this empty.
            'website' => ['nullable', 'prohibited'],
        ]);

        $broadcast = LiveBroadcast::query()->live()->latest('started_at')->first();

        if (! $broadcast) {
            return response()->json(['message' => 'Comments open when we go live.'], 422);
        }

        $comment = $broadcast->comments()->create([
            'name' => Str::squish(strip_tags($data['name'])),
            'body' => Str::squish(strip_tags($data['body'])),
        ]);

        return response()->json([
            'comment' => [
                'id' => $comment->id,
                'name' => $comment->name,
                'body' => $comment->body,
                'time' => $comment->created_at->format('H:i'),
            ],
        ], 201);
    }

    /**
     * Called by nginx-rtmp with the shared token. Accepted = 2xx, rejected = anything else.
     */
    public function hook(Request $request, string $event): Response
    {
        // Only the RTMP server knows the token; it is sent as ?token= on every callback.
        abort_unless(
            filled(config('livestream.hook_token')) && hash_equals((string) config('livestream.hook_token'), (string) $request->query('token')),
            403,
        );

        return match ($event) {
            'publish' => $this->publish($request),
            'done' => $this->done($request),
            'glimpse' => $this->glimpse($request),
            default => abort(404),
        };
    }

    private function publish(Request $request): Response
    {
        $broadcast = $this->broadcastForKey((string) $request->input('name'));
        abort_if($broadcast === null, 403);

        $broadcast->update([
            'status' => BroadcastStatus::Live,
            'started_at' => $broadcast->started_at ?? now(),
            'ended_at' => null,
        ]);

        return response('ok');
    }

    private function done(Request $request): Response
    {
        $broadcast = $this->broadcastForKey((string) $request->input('name'));
        abort_if($broadcast === null, 403);

        $broadcast->update([
            'status' => BroadcastStatus::Ended,
            'ended_at' => now(),
        ]);

        // Viewer comments are live data; they are not kept once the broadcast ends.
        $broadcast->comments()->delete();

        return response('ok');
    }

    private function glimpse(Request $request): Response
    {
        $playbackId = (string) $request->input('playback');
        $broadcast = LiveBroadcast::query()->where('playback_id', $playbackId)->first();
        abort_if($broadcast === null, 404);

        // The relay only calls this after it has written the file on the media server.
        $broadcast->update(['glimpse_path' => $broadcast->glimpsePathFor($playbackId)]);

        return response('ok');
    }

    /** The publish name is "<playback_id>-<secret>"; it must match the stored key exactly. */
    private function broadcastForKey(string $name): ?LiveBroadcast
    {
        if (! preg_match('/^([A-Za-z0-9]{'.LiveBroadcast::PLAYBACK_ID_LENGTH.'})-[A-Za-z0-9]+$/', $name, $m)) {
            return null;
        }

        $broadcast = LiveBroadcast::query()->where('playback_id', $m[1])->first();

        return $broadcast && $broadcast->matchesStreamKey($name) ? $broadcast : null;
    }
}
