<?php

namespace App\Models;

use App\Models\Concerns\HasMedia;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Single-row site settings. Collections: 'logo' (single).
 *
 * @property int $id
 */
#[Fillable(['site_name'])]
class SiteSetting extends Model
{
    use HasMedia;

    public static function current(): self
    {
        return static::query()->firstOrCreate([], ['site_name' => config('app.name')]);
    }
}
