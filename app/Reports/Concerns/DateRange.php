<?php

namespace App\Reports\Concerns;

use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Carbon;

trait DateRange
{
    protected ?Carbon $from = null;

    protected ?Carbon $until = null;

    public function __construct(?string $from = null, ?string $until = null)
    {
        $this->from = $from ? Carbon::parse($from)->startOfDay() : null;
        $this->until = $until ? Carbon::parse($until)->endOfDay() : null;
    }

    protected function applyDateRange(Builder $query, string $column): Builder
    {
        return $query
            ->when($this->from, fn (Builder $q) => $q->where($column, '>=', $this->from))
            ->when($this->until, fn (Builder $q) => $q->where($column, '<=', $this->until));
    }

    protected function rangeSuffix(): string
    {
        return implode('_', array_filter([
            $this->from?->toDateString(),
            $this->until?->toDateString(),
        ])) ?: 'all';
    }
}
