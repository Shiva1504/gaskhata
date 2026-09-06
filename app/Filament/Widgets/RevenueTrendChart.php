<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\RequiresDashboardPermission;
use App\Support\DashboardMetrics;
use Filament\Widgets\ChartWidget;

class RevenueTrendChart extends ChartWidget
{
    use RequiresDashboardPermission;

    protected ?string $heading = 'Revenue — last 14 days';

    protected int|string|array $columnSpan = 'full';

    protected function getData(): array
    {
        $trend = DashboardMetrics::revenueTrend(14);

        return [
            'datasets' => [[
                'label' => 'Revenue (₹)',
                'data' => $trend->values()->map(fn ($v) => (float) $v)->all(),
                'fill' => 'start',
            ]],
            'labels' => $trend->keys()->map(fn ($d) => \Illuminate\Support\Carbon::parse($d)->format('d M'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
