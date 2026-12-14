<?php

namespace App\Services\Media;

use App\Jobs\ProcessMedia;
use App\Models\Album;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Http\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Owns the lifecycle of every stored image: intake (validate + dedupe),
 * processing, replacement, reference tracking and safe deletion.
 *
 * Replacement semantics: the Media row (and so every reference to it) is
 * kept; new files are written under a new directory with new filenames, so
 * URLs change and browsers/CDNs can never serve a stale copy. Old files are
 * removed once the new ones exist.
 */
class MediaLibrary
{
    /** Human labels + admin routes for each owner type (for "where used"). */
    private const array OWNERS = [
        Post::class => ['Blog post', 'admin.posts.edit', 'title'],
        Project::class => ['Project', 'admin.projects.edit', 'title'],
        Service::class => ['Service', 'admin.services.edit', 'title'],
        Testimonial::class => ['Testimonial', 'admin.testimonials.edit', 'author_name'],
        Page::class => ['Page', 'admin.pages.edit', 'title'],
        SiteSetting::class => ['Site settings', 'admin.settings', 'site_name'],
    ];

    public function __construct(private ImageOptimizer $optimizer) {}

    /**
     * Validate and store an upload, reusing an identical existing image.
     *
     * @param  array<string, mixed>  $attributes  alt_text / title / caption
     *
     * @throws ImageValidationException
     */
    public function store(UploadedFile $file, ?User $uploader = null, array $attributes = []): StoreResult
    {
        $source = (string) $file->getRealPath();
        $inspection = $this->optimizer->inspect($source, $file->getClientOriginalName());

        $existing = Media::withTrashed()->where('hash', $inspection->hash)->first();
        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }
            if ($existing->status === Media::STATUS_FAILED) {
                $this->dispatchProcessing($existing);
            }

            return new StoreResult($existing->refresh(), duplicate: true);
        }

        $directory = $this->newDirectory();
        $originalName = 'original.'.$inspection->extension;
        Storage::disk(config('images.originals_disk'))->putFileAs($directory, new File($source), $originalName);

        $media = Media::create([
            'disk' => config('images.disk'),
            'original_disk' => config('images.originals_disk'),
            'original_path' => $directory.'/'.$originalName,
            'original_filename' => Str::limit($this->cleanFilename($file->getClientOriginalName()), 250, ''),
            'original_size' => $inspection->size,
            'mime_type' => $inspection->mime,
            'width' => $inspection->width,
            'height' => $inspection->height,
            'hash' => $inspection->hash,
            'title' => $attributes['title'] ?? $this->titleFromFilename($file->getClientOriginalName()),
            'alt_text' => $attributes['alt_text'] ?? null,
            'caption' => $attributes['caption'] ?? null,
            'status' => Media::STATUS_PENDING,
            'uploaded_by' => $uploader?->id,
        ]);

        $this->dispatchProcessing($media);

        return new StoreResult($media->refresh());
    }

    /**
     * Swap the image behind an existing Media row; every reference follows.
     *
     * @throws ImageValidationException
     */
    public function replace(Media $media, UploadedFile $file): Media
    {
        $source = (string) $file->getRealPath();
        $inspection = $this->optimizer->inspect($source, $file->getClientOriginalName());

        $oldOriginalDisk = $media->original_disk;
        $oldOriginalPath = $media->original_path;

        $directory = $this->newDirectory();
        $originalName = 'original.'.$inspection->extension;
        Storage::disk(config('images.originals_disk'))->putFileAs($directory, new File($source), $originalName);

        $media->update([
            'original_disk' => config('images.originals_disk'),
            'original_path' => $directory.'/'.$originalName,
            'original_filename' => Str::limit($this->cleanFilename($file->getClientOriginalName()), 250, ''),
            'original_size' => $inspection->size,
            'mime_type' => $inspection->mime,
            'width' => $inspection->width,
            'height' => $inspection->height,
            'hash' => $inspection->hash,
            'status' => Media::STATUS_PENDING,
            'error' => null,
        ]);

        $old = Storage::disk($oldOriginalDisk);
        $old->delete($oldOriginalPath);
        $this->deleteDirectoryIfEmpty($oldOriginalDisk, dirname($oldOriginalPath));

        $this->dispatchProcessing($media);

        return $media->refresh();
    }

    public function dispatchProcessing(Media $media): void
    {
        if (config('images.queue')) {
            $media->update(['status' => Media::STATUS_PENDING]);
            ProcessMedia::dispatch($media->id);

            return;
        }

        $this->process($media);
    }

    /**
     * Run the optimizer for a Media row. Never leaves the row half-updated:
     * on failure the previous variants stay in place and the error is stored.
     */
    public function process(Media $media, bool $rethrow = false): bool
    {
        $media->update(['status' => Media::STATUS_PROCESSING, 'error' => null]);

        $publicDisk = Storage::disk($media->disk);
        $directory = dirname($media->original_path);
        $previousFiles = $media->storedFiles()[$media->disk] ?? [];
        $tmp = tempnam(sys_get_temp_dir(), 'media');

        try {
            $stream = Storage::disk($media->original_disk)->readStream($media->original_path);
            if (! $stream) {
                throw new \RuntimeException('Original file is missing.');
            }
            $out = fopen((string) $tmp, 'wb');
            if (! $out) {
                throw new \RuntimeException('Could not create a temporary file.');
            }
            stream_copy_to_stream($stream, $out);
            fclose($out);
            fclose($stream);

            $result = $this->optimizer->optimize((string) $tmp, $media->mime_type, $directory);

            $media->update([
                'path' => $result['path'],
                'width' => $result['width'],
                'height' => $result['height'],
                'size' => $result['size'],
                'has_alpha' => $result['has_alpha'],
                'is_animated' => $result['is_animated'],
                'variants' => $result['variants'],
                'status' => Media::STATUS_READY,
                'error' => null,
                'processed_at' => now(),
            ]);

            $publicDisk->delete(array_values(array_diff($previousFiles, $result['files'])));
            foreach (array_unique(array_map('dirname', $previousFiles)) as $oldDir) {
                if ($oldDir !== $directory) {
                    $this->deleteDirectoryIfEmpty($media->disk, $oldDir);
                }
            }

            return true;
        } catch (Throwable $e) {
            Log::error('Image processing failed', ['media_id' => $media->id, 'exception' => $e]);

            // Remove partial output, keep the previous good files.
            $partial = array_diff($publicDisk->files($directory), $previousFiles);
            $publicDisk->delete(array_values($partial));

            $media->update([
                'status' => Media::STATUS_FAILED,
                'error' => $e instanceof ImageValidationException
                    ? $e->getMessage()
                    : 'Processing failed. The original was kept; try "Reprocess" or replace the file.',
            ]);

            if ($rethrow) {
                throw $e;
            }

            return false;
        } finally {
            if ($tmp && is_file($tmp)) {
                @unlink($tmp);
            }
        }
    }

    /**
     * Where this media is referenced.
     *
     * @return Collection<int, array{type: string, label: string, url: string|null}>
     */
    public function usages(Media $media): Collection
    {
        $usages = collect();

        DB::table('mediables')->where('media_id', $media->id)->get()
            ->groupBy('mediable_type')
            ->each(function (Collection $rows, string $type) use ($usages) {
                [$label, $route, $attr] = self::OWNERS[$type] ?? [class_basename($type), null, 'id'];
                $models = class_exists($type) ? $type::query()->whereKey($rows->pluck('mediable_id'))->get()->keyBy('id') : collect();

                foreach ($rows as $row) {
                    $model = $models->get($row->mediable_id);
                    $param = $model instanceof Page ? $model->key : $row->mediable_id;
                    $usages->push([
                        'type' => $label,
                        'label' => ($model->{$attr} ?? '#'.$row->mediable_id).' · '.$row->collection,
                        'url' => $route && Route::has($route) ? route($route, $type === SiteSetting::class ? [] : [$param]) : null,
                    ]);
                }
            });

        $albumIds = DB::table('album_media')->where('media_id', $media->id)->pluck('album_id');
        Album::withTrashed()->whereKey($albumIds)->get()->each(fn (Album $album) => $usages->push([
            'type' => 'Gallery album',
            'label' => $album->title.($album->trashed() ? ' (in trash)' : ''),
            'url' => Route::has('admin.gallery.albums.edit') ? route('admin.gallery.albums.edit', $album->id) : null,
        ]));

        Album::withTrashed()->where('cover_media_id', $media->id)->get()->each(fn (Album $album) => $usages->push([
            'type' => 'Album cover',
            'label' => $album->title.($album->trashed() ? ' (in trash)' : ''),
            'url' => Route::has('admin.gallery.albums.edit') ? route('admin.gallery.albums.edit', $album->id) : null,
        ]));

        return $usages->values();
    }

    /**
     * Soft-delete media that is not used anywhere.
     *
     * @throws MediaInUseException
     */
    public function delete(Media $media): void
    {
        if ($media->isReferenced()) {
            throw new MediaInUseException($this->usages($media));
        }

        $media->delete();
    }

    /**
     * Detach every reference, then permanently remove the row and all files.
     * Only for explicit, authorized force-deletes and trash purging.
     */
    public function forceDelete(Media $media): void
    {
        $files = $media->storedFiles();

        DB::transaction(function () use ($media) {
            DB::table('mediables')->where('media_id', $media->id)->delete();
            DB::table('album_media')->where('media_id', $media->id)->delete();
            DB::table('albums')->where('cover_media_id', $media->id)->update(['cover_media_id' => null]);
            $media->forceDelete();
        });

        foreach ($files as $disk => $paths) {
            Storage::disk($disk)->delete($paths);
            foreach (array_unique(array_map('dirname', $paths)) as $dir) {
                $this->deleteDirectoryIfEmpty($disk, $dir);
            }
        }
    }

    public function restore(Media $media): void
    {
        $media->restore();
    }

    private function newDirectory(): string
    {
        return trim(config('images.directory'), '/').'/'.now()->format('Y/m').'/'.Str::uuid();
    }

    private function deleteDirectoryIfEmpty(string $disk, string $directory): void
    {
        $storage = Storage::disk($disk);
        if ($directory !== '' && $directory !== '.' && $storage->exists($directory)
            && $storage->files($directory) === [] && $storage->directories($directory) === []) {
            $storage->deleteDirectory($directory);
        }
    }

    private function cleanFilename(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));

        return preg_replace('/[^\pL\pN._\- ]+/u', '', $name) ?: 'image';
    }

    private function titleFromFilename(string $name): string
    {
        $base = pathinfo($this->cleanFilename($name), PATHINFO_FILENAME);

        return Str::limit(Str::headline(str_replace(['_', '-'], ' ', $base)), 120, '');
    }
}
