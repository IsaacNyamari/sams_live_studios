<?php

namespace App\Services\GoogleCalendar;

use Illuminate\Http\Client\Response;
use RuntimeException;

class GoogleCalendarException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 0)
    {
        parent::__construct($message, $status);
    }

    public static function fromResponse(string $action, Response $response): self
    {
        $error = $response->json('error');
        $detail = is_array($error) ? ($error['message'] ?? null) : ($response->json('error_description') ?? $error);

        return new self(trim("Google Calendar could not {$action}: ".($detail ?: 'HTTP '.$response->status())), $response->status());
    }

    /** The event (or sync token) no longer exists on Google's side. */
    public function isGone(): bool
    {
        return in_array($this->status, [404, 410], true);
    }
}
