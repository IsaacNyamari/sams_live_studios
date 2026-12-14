<?php

namespace App\Services\Media;

use App\Models\Media;

final readonly class StoreResult
{
    public function __construct(
        public Media $media,
        public bool $duplicate = false,
    ) {}
}
