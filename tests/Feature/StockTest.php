<?php

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Enums\StockVariant;
use App\Filament\Resources\ItemStocks\ItemStockResource;
use App\Models\Customer;
use App\Models\Item;
use App\Models\ItemStock;
use App\Models\Order;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\PriceService;
use App\Services\StockService;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->create()->assignRole('Admin');
    $this->actingAs($this->admin);
    $this->stock = app(StockService::class);
});

function balance(Item $item, string $variant): int
{
    return (int) $item->stocks()->where('status_variant', $variant)->value('qty_available');
}

it('changes a balance only through a logged movement', function () {
    $item = Item::factory()->create(); // available-only

    $this->stock->stockIn($item, null, 10);

    expect(balance($item, 'available'))->toBe(10);
    expect(StockMovement::count())->toBe(1);
    expect(StockMovement::first()->qty)->toBe(10);
});

it('refuses a direct edit of qty_available outside the service', function () {
    $item = Item::factory()->create();
    $row = $item->stocks()->first();

    expect(fn () => $row->update(['qty_available' => 99]))->toThrow(RuntimeException::class);
    expect($row->fresh()->qty_available)->toBe(0);
});

it('keeps movement count and balance in lock-step', function () {
    $item = Item::factory()->create();

    $this->stock->stockIn($item, null, 20);
    $this->stock->stockOut($item, null, 5);
    $this->stock->adjust($item, null, -2, 'breakage');

    expect(balance($item, 'available'))->toBe(13);
    expect(StockMovement::where('item_id', $item->id)->sum('qty'))->toBe(13);
    expect(StockMovement::where('item_id', $item->id)->count())->toBe(3);
});

it('blocks a movement that would drive the balance negative', function () {
    $item = Item::factory()->create();
    $this->stock->stockIn($item, null, 3);

    expect(fn () => $this->stock->stockOut($item, null, 5))->toThrow(DomainException::class);
    expect(balance($item, 'available'))->toBe(3);
    expect(StockMovement::where('type', StockMovementType::StockOut->value)->count())->toBe(0);
});

it('requires a note for an adjustment', function () {
    $item = Item::factory()->create();

    expect(fn () => $this->stock->record($item, StockMovementType::Adjustment, null, 5, null, '  '))
        ->toThrow(InvalidArgumentException::class);
});

it('rejects a zero-quantity movement', function () {
    $item = Item::factory()->create();
    expect(fn () => $this->stock->record($item, StockMovementType::StockIn, null, 0))
        ->toThrow(InvalidArgumentException::class);
});

it('requires an explicit variant for a full/empty item', function () {
    $item = Item::factory()->cylinder()->create();
    expect(fn () => $this->stock->stockIn($item, null, 5))->toThrow(InvalidArgumentException::class);
});

it('logs full-out and empty-in for an "empty received" cylinder delivery', function () {
    app(PriceService::class)->setPrice(1000, $this->admin);
    $item = Item::factory()->cylinder()->create();
    $this->stock->stockIn($item, StockVariant::Full, 10);

    $order = Order::create([
        'user_id' => Customer::factory()->create()->id,
        'item_id' => $item->id,
        'qty' => 3,
        'exchange_type' => \App\Enums\OrderExchangeType::EmptyReceived,
        'order_date' => now()->toDateString(),
    ]);

    $order->update(['status' => OrderStatus::Delivered]);

    expect(balance($item, 'full'))->toBe(7);
    expect(balance($item, 'empty'))->toBe(3);

    $orderMovements = StockMovement::where('reference_type', 'order')
        ->where('reference_id', $order->id)->get();

    expect($orderMovements->pluck('qty')->sort()->values()->all())->toBe([-3, 3]);
});

it('does not move stock twice when a delivered order is saved again', function () {
    app(PriceService::class)->setPrice(1000, $this->admin);
    $item = Item::factory()->cylinder()->create();
    $this->stock->stockIn($item, StockVariant::Full, 10);

    $order = Order::create([
        'user_id' => Customer::factory()->create()->id,
        'item_id' => $item->id,
        'qty' => 2,
        'exchange_type' => \App\Enums\OrderExchangeType::EmptyReceived,
        'order_date' => now()->toDateString(),
    ]);
    $order->update(['status' => OrderStatus::Delivered]);
    $order->update(['qty' => 2]); // touch again, status unchanged

    expect(StockMovement::where('reference_id', $order->id)->count())->toBe(2);
    expect(balance($item, 'full'))->toBe(8);
    expect(balance($item, 'empty'))->toBe(2);
});

it('aborts delivery when full stock is insufficient', function () {
    app(PriceService::class)->setPrice(1000, $this->admin);
    $item = Item::factory()->cylinder()->create();
    $this->stock->stockIn($item, StockVariant::Full, 2);

    $order = Order::create([
        'user_id' => Customer::factory()->create()->id,
        'item_id' => $item->id,
        'qty' => 5,
        'order_date' => now()->toDateString(),
    ]);

    expect(fn () => $order->update(['status' => OrderStatus::Delivered]))->toThrow(DomainException::class);

    expect($order->fresh()->status)->toBe(OrderStatus::Pending);
    expect(balance($item, 'full'))->toBe(2);
    expect(balance($item, 'empty'))->toBe(0);
    expect(StockMovement::where('reference_id', $order->id)->count())->toBe(0);
});

it('collects empty cylinders into stock on a deposit refund', function () {
    app(\App\Services\DepositRateService::class)->setRate(1500, $this->admin);
    $item = Item::factory()->cylinder()->create();

    \App\Models\Deposit::create([
        'user_id' => Customer::factory()->create()->id,
        'item_id' => $item->id,
        'no_of_cylinders' => 4,
        'type' => \App\Enums\DepositType::Refund,
    ]);

    expect(balance($item, 'empty'))->toBe(4);

    $m = StockMovement::where('reference_type', 'deposit')->first();
    expect($m->type)->toBe(StockMovementType::ReturnIn);
    expect($m->qty)->toBe(4);
});

it('moves no stock on a plain deposit transaction', function () {
    app(\App\Services\DepositRateService::class)->setRate(1500, $this->admin);
    cylinderItem();

    \App\Models\Deposit::create([
        'user_id' => Customer::factory()->create()->id,
        'no_of_cylinders' => 3,
    ]);

    expect(StockMovement::count())->toBe(0);
});

it('requires manage_stock to access the stock resources', function () {
    $emp = User::factory()->create()->assignRole('Employee');
    $this->actingAs($emp);
    expect(ItemStockResource::canAccess())->toBeFalse();

    $emp->givePermissionTo('manage_stock');
    $this->actingAs($emp);
    expect(ItemStockResource::canAccess())->toBeTrue();
});

it('records who moved the stock', function () {
    $item = Item::factory()->create();
    $m = $this->stock->stockIn($item, null, 4, null, $this->admin);
    expect($m->created_by)->toBe($this->admin->id);
});
