<?php

namespace App\Models;

use Database\Factories\LiveCommentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A viewer comment on a live broadcast. Comments are removed when the broadcast ends.
 *
 * @property int $id
 * @property int $live_broadcast_id
 * @property string $name
 * @property string $body
 */
#[Fillable(['live_broadcast_id', 'name', 'body'])]
class LiveComment extends Model
{
    /** @use HasFactory<LiveCommentFactory> */
    use HasFactory;

    /** @return BelongsTo<LiveBroadcast, $this> */
    public function broadcast(): BelongsTo
    {
        return $this->belongsTo(LiveBroadcast::class, 'live_broadcast_id');
    }
}
