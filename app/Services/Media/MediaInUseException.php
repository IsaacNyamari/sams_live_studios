<?php

namespace App\Services\Media;

use Illuminate\Support\Collection;
use RuntimeException;

class MediaInUseException extends RuntimeException
{
    /** @param Collection<int, array{type: string, label: string, url: string|null}> $usages */
    public function __construct(public readonly Collection $usages)
    {
        parent::__construct('This image is still used in '.$usages->count().' place(s).');
    }
}
