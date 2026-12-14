<?php

namespace App\Models;

use Database\Factories\AlbumFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Albums are the gallery's categories.
 *
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string|null $description
 * @property int|null $cover_media_id
 * @property bool $is_published
 * @property Carbon|null $published_at
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable(['title', 'slug', 'description', 'cover_media_id', 'is_published', 'published_at', 'sort_order'])]
class Album extends Model
{
    /** @use HasFactory<AlbumFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return BelongsTo<Media, $this> */
    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    /**
     * All entries, ordered, whose media still exists.
     *
     * @return HasMany<AlbumImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(AlbumImage::class)->whereHas('media')->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<AlbumImage, $this> */
    public function publishedImages(): HasMany
    {
        return $this->images()->where('is_published', true)
            ->whereHas('media', fn (Builder $q) => $q->where('status', Media::STATUS_READY));
    }

    /** @param Builder<Album> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)
            ->where(fn (Builder $q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function isPubliclyVisible(): bool
    {
        return $this->is_published && ($this->published_at === null || $this->published_at->lte(now()));
    }

    /** Cover for listings: the explicit cover, else the first published image. */
    public function coverMedia(): ?Media
    {
        if ($this->cover && $this->cover->isReady()) {
            return $this->cover;
        }

        return $this->publishedImages()->with('media')->first()?->media;
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'album';
        $slug = $base;
        $i = 2;

        while (static::withTrashed()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
