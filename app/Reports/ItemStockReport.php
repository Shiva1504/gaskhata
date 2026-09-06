<?php

namespace App\Reports;

use App\Models\ItemStock;
use Illuminate\Support\Collection;

class ItemStockReport implements Report
{
    public function headings(): array
    {
        return ['Item', 'Category', 'Variant', 'On hand', 'Low-stock at', 'Low?'];
    }

    public function rows(): Collection
    {
        return ItemStock::with('item')
            ->get()
            ->sortBy(fn (ItemStock $s) => $s->item?->name)
            ->values()
            ->map(function (ItemStock $s) {
                $threshold = $s->item?->low_stock_threshold;

                return [
                    'Item' => $s->item?->name,
                    'Category' => $s->item?->category?->value,
                    'Variant' => $s->status_variant->value,
                    'On hand' => $s->qty_available,
                    'Low-stock at' => $threshold,
                    'Low?' => ($threshold !== null && $s->qty_available <= $threshold) ? 'yes' : 'no',
                ];
            });
    }

    public function filename(): string
    {
        return 'item_stock.csv';
    }
}
