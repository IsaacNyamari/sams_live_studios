<?php

namespace App\Models;

use App\Enums\BroadcastStatus;
use Carbon\CarbonImmutable;
use Database\Factories\LiveBroadcastFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * One livestream event. Only the glimpse (<= 60 seconds) is kept after it ends;
 * the full broadcast lives on YouTube.
 *
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property string|null $youtube_url
 * @property string $playback_id
 * @property string $stream_key
 * @property BroadcastStatus $status
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $ended_at
 * @property string|null $glimpse_path
 */
// stream_key and playback_id are deliberately not fillable: they are set in code only.
#[Fillable(['title', 'description', 'youtube_url', 'created_by', 'status', 'started_at', 'ended_at', 'glimpse_path'])]
class LiveBroadcast extends Model
{
    /** @use HasFactory<LiveBroadcastFactory> */
    use HasFactory;

    public const int PLAYBACK_ID_LENGTH = 12;

    protected $attributes = [
        'status' => 'idle',
    ];

    protected static function booted(): void
    {
        static::creating(function (LiveBroadcast $broadcast): void {
            $broadcast->playback_id ??= Str::random(self::PLAYBACK_ID_LENGTH);
            $broadcast->stream_key ??= self::makeStreamKey($broadcast->playback_id);
        });
    }

    protected function casts(): array
    {
        return [
            'status' => BroadcastStatus::class,
            'stream_key' => 'encrypted',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public static function makeStreamKey(string $playbackId): string
    {
        return $playbackId.'-'.Str::random(32);
    }

    /** Issue a new secret; the playback id (and past glimpse) stay the same. */
    public function regenerateStreamKey(): void
    {
        $this->forceFill(['stream_key' => self::makeStreamKey($this->playback_id)])->save();
    }

    public function matchesStreamKey(string $key): bool
    {
        return hash_equals((string) $this->stream_key, $key);
    }

    public function isLive(): bool
    {
        return $this->status === BroadcastStatus::Live;
    }

    public function hasEnded(): bool
    {
        return $this->status === BroadcastStatus::Ended;
    }

    /** Marks the broadcast as finished and drops its live viewer comments. */
    public function markEnded(): void
    {
        $this->update([
            'status' => BroadcastStatus::Ended,
            'ended_at' => now(),
        ]);

        // Viewer comments are live data; they are not kept once the broadcast ends.
        $this->comments()->delete();
    }

    /**
     * HLS master playlist for the live page: the player chooses between the full
     * and the low-bitrate copy to match the viewer's connection. Only while on air.
     */
    public function playbackUrl(): ?string
    {
        return $this->isLive() ? config('livestream.media_url').'/hls/'.$this->playback_id.'-master.m3u8' : null;
    }

    public function glimpseUrl(): ?string
    {
        return $this->glimpse_path ? config('livestream.media_url').'/glimpses/'.$this->glimpse_path : null;
    }

    public function glimpsePathFor(string $playbackId): string
    {
        return $playbackId.'.mp4';
    }

    /** @return HasMany<LiveComment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(LiveComment::class)->orderBy('id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @param Builder<static> $query */
    public function scopeLive(Builder $query): void
    {
        $query->where('status', BroadcastStatus::Live);
    }

    /**
     * Not yet ended: waiting for signal or on air.
     *
     * @param  Builder<static>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', [BroadcastStatus::Idle, BroadcastStatus::Live]);
    }
}
