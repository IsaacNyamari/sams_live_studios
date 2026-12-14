<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One photo's placement in one album (the album_media pivot). Title, caption
 * and description here override the shared Media fields for this album only.
 *
 * @property int $id
 * @property int $album_id
 * @property int $media_id
 * @property string|null $title
 * @property string|null $caption
 * @property string|null $description
 * @property int $sort_order
 * @property bool $is_cover
 * @property bool $is_published
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Media $media
 * @property-read Album $album
 */
#[Fillable(['album_id', 'media_id', 'title', 'caption', 'description', 'sort_order', 'is_cover', 'is_published'])]
class AlbumImage extends Model
{
    protected $table = 'album_media';

    protected function casts(): array
    {
        return [
            'is_cover' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    /** @return BelongsTo<Album, $this> */
    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class)->withTrashed();
    }

    /** @return BelongsTo<Media, $this> */
    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function displayTitle(): ?string
    {
        return $this->title ?: $this->media->title;
    }

    public function displayCaption(): ?string
    {
        return $this->caption ?: $this->media->caption;
    }

    public function displayDescription(): ?string
    {
        return $this->description;
    }
}
