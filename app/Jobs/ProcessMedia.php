<?php

namespace App\Jobs;

use App\Models\Media;
use App\Services\Media\MediaLibrary;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Builds the optimized master and variants for one Media row.
 * Queued when config('images.queue') is true, otherwise dispatched sync.
 */
class ProcessMedia implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 300;

    public function __construct(public int $mediaId)
    {
        $this->onQueue(config('images.queue_name'));
    }

    public function uniqueId(): string
    {
        return (string) $this->mediaId;
    }

    public function handle(MediaLibrary $library): void
    {
        $media = Media::withTrashed()->find($this->mediaId);

        if ($media) {
            $library->process($media, rethrow: true);
        }
    }

    public function failed(?Throwable $e): void
    {
        Media::withTrashed()->whereKey($this->mediaId)->update([
            'status' => Media::STATUS_FAILED,
            'error' => $e?->getMessage() ? 'Processing failed: '.$e->getMessage() : 'Processing failed.',
        ]);
    }
}
