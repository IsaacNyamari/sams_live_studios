<?php

namespace App\Models;

use App\Models\Concerns\HasMedia;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Project. Collections: 'thumbnail' (single), 'gallery' (many).
 *
 * @property int $id
 */
#[Fillable(['title', 'slug', 'summary', 'body', 'is_published', 'sort_order'])]
class Project extends Model
{
    use HasMedia;

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }
}
