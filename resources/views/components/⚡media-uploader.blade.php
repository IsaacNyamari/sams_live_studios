<?php

use App\Models\Album;
use App\Models\AlbumImage;
use App\Models\Media;
use App\Services\Media\ImageOptimizer;
use App\Services\Media\ImageValidationException;
use App\Services\Media\MediaLibrary;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/*
 * Bulk image uploader shared by the media library and gallery albums.
 *
 * Each file is uploaded on its own (per-file progress) and then processed in
 * its own request via process(), so one bad file never fails the batch and no
 * single request has to optimize a whole batch.
 */
new class extends Component {
    use WithFileUploads;

    #[Locked]
    public ?int $albumId = null;

    /** Optional key so a specific listener (e.g. one media field) can react. */
    #[Locked]
    public ?string $target = null;

    #[Locked]
    public bool $multiple = true;

    /** @var array<string, TemporaryUploadedFile> */
    public array $files = [];

    public function mount(?int $albumId = null, ?string $target = null, bool $multiple = true): void
    {
        $this->target = $target;
        $this->multiple = $multiple;
        $this->authorize('media.upload');
        if ($albumId) {
            $this->authorize('gallery.manage');
        }
        $this->albumId = $albumId;
    }

    /**
     * Validate, optimize and store one uploaded file.
     *
     * @return array{status: string, message: string, thumb?: string|null, mediaId?: int}
     */
    #[Renderless]
    public function process(string $key, MediaLibrary $library): array
    {
        $this->authorize('media.upload');
        if ($this->albumId) {
            $this->authorize('gallery.manage');
        }

        $limiterKey = 'media-upload:'.auth()->id();
        if (RateLimiter::tooManyAttempts($limiterKey, (int) config('images.uploads_per_minute'))) {
            return ['status' => 'error', 'message' => __('Too many uploads. Please wait a minute and retry.')];
        }
        RateLimiter::hit($limiterKey, 60);

        $file = $this->files[$key] ?? null;
        unset($this->files[$key]);

        if (! $file instanceof TemporaryUploadedFile) {
            return ['status' => 'error', 'message' => __('The upload did not arrive. Please retry.')];
        }

        try {
            $result = $library->store($file, auth()->user());
        } catch (ImageValidationException $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        } catch (\Throwable $e) {
            Log::error('Upload failed', ['exception' => $e]);

            return ['status' => 'error', 'message' => __('The upload could not be saved. Please retry.')];
        } finally {
            $file->delete();
        }

        $media = $result->media;
        $status = $result->duplicate ? 'duplicate' : 'ok';
        $message = $result->duplicate
            ? __('Identical image already in the library; reused it.')
            : __('Optimized: :size (from :orig)', [
                'size' => ImageOptimizer::humanBytes((int) $media->size),
                'orig' => ImageOptimizer::humanBytes($media->original_size),
            ]);

        if ($media->status === Media::STATUS_FAILED) {
            return ['status' => 'error', 'message' => $media->error ?: __('Processing failed.')];
        }
        if ($media->status !== Media::STATUS_READY) {
            $message = __('Uploaded; optimizing in the background.');
        }

        if ($this->albumId) {
            $album = Album::findOrFail($this->albumId);
            $exists = AlbumImage::where('album_id', $album->id)->where('media_id', $media->id)->exists();

            if ($exists) {
                return ['status' => 'duplicate', 'message' => __('Already in this album; skipped.'), 'thumb' => $media->url('thumb'), 'mediaId' => $media->id];
            }

            AlbumImage::create([
                'album_id' => $album->id,
                'media_id' => $media->id,
                'sort_order' => (int) AlbumImage::where('album_id', $album->id)->max('sort_order') + 1,
                // Alt text is required for published gallery images.
                'is_published' => filled($media->alt_text),
            ]);

            if (blank($media->alt_text)) {
                $message .= ' '.__('Add alt text to publish it.');
            }
        }

        return ['status' => $status, 'message' => $message, 'thumb' => $media->url('thumb'), 'mediaId' => $media->id];
    }
}; ?>

<div
    x-data="{
        items: [],
        busy: false,
        maxBatch: {{ $multiple ? (int) config('images.max_batch_count') : 1 }},
        maxBytes: {{ (int) config('images.max_upload_bytes') }},
        types: ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
        seq: 0,
        dragging: false,
        add(fileList) {
            let files = Array.from(fileList)
            let queued = this.items.filter(i => i.state === 'queued').length
            for (let file of files) {
                let item = { id: 'f' + Date.now() + '_' + (this.seq++), name: file.name, size: file.size, file, progress: 0, state: 'queued', message: '', thumb: null }
                if (queued >= this.maxBatch) { item.state = 'error'; item.message = 'Batch limit of ' + this.maxBatch + ' files reached.' }
                else if (! this.types.includes(file.type)) { item.state = 'error'; item.message = 'Not a JPEG, PNG, WebP or GIF image.' }
                else if (file.size > this.maxBytes) { item.state = 'error'; item.message = 'Larger than ' + this.human(this.maxBytes) + '.' }
                else if (this.items.some(i => i.state !== 'error' && i.name === file.name && i.size === file.size)) { item.state = 'error'; item.message = 'Duplicate in this selection.' }
                else { queued++ }
                this.items.push(item)
            }
            this.$refs.input.value = ''
            this.run()
        },
        async run() {
            if (this.busy) return
            this.busy = true
            let ids = []
            let next
            while ((next = this.items.find(i => i.state === 'queued'))) {
                await this.uploadOne(next)
                if (next.mediaId && next.state !== 'error') ids.push(next.mediaId)
            }
            this.busy = false
            if (ids.length) $wire.$dispatch('media-uploaded', { albumId: $wire.albumId, target: $wire.target, ids })
        },
        uploadOne(item) {
            return new Promise(resolve => {
                item.state = 'uploading'
                $wire.upload('files.' + item.id, item.file,
                    async () => {
                        item.state = 'processing'
                        item.progress = 100
                        try {
                            let res = await $wire.process(item.id)
                            item.state = res.status
                            item.message = res.message
                            item.thumb = res.thumb || null
                            item.mediaId = res.mediaId || null
                        } catch (e) {
                            item.state = 'error'
                            item.message = 'Server error while processing.'
                        }
                        item.file = null
                        resolve()
                    },
                    () => { item.state = 'error'; item.message = 'Rejected: must be a JPEG, PNG, WebP or GIF under ' + this.human(this.maxBytes) + '.'; item.file = null; resolve() },
                    (e) => { item.progress = e.detail.progress },
                    () => { item.state = 'error'; item.message = 'Upload cancelled.'; item.file = null; resolve() },
                )
            })
        },
        clearDone() { this.items = this.items.filter(i => ['queued', 'uploading', 'processing'].includes(i.state)) },
        human(b) { return b >= 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB' },
        get counts() {
            return {
                ok: this.items.filter(i => i.state === 'ok').length,
                dup: this.items.filter(i => i.state === 'duplicate').length,
                err: this.items.filter(i => i.state === 'error').length,
            }
        },
    }"
    class="space-y-3"
>
    <label
        x-on:dragover.prevent="dragging = true"
        x-on:dragleave.prevent="dragging = false"
        x-on:drop.prevent="dragging = false; add($event.dataTransfer.files)"
        :class="dragging ? 'border-accent bg-accent/5' : 'border-zinc-300 dark:border-zinc-600'"
        class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed px-6 py-8 text-center transition hover:border-zinc-400"
    >
        <flux:icon.arrow-up-tray class="size-6 text-zinc-400" />
        <span class="text-sm font-medium text-zinc-700 dark:text-zinc-200">{{ __('Drop images here or click to choose') }}</span>
        <span class="text-xs text-zinc-500">
            {{ __('JPEG, PNG, WebP or GIF · up to :size each · up to :n per batch · optimized automatically', ['size' => App\Services\Media\ImageOptimizer::humanBytes((int) config('images.max_upload_bytes')), 'n' => config('images.max_batch_count')]) }}
        </span>
        <input x-ref="input" type="file" @if ($multiple) multiple @endif accept="image/jpeg,image/png,image/webp,image/gif" class="sr-only" x-on:change="add($event.target.files)" data-test="media-uploader-input">
    </label>

    <template x-if="items.length">
        <div class="rounded-xl border border-zinc-200 dark:border-zinc-700">
            <div class="flex items-center justify-between border-b border-zinc-200 px-3 py-2 text-xs text-zinc-500 dark:border-zinc-700">
                <span>
                    <span x-text="counts.ok"></span> {{ __('uploaded') }} ·
                    <span x-text="counts.dup"></span> {{ __('reused/skipped') }} ·
                    <span x-text="counts.err"></span> {{ __('failed') }}
                    <span x-show="busy" class="ms-2 text-accent">{{ __('Working…') }}</span>
                </span>
                <button type="button" class="hover:underline" x-show="! busy" x-on:click="clearDone()">{{ __('Clear list') }}</button>
            </div>
            <ul class="max-h-72 divide-y divide-zinc-100 overflow-y-auto dark:divide-zinc-800" aria-live="polite">
                <template x-for="item in items" :key="item.id">
                    <li class="flex items-center gap-3 px-3 py-2">
                        <div class="size-10 shrink-0 overflow-hidden rounded bg-zinc-100 dark:bg-zinc-800">
                            <img x-show="item.thumb" :src="item.thumb" alt="" class="size-full object-cover">
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="truncate text-sm" x-text="item.name"></span>
                                <span class="shrink-0 text-xs text-zinc-500" x-text="human(item.size)"></span>
                            </div>
                            <div x-show="item.state === 'uploading' || item.state === 'processing'" class="mt-1 h-1.5 overflow-hidden rounded bg-zinc-200 dark:bg-zinc-700">
                                <div class="h-full bg-accent transition-all" :style="'width:' + item.progress + '%'" :class="item.state === 'processing' && 'animate-pulse'"></div>
                            </div>
                            <p class="mt-0.5 text-xs"
                               :class="{ 'text-red-600 dark:text-red-400': item.state === 'error', 'text-green-700 dark:text-green-400': item.state === 'ok', 'text-amber-600 dark:text-amber-400': item.state === 'duplicate', 'text-zinc-500': ['queued','uploading','processing'].includes(item.state) }"
                               x-text="item.message || ({ queued: 'Waiting…', uploading: 'Uploading ' + item.progress + '%', processing: 'Optimizing…' })[item.state] || ''"></p>
                        </div>
                    </li>
                </template>
            </ul>
        </div>
    </template>
</div>
