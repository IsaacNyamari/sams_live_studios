<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Services\Media\MediaLibrary;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('media:prune {--dry-run : Report what would be removed without deleting}')]
#[Description('Purge media trashed past the retention period and remove orphaned image files')]
class PruneMedia extends Command
{
    /** Files younger than this are never touched (uploads may be in flight). */
    private const int ORPHAN_GRACE_SECONDS = 86_400;

    public function handle(MediaLibrary $library): int
    {
        $dry = (bool) $this->option('dry-run');

        // 1. Trashed media past retention.
        $cutoff = now()->subDays((int) config('images.trash_retention_days'));
        $expired = Media::onlyTrashed()->where('deleted_at', '<', $cutoff)->get();
        foreach ($expired as $media) {
            $this->line(($dry ? '[dry] ' : '')."Purging trashed media #{$media->id} ({$media->original_filename})");
            if (! $dry) {
                $library->forceDelete($media);
            }
        }

        // 2. Files on disk that no Media row (including trashed) knows about.
        $known = [];
        foreach (Media::withTrashed()->cursor() as $media) {
            foreach ($media->storedFiles() as $disk => $paths) {
                foreach ($paths as $path) {
                    $known[$disk][$path] = true;
                }
            }
        }

        $removed = 0;
        $root = trim(config('images.directory'), '/');
        $disks = array_unique([config('images.disk'), config('images.originals_disk')]);

        foreach ($disks as $diskName) {
            $disk = Storage::disk($diskName);
            if (! $disk->exists($root)) {
                continue;
            }

            foreach ($disk->allFiles($root) as $file) {
                if (isset($known[$diskName][$file])) {
                    continue;
                }
                if (time() - $disk->lastModified($file) < self::ORPHAN_GRACE_SECONDS) {
                    continue;
                }

                $this->line(($dry ? '[dry] ' : '')."Removing orphaned file {$diskName}:{$file}");
                if (! $dry) {
                    $disk->delete($file);
                }
                $removed++;
            }

            if (! $dry) {
                // Remove now-empty directories, deepest first.
                $dirs = $disk->allDirectories($root);
                usort($dirs, fn ($a, $b) => substr_count($b, '/') <=> substr_count($a, '/'));
                foreach ($dirs as $dir) {
                    if ($disk->files($dir) === [] && $disk->directories($dir) === []) {
                        $disk->deleteDirectory($dir);
                    }
                }
            }
        }

        $this->info(sprintf('%s %d trashed media and %d orphaned file(s).', $dry ? 'Would purge' : 'Purged', $expired->count(), $removed));

        return self::SUCCESS;
    }
}
