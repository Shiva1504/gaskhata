<?php

namespace App\Reports;

use App\Models\Order;
use App\Reports\Concerns\DateRange;
use Illuminate\Support\Collection;

class OrderReport implements Report
{
    use DateRange;

    public function headings(): array
    {
        return ['ID', 'Order date', 'Customer', 'Qty', 'Unit price', 'Amount', 'Status', 'Booked by'];
    }

    public function rows(): Collection
    {
        return $this->applyDateRange(Order::query(), 'order_date')
            ->with(['customer', 'cylinderPrice', 'creator'])
            ->orderBy('order_date')
            ->orderBy('id')
            ->get()
            ->map(fn (Order $o) => [
                'ID' => $o->id,
                'Order date' => $o->order_date->toDateString(),
                'Customer' => $o->customer?->name,
                'Qty' => $o->qty,
                'Unit price' => $o->cylinderPrice?->price,
                'Amount' => $o->amount,
                'Status' => $o->status->value,
                'Booked by' => $o->creator?->name,
            ]);
    }

    public function filename(): string
    {
        return "orders_{$this->rangeSuffix()}.csv";
    }
}
