<?php

namespace App\Models;

use App\Models\Concerns\HasMedia;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Fixed editable page (home, about). Collections: 'hero' (single), 'images' (many).
 *
 * @property int $id
 */
#[Fillable(['key', 'title', 'body'])]
class Page extends Model
{
    use HasMedia;

    public const array KEYS = ['home' => 'Homepage', 'about' => 'About page'];

    public static function forKey(string $key): self
    {
        return static::query()->firstOrCreate(['key' => $key], ['title' => self::KEYS[$key] ?? ucfirst($key)]);
    }
}
