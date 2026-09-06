<?php

use App\Enums\DepositType;
use App\Enums\OrderStatus;
use App\Enums\StockVariant;
use App\Filament\Pages\Reports;
use App\Models\Customer;
use App\Models\Deposit;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use App\Reports\DepositReport;
use App\Reports\ItemStockReport;
use App\Reports\OrderReport;
use App\Reports\RateHistoryReport;
use App\Reports\ReportDownloader;
use App\Reports\StockMovementReport;
use App\Services\DepositRateService;
use App\Services\PriceService;
use App\Services\StockService;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->create()->assignRole('Admin');
    $this->actingAs($this->admin);
    app(PriceService::class)->setPrice(1000, $this->admin);
    app(DepositRateService::class)->setRate(1500, $this->admin);
    $this->cylinder = cylinderItem();
});

it('maps order rows with the expected columns and values', function () {
    $customer = Customer::factory()->create(['name' => 'Meena']);
    Order::create(['user_id' => $customer->id, 'item_id' => $this->cylinder->id, 'qty' => 3, 'order_date' => today()]);

    $rows = (new OrderReport)->rows();

    expect($rows)->toHaveCount(1);
    expect($rows->first())->toMatchArray([
        'Customer' => 'Meena',
        'Qty' => 3,
        'Amount' => '3000.00',
        'Status' => 'pending',
        'Booked by' => $this->admin->name,
    ]);
});

it('scopes the order report to the date range', function () {
    $c = Customer::factory()->create();
    Order::create(['user_id' => $c->id, 'item_id' => $this->cylinder->id, 'qty' => 1, 'order_date' => '2026-01-10']);
    Order::create(['user_id' => $c->id, 'item_id' => $this->cylinder->id, 'qty' => 1, 'order_date' => '2026-02-20']);

    $rows = (new OrderReport('2026-02-01', '2026-02-28'))->rows();

    expect($rows)->toHaveCount(1);
    expect($rows->first()['Order date'])->toBe('2026-02-20');
});

it('filters the deposit report by type', function () {
    $c = Customer::factory()->create();
    Deposit::create(['user_id' => $c->id, 'no_of_cylinders' => 2]);
    Deposit::create(['user_id' => $c->id, 'item_id' => $this->cylinder->id, 'no_of_cylinders' => 1, 'type' => DepositType::Refund]);

    expect((new DepositReport(type: 'refund'))->rows())->toHaveCount(1);
    expect((new DepositReport)->rows())->toHaveCount(2);
});

it('combines price and deposit-rate history and can filter to one kind', function () {
    app(PriceService::class)->setPrice(1200, $this->admin); // 2 price rows now

    $all = (new RateHistoryReport)->rows();
    expect($all->pluck('Kind')->unique()->sort()->values()->all())->toBe(['cylinder_price', 'deposit_rate']);

    $onlyPrices = (new RateHistoryReport('cylinder_price'))->rows();
    expect($onlyPrices->pluck('Kind')->unique()->all())->toBe(['cylinder_price']);
    expect($onlyPrices)->toHaveCount(2);
});

it('scopes the stock movement report by item and date', function () {
    $a = Item::factory()->create(['name' => 'A']);
    $b = Item::factory()->create(['name' => 'B']);
    app(StockService::class)->stockIn($a, null, 5);
    app(StockService::class)->stockIn($b, null, 7);

    $rows = (new StockMovementReport(itemId: $a->id))->rows();
    expect($rows)->toHaveCount(1);
    expect($rows->first()['Item'])->toBe('A');
    expect($rows->first()['Change'])->toBe(5);
});

it('flags low stock in the item-stock report', function () {
    $low = Item::factory()->create(['name' => 'Low', 'low_stock_threshold' => 10]);
    app(StockService::class)->stockIn($low, null, 4);

    $row = (new ItemStockReport)->rows()->firstWhere('Item', 'Low');
    expect($row['On hand'])->toBe(4);
    expect($row['Low?'])->toBe('yes');
});

it('streams a CSV with a heading row', function () {
    Customer::factory()->create();
    Order::create(['user_id' => Customer::first()->id, 'item_id' => $this->cylinder->id, 'qty' => 2, 'order_date' => today()]);

    $response = ReportDownloader::csv(new OrderReport);
    expect($response->headers->get('content-type'))->toContain('text/csv');

    ob_start();
    $response->sendContent();
    $csv = ob_get_clean();

    $lines = collect(preg_split('/\r\n|\r|\n/', trim($csv)))->filter()->values();
    expect($lines)->toHaveCount(2); // heading + 1 data row
    expect($lines->first())->toContain('ID')->toContain('Amount')->toContain('Booked by');
    expect($lines->last())->toContain('2000.00');
});

it('requires view_reports to open the Reports page', function () {
    $emp = User::factory()->create()->assignRole('Employee');
    $this->actingAs($emp);
    expect(Reports::canAccess())->toBeFalse();

    $emp->givePermissionTo('view_reports');
    $this->actingAs($emp);
    expect(Reports::canAccess())->toBeTrue();
});
