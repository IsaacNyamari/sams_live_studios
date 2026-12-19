<?php

namespace App\Enums;

enum BroadcastStatus: string
{
    /** Stream key created, no signal yet. */
    case Idle = 'idle';

    /** Encoder is publishing to the ingest. */
    case Live = 'live';

    /** Publishing has stopped; the glimpse and YouTube link remain. */
    case Ended = 'ended';

    public function label(): string
    {
        return match ($this) {
            self::Idle => 'Waiting for signal',
            self::Live => 'On air',
            self::Ended => 'Ended',
        };
    }

    /** Flux badge colour. */
    public function color(): string
    {
        return match ($this) {
            self::Idle => 'zinc',
            self::Live => 'red',
            self::Ended => 'green',
        };
    }
}
