<?php

namespace App\Models;

use App\Models\Concerns\HasMedia;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Testimonial. Collections: 'photo' (single, optional).
 *
 * @property int $id
 */
#[Fillable(['author_name', 'author_role', 'quote', 'is_published', 'sort_order'])]
class Testimonial extends Model
{
    use HasMedia;

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }
}
