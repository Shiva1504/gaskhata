<?php

namespace App\Reports;

use App\Models\Deposit;
use App\Reports\Concerns\DateRange;
use Illuminate\Support\Collection;

class DepositReport implements Report
{
    use DateRange {
        __construct as initDateRange;
    }

    protected ?string $type = null;

    public function __construct(?string $from = null, ?string $until = null, ?string $type = null)
    {
        $this->initDateRange($from, $until);
        $this->type = $type;
    }

    public function headings(): array
    {
        return ['ID', 'Date', 'Customer', 'Type', 'Cylinders', 'Rate', 'Amount', 'Recorded by'];
    }

    public function rows(): Collection
    {
        return $this->applyDateRange(Deposit::query(), 'created_at')
            ->when($this->type, fn ($q) => $q->where('type', $this->type))
            ->with(['customer', 'depositRate', 'creator'])
            ->orderBy('id')
            ->get()
            ->map(fn (Deposit $d) => [
                'ID' => $d->id,
                'Date' => $d->created_at?->toDateTimeString(),
                'Customer' => $d->customer?->name,
                'Type' => $d->type->value,
                'Cylinders' => $d->no_of_cylinders,
                'Rate' => $d->depositRate?->amount,
                'Amount' => $d->amount,
                'Recorded by' => $d->creator?->name,
            ]);
    }

    public function filename(): string
    {
        return "deposits_{$this->rangeSuffix()}.csv";
    }
}
