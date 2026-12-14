<?php

namespace App\Models;

use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphPivot;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $disk
 * @property string|null $path
 * @property string $original_disk
 * @property string $original_path
 * @property string $original_filename
 * @property int $original_size
 * @property string $mime_type
 * @property int|null $width
 * @property int|null $height
 * @property int|null $size
 * @property string $hash
 * @property bool $is_animated
 * @property bool $has_alpha
 * @property string|null $alt_text
 * @property string|null $title
 * @property string|null $caption
 * @property array<string, array<string, array{path: string, width: int, height: int, size: int, mime: string}>>|null $variants
 * @property string $status
 * @property string|null $error
 * @property int|null $uploaded_by
 * @property Carbon|null $processed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read MorphPivot $pivot Present when loaded through HasMedia::media()
 */
#[Fillable([
    'disk', 'path', 'original_disk', 'original_path', 'original_filename', 'original_size',
    'mime_type', 'width', 'height', 'size', 'hash', 'is_animated', 'has_alpha',
    'alt_text', 'title', 'caption', 'variants', 'status', 'error', 'uploaded_by', 'processed_at',
])]
class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory, SoftDeletes;

    public const string STATUS_PENDING = 'pending';

    public const string STATUS_PROCESSING = 'processing';

    public const string STATUS_READY = 'ready';

    public const string STATUS_FAILED = 'failed';

    protected $table = 'media';

    protected function casts(): array
    {
        return [
            'variants' => 'array',
            'is_animated' => 'boolean',
            'has_alpha' => 'boolean',
            'processed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** @return HasMany<AlbumImage, $this> */
    public function albumImages(): HasMany
    {
        return $this->hasMany(AlbumImage::class);
    }

    public function isReady(): bool
    {
        return $this->status === self::STATUS_READY;
    }

    /**
     * Public URL of a variant. Falls back to the master; never the original.
     *
     * @param  'thumb'|'medium'|'large'  $variant
     * @param  'webp'|'fallback'  $format
     */
    public function url(string $variant = 'medium', string $format = 'fallback'): ?string
    {
        $path = $this->variants[$variant][$format]['path']
            ?? $this->variants[$variant]['fallback']['path']
            ?? $this->path;

        return $path ? Storage::disk($this->disk)->url($path) : null;
    }

    /** URL of the optimized master (used for animated GIFs in the lightbox). */
    public function masterUrl(): ?string
    {
        return $this->path ? Storage::disk($this->disk)->url($this->path) : null;
    }

    /**
     * @param  'webp'|'fallback'  $format
     * @param  list<string>  $variants
     */
    public function srcset(string $format = 'webp', array $variants = ['thumb', 'medium', 'large']): string
    {
        $entries = [];
        $seen = [];
        foreach ($variants as $name) {
            $v = $this->variants[$name][$format] ?? null;
            if ($v && ! isset($seen[$v['width']])) {
                $seen[$v['width']] = true;
                $entries[] = Storage::disk($this->disk)->url($v['path']).' '.$v['width'].'w';
            }
        }

        return implode(', ', $entries);
    }

    /** @return array{width: int|null, height: int|null} */
    public function variantSize(string $variant): array
    {
        $v = $this->variants[$variant]['fallback'] ?? null;

        return ['width' => $v['width'] ?? $this->width, 'height' => $v['height'] ?? $this->height];
    }

    public function hasWebp(): bool
    {
        return isset($this->variants['thumb']['webp']);
    }

    public function altText(): string
    {
        return (string) ($this->alt_text ?: $this->title ?: '');
    }

    /**
     * Every stored file path, grouped by disk.
     *
     * @return array<string, list<string>>
     */
    public function storedFiles(): array
    {
        $public = [];
        if ($this->path) {
            $public[] = $this->path;
        }
        foreach ($this->variants ?? [] as $formats) {
            foreach ($formats as $v) {
                $public[] = $v['path'];
            }
        }

        return [
            $this->disk => array_values(array_unique($public)),
            $this->original_disk => [$this->original_path],
        ];
    }

    /** Total number of places this media is referenced. */
    public function usageCount(): int
    {
        return DB::table('mediables')->where('media_id', $this->id)->count()
            + DB::table('album_media')->where('media_id', $this->id)->count()
            + DB::table('albums')->where('cover_media_id', $this->id)->count();
    }

    public function isReferenced(): bool
    {
        return $this->usageCount() > 0;
    }

    /** @param Builder<Media> $query */
    public function scopeUnused(Builder $query): void
    {
        $query->whereNotIn('id', DB::table('mediables')->select('media_id'))
            ->whereNotIn('id', DB::table('album_media')->select('media_id'))
            ->whereNotIn('id', DB::table('albums')->whereNotNull('cover_media_id')->select('cover_media_id'));
    }

    /** @param Builder<Media> $query */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if ($term === null || trim($term) === '') {
            return;
        }

        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], trim($term)).'%';
        $query->where(fn (Builder $q) => $q
            ->where('original_filename', 'like', $like)
            ->orWhere('title', 'like', $like)
            ->orWhere('alt_text', 'like', $like)
            ->orWhere('caption', 'like', $like));
    }
}
