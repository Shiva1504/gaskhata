<?php

namespace App\Reports;

use App\Models\CylinderPrice;
use App\Models\DepositRate;
use Illuminate\Support\Collection;

class RateHistoryReport implements Report
{
    public function __construct(private ?string $kind = null)
    {
    }

    public function headings(): array
    {
        return ['Kind', 'Value', 'Effective from', 'Effective to', 'Changed by'];
    }

    public function rows(): Collection
    {
        $prices = $this->kind === 'deposit_rate' ? collect() : CylinderPrice::with('changedBy')->get()
            ->map(fn (CylinderPrice $p) => [
                'Kind' => 'cylinder_price',
                'Value' => $p->price,
                'Effective from' => $p->effective_from?->toDateTimeString(),
                'Effective to' => $p->effective_to?->toDateTimeString(),
                'Changed by' => $p->changedBy?->name,
            ]);

        $rates = $this->kind === 'cylinder_price' ? collect() : DepositRate::with('changedBy')->get()
            ->map(fn (DepositRate $r) => [
                'Kind' => 'deposit_rate',
                'Value' => $r->amount,
                'Effective from' => $r->effective_from?->toDateTimeString(),
                'Effective to' => $r->effective_to?->toDateTimeString(),
                'Changed by' => $r->changedBy?->name,
            ]);

        return $prices->concat($rates)->values();
    }

    public function filename(): string
    {
        return 'rate_history_'.($this->kind ?? 'all').'.csv';
    }
}
