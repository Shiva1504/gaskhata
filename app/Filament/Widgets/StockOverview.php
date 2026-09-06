<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\RequiresDashboardPermission;
use App\Support\DashboardMetrics;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StockOverview extends StatsOverviewWidget
{
    use RequiresDashboardPermission;

    protected ?string $heading = 'Stock';

    protected function getStats(): array
    {
        $low = DashboardMetrics::lowStockCount();

        return [
            Stat::make('Full cylinders', DashboardMetrics::cylindersFull()),
            Stat::make('Empty cylinders', DashboardMetrics::cylindersEmpty()),
            Stat::make('Low-stock items', $low)
                ->color($low > 0 ? 'danger' : 'success')
                ->description('See Stock Levels'),
        ];
    }
}
