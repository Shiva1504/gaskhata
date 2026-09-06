<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Enums\StockVariant;
use App\Models\Customer;
use App\Models\CylinderPrice;
use App\Models\Deposit;
use App\Models\DepositRate;
use App\Models\ItemStock;
use App\Models\Order;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DashboardMetrics
{
    public static function ordersToday(): int
    {
        return Order::whereDate('order_date', today())->count();
    }

    /** Revenue booked today, excluding cancelled orders. */
    public static function revenueToday(): string
    {
        return (string) Order::whereDate('order_date', today())
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->sum('amount');
    }

    public static function depositsHeld(): string
    {
        return Deposit::heldTotal();
    }

    public static function activeCustomers(): int
    {
        return Customer::count();
    }

    public static function currentCylinderPrice(): ?string
    {
        return CylinderPrice::currentPrice();
    }

    public static function currentDepositRate(): ?string
    {
        return DepositRate::currentRate();
    }

    public static function cylindersFull(): int
    {
        return (int) ItemStock::where('status_variant', StockVariant::Full->value)->sum('qty_available');
    }

    public static function cylindersEmpty(): int
    {
        return (int) ItemStock::where('status_variant', StockVariant::Empty->value)->sum('qty_available');
    }

    /** Item-stock rows at or below their item's low-stock threshold. */
    public static function lowStockCount(): int
    {
        return ItemStock::query()
            ->join('items', 'items.id', '=', 'item_stock.item_id')
            ->whereNotNull('items.low_stock_threshold')
            ->whereColumn('item_stock.qty_available', '<=', 'items.low_stock_threshold')
            ->count();
    }

    /**
     * Revenue per day for the last $days days (oldest first), keyed Y-m-d.
     *
     * @return Collection<string, string>
     */
    public static function revenueTrend(int $days = 14): Collection
    {
        $from = today()->subDays($days - 1);

        $rows = Order::where('status', '!=', OrderStatus::Cancelled->value)
            ->whereDate('order_date', '>=', $from)
            ->selectRaw('DATE(order_date) as d, SUM(amount) as total')
            ->groupBy('d')
            ->pluck('total', 'd');

        return collect(range(0, $days - 1))
            ->mapWithKeys(function ($i) use ($from, $rows) {
                $key = $from->copy()->addDays($i)->toDateString();

                return [$key => (string) ($rows[$key] ?? '0')];
            });
    }
}
