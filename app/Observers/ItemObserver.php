<?php

namespace App\Observers;

use App\Models\Item;
use RuntimeException;

class ItemObserver
{
    /**
     * Seed the item_stock rows this item needs (all at zero balance).
     */
    public function created(Item $item): void
    {
        $this->syncStockRows($item);
    }

    /**
     * tracks_full_empty determines the whole stock shape, so it cannot change
     * once the item has any non-zero stock balance.
     */
    public function updating(Item $item): void
    {
        if ($item->isDirty('tracks_full_empty') && $item->hasStockActivity()) {
            throw new RuntimeException(
                'tracks_full_empty cannot change once the item has stock activity.'
            );
        }
    }

    /**
     * Reconcile stock rows if tracks_full_empty was toggled (only reachable
     * when there is no stock activity — see updating()).
     */
    public function updated(Item $item): void
    {
        if ($item->wasChanged('tracks_full_empty')) {
            $item->stocks()->delete();
            $this->syncStockRows($item);
        }
    }

    private function syncStockRows(Item $item): void
    {
        $wanted = collect($item->stockVariants())->map->value;

        foreach ($wanted as $variant) {
            $item->stocks()->firstOrCreate(
                ['status_variant' => $variant],
                ['qty_available' => 0],
            );
        }
    }
}
