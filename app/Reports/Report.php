<?php

namespace App\Reports;

use Illuminate\Support\Collection;

interface Report
{
    /** @return array<int, string> */
    public function headings(): array;

    /** @return Collection<int, array<string, scalar|null>> */
    public function rows(): Collection;

    public function filename(): string;
}
