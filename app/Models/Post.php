<?php

namespace App\Models;

use App\Models\Concerns\HasMedia;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Blog post. Collections: 'featured' (single), 'content' (inline images).
 *
 * @property int $id
 */
#[Fillable(['title', 'slug', 'excerpt', 'body', 'is_published', 'published_at'])]
class Post extends Model
{
    use HasMedia;

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }
}
