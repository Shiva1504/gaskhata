<?php

use App\Enums\OrderStatus;
use App\Enums\StockVariant;
use App\Filament\Widgets\BusinessStats;
use App\Models\Customer;
use App\Models\Deposit;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use App\Services\PriceService;
use App\Services\DepositRateService;
use App\Services\StockService;
use App\Support\DashboardMetrics;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->create()->assignRole('Admin');
    $this->actingAs($this->admin);
    app(PriceService::class)->setPrice(1000, $this->admin);
    app(DepositRateService::class)->setRate(1500, $this->admin);
    $this->cylinder = cylinderItem();
});

it('counts only orders dated today', function () {
    $c = Customer::factory()->create();
    Order::create(['user_id' => $c->id, 'item_id' => $this->cylinder->id, 'qty' => 1, 'order_date' => today()]);
    Order::create(['user_id' => $c->id, 'item_id' => $this->cylinder->id, 'qty' => 1, 'order_date' => today()->subDay()]);

    expect(DashboardMetrics::ordersToday())->toBe(1);
});

it('sums today\'s revenue excluding cancelled orders', function () {
    $c = Customer::factory()->create();
    Order::create(['user_id' => $c->id, 'item_id' => $this->cylinder->id, 'qty' => 2, 'order_date' => today()]);  // 2000
    $cancelled = Order::create(['user_id' => $c->id, 'item_id' => $this->cylinder->id, 'qty' => 5, 'order_date' => today()]);
    $cancelled->update(['status' => OrderStatus::Cancelled]);

    expect((float) DashboardMetrics::revenueToday())->toBe(2000.0);
});

it('reports deposits held net of refunds', function () {
    $c = Customer::factory()->create();
    Deposit::create(['user_id' => $c->id, 'no_of_cylinders' => 4]);                       // +6000
    Deposit::create(['user_id' => $c->id, 'item_id' => $this->cylinder->id, 'no_of_cylinders' => 1, 'type' => 'refund']); // -1500

    expect(DashboardMetrics::depositsHeld())->toBe('4500.00');
});

it('sums full and empty cylinder stock across items', function () {
    $a = Item::factory()->cylinder()->create();
    $b = Item::factory()->cylinder()->create(['name' => '5kg Cylinder']);
    app(StockService::class)->stockIn($a, StockVariant::Full, 10);
    app(StockService::class)->stockIn($b, StockVariant::Full, 4);
    app(StockService::class)->stockIn($a, StockVariant::Empty, 3);

    expect(DashboardMetrics::cylindersFull())->toBe(14);
    expect(DashboardMetrics::cylindersEmpty())->toBe(3);
});

it('counts items at or below their low-stock threshold', function () {
    $low = Item::factory()->create(['low_stock_threshold' => 5]);
    $ok = Item::factory()->create(['low_stock_threshold' => 5]);
    Item::factory()->create(); // no threshold

    app(StockService::class)->stockIn($low, null, 5);   // == threshold -> low
    app(StockService::class)->stockIn($ok, null, 20);

    expect(DashboardMetrics::lowStockCount())->toBe(1);
});

it('builds a revenue trend of the requested length', function () {
    $trend = DashboardMetrics::revenueTrend(14);

    expect($trend)->toHaveCount(14);
    expect($trend->keys()->last())->toBe(today()->toDateString());
});

it('hides dashboard widgets without view_dashboard and shows them with it', function () {
    $emp = User::factory()->create()->assignRole('Employee');

    $this->actingAs($emp);
    expect(BusinessStats::canView())->toBeFalse();

    $emp->givePermissionTo('view_dashboard');
    $this->actingAs($emp);
    expect(BusinessStats::canView())->toBeTrue();
});

it('renders the dashboard for an admin', function () {
    $this->get('/admin')->assertSuccessful();
});
