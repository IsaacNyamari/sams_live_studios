<?php

namespace App\Models\Concerns;

use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Collection;

/**
 * Attach shared Media rows to any model via the polymorphic `mediables` table.
 * Collections name the slot ('featured', 'gallery', 'content', 'logo', ...).
 *
 * @mixin Model
 */
trait HasMedia
{
    public static function bootHasMedia(): void
    {
        // Deleting the owner detaches references; the shared Media itself stays.
        static::deleting(function (self $model) {
            if (method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting()) {
                return;
            }
            $model->media()->detach();
        });
    }

    /** @return MorphToMany<Media, $this> */
    public function media(): MorphToMany
    {
        return $this->morphToMany(Media::class, 'mediable', 'mediables')
            ->withPivot(['collection', 'sort_order'])
            ->withTimestamps()
            ->orderByPivot('sort_order');
    }

    /** @return Collection<int, Media> */
    public function getMedia(string $collection): Collection
    {
        $all = $this->relationLoaded('media') ? $this->getRelation('media') : $this->media()->get();

        return $all->filter(fn (Media $m) => $m->pivot->getAttribute('collection') === $collection)->values();
    }

    public function firstMedia(string $collection): ?Media
    {
        return $this->getMedia($collection)->first();
    }

    /** @return list<int> */
    public function mediaIds(string $collection): array
    {
        return array_values($this->media()->wherePivot('collection', $collection)->pluck('media.id')->map(fn ($id) => (int) $id)->all());
    }

    /**
     * Replace a collection's media with the given ordered ids.
     *
     * @param  list<int|string>|int|string|null  $ids
     */
    public function syncMedia(string $collection, array|int|string|null $ids): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $ids))));
        $existing = Media::query()->whereIn('id', $ids)->pluck('id')->all();
        $ids = array_values(array_filter($ids, fn (int $id) => in_array($id, $existing, true)));

        $this->media()->wherePivot('collection', $collection)->detach();

        foreach ($ids as $order => $id) {
            $this->media()->attach($id, ['collection' => $collection, 'sort_order' => $order]);
        }

        $this->unsetRelation('media');
    }
}
