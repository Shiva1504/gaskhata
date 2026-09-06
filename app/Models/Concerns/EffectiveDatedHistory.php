<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Shared behaviour for close-and-replace history tables
 * (cylinder_price_history, deposit_rate_history).
 *
 * Rules enforced:
 *  - a row's value/effective_from/changed_by can never be updated
 *  - effective_to may be set exactly once, from null (closing the row)
 *  - rows can never be deleted
 */
trait EffectiveDatedHistory
{
    public static function bootEffectiveDatedHistory(): void
    {
        static::updating(function ($model) {
            $dirty = array_keys($model->getDirty());
            $onlyClosing = $dirty === ['effective_to'];
            $wasOpen = $model->getOriginal('effective_to') === null;

            if (! ($onlyClosing && $wasOpen)) {
                throw new RuntimeException(
                    class_basename($model).' history is immutable; use the service to set a new value.'
                );
            }
        });

        static::deleting(function ($model) {
            throw new RuntimeException(class_basename($model).' history rows cannot be deleted.');
        });
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->whereNull('effective_to');
    }

    public function isClosed(): bool
    {
        return $this->effective_to !== null;
    }

    public function closeAt(Carbon $moment): void
    {
        $this->effective_to = $moment;
        $this->save();
    }
}
