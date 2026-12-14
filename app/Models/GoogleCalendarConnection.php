<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The studio's Google account, connected once by an administrator (OAuth).
 * Only one connection exists at a time.
 *
 * @property int $id
 * @property int|null $connected_by
 * @property string|null $account_email
 * @property string $calendar_id
 * @property string|null $access_token
 * @property string $refresh_token
 * @property CarbonImmutable|null $token_expires_at
 * @property string|null $sync_token
 * @property CarbonImmutable|null $last_pulled_at
 * @property string|null $last_error
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User|null $connectedBy
 */
#[Fillable(['connected_by', 'account_email', 'calendar_id', 'access_token', 'refresh_token', 'token_expires_at'])]
#[Hidden(['access_token', 'refresh_token', 'sync_token'])]
class GoogleCalendarConnection extends Model
{
    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'token_expires_at' => 'datetime',
            'last_pulled_at' => 'datetime',
        ];
    }

    public static function current(): ?self
    {
        return self::query()->latest('id')->first();
    }

    /** @return BelongsTo<User, $this> */
    public function connectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'connected_by');
    }

    public function accessTokenIsFresh(): bool
    {
        return filled($this->access_token)
            && $this->token_expires_at !== null
            && $this->token_expires_at->isAfter(now()->addMinute());
    }
}
