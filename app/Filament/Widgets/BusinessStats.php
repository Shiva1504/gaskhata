<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\RequiresDashboardPermission;
use App\Support\DashboardMetrics;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BusinessStats extends StatsOverviewWidget
{
    use RequiresDashboardPermission;

    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $price = DashboardMetrics::currentCylinderPrice();
        $rate = DashboardMetrics::currentDepositRate();

        return [
            Stat::make("Today's orders", DashboardMetrics::ordersToday()),
            Stat::make("Today's revenue", '₹'.number_format((float) DashboardMetrics::revenueToday(), 2)),
            Stat::make('Deposits held', '₹'.number_format((float) DashboardMetrics::depositsHeld(), 2)),
            Stat::make('Customers', DashboardMetrics::activeCustomers()),
            Stat::make('Current cylinder price', $price ? '₹'.number_format((float) $price, 2) : 'Not set')
                ->description('Update under Cylinder Prices'),
            Stat::make('Current deposit rate', $rate ? '₹'.number_format((float) $rate, 2) : 'Not set')
                ->description('Update under Deposit Rates'),
        ];
    }
}
