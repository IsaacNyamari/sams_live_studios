<?php

namespace App\Models;

use App\Models\Concerns\HasMedia;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Service. Collections: 'image' (single).
 *
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string|null $summary
 * @property string|null $body
 * @property string|null $ideal_for
 * @property bool $is_published
 * @property int $sort_order
 */
#[Fillable(['title', 'slug', 'summary', 'body', 'ideal_for', 'is_published', 'sort_order'])]
class Service extends Model
{
    use HasMedia;

    /**
     * Published services in their admin-defined order, with media loaded.
     *
     * @param  Builder<Service>  $query
     */
    public function scopeForSite(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort_order')->orderBy('id')->with('media');
    }

    /**
     * The description split into paragraphs on blank lines (the admin field is plain text).
     *
     * @return list<string>
     */
    public function paragraphs(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', (string) $this->body) ?: [])));
    }

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }
}
