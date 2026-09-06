<?php

namespace App\Reports;

use App\Models\StockMovement;
use App\Reports\Concerns\DateRange;
use Illuminate\Support\Collection;

class StockMovementReport implements Report
{
    use DateRange {
        __construct as initDateRange;
    }

    protected ?int $itemId = null;

    public function __construct(?string $from = null, ?string $until = null, ?int $itemId = null)
    {
        $this->initDateRange($from, $until);
        $this->itemId = $itemId;
    }

    public function headings(): array
    {
        return ['Date', 'Item', 'Type', 'Variant', 'Change', 'Reference', 'Notes', 'By'];
    }

    public function rows(): Collection
    {
        return $this->applyDateRange(StockMovement::query(), 'created_at')
            ->when($this->itemId, fn ($q) => $q->where('item_id', $this->itemId))
            ->with(['item', 'creator'])
            ->orderBy('id')
            ->get()
            ->map(fn (StockMovement $m) => [
                'Date' => $m->created_at?->toDateTimeString(),
                'Item' => $m->item?->name,
                'Type' => $m->type->value,
                'Variant' => $m->status_affected->value,
                'Change' => $m->qty,
                'Reference' => $m->reference_type ? "{$m->reference_type} #{$m->reference_id}" : null,
                'Notes' => $m->notes,
                'By' => $m->creator?->name,
            ]);
    }

    public function filename(): string
    {
        return "stock_movements_{$this->rangeSuffix()}.csv";
    }
}
