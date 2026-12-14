<?php

namespace App\Console\Commands;

use App\Jobs\ProcessMedia;
use App\Models\Media;
use App\Services\Media\MediaLibrary;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('media:optimize {--all : Re-process every image, not only unprocessed/failed ones} {--id=* : Only these media ids} {--queue : Queue jobs instead of running inline}')]
#[Description('Backfill: optimize existing media library images and (re)generate variants')]
class OptimizeMedia extends Command
{
    public function handle(MediaLibrary $library): int
    {
        $query = Media::query()->orderBy('id');

        if ($ids = $this->option('id')) {
            $query->whereKey($ids);
        } elseif (! $this->option('all')) {
            $query->where(fn ($q) => $q->where('status', '!=', Media::STATUS_READY)->orWhereNull('variants'));
        }

        $total = (clone $query)->count();
        if ($total === 0) {
            $this->info('Nothing to optimize.');

            return self::SUCCESS;
        }

        $failed = 0;
        $this->withProgressBar($query->lazyById(50), function (Media $media) use ($library, &$failed) {
            if ($this->option('queue')) {
                ProcessMedia::dispatch($media->id);

                return;
            }
            if (! $library->process($media)) {
                $failed++;
            }
        });
        $this->newLine();

        $this->info(sprintf('%s %d image(s); %d failed.', $this->option('queue') ? 'Queued' : 'Processed', $total, $failed));

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
