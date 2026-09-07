<?php

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Enums\StockVariant;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Models\Customer;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use App\Services\PriceService;
use App\Services\StockService;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->create()->assignRole('Admin');
    $this->actingAs($this->admin);
    $this->cylinder = cylinderItem();
});

it('auto-calculates a cylinder order amount from the current cylinder price and snapshots it', function () {
    $price = app(PriceService::class)->setPrice(1000, $this->admin);

    $order = Order::create([
        'user_id' => Customer::factory()->create()->id,
        'item_id' => $this->cylinder->id,
        'qty' => 3,
        'order_date' => now()->toDateString(),
    ]);

    expect($order->amount)->toBe('3000.00');
    expect($order->cylinder_price_id)->toBe($price->id);
});

it('prices a non-cylinder order from the item master price, no cylinder price snapshot', function () {
    app(PriceService::class)->setPrice(1000, $this->admin);
    $regulator = Item::factory()->create(['name' => 'Regulator', 'price' => 250]);

    $order = Order::create([
        'user_id' => Customer::factory()->create()->id,
        'item_id' => $regulator->id,
        'qty' => 2,
        'order_date' => now()->toDateString(),
    ]);

    expect($order->amount)->toBe('500.00');
    expect($order->cylinder_price_id)->toBeNull();
});

it('blocks a non-cylinder order with no item price and no manual amount', function () {
    $wire = Item::factory()->create(['name' => 'Wire', 'price' => null]);

    expect(fn () => Order::create([
        'user_id' => Customer::factory()->create()->id,
        'item_id' => $wire->id,
        'qty' => 1,
        'order_date' => now()->toDateString(),
    ]))->toThrow(RuntimeException::class);
});

it('honours a manual amount override', function () {
    app(PriceService::class)->setPrice(1000, $this->admin);

    $order = Order::create([
        'user_id' => Customer::factory()->create()->id,
        'item_id' => $this->cylinder->id,
        'qty' => 3,
        'amount' => 2500,
        'order_date' => now()->toDateString(),
    ]);

    expect($order->amount)->toBe('2500.00');
});

it('keeps the price snapshot fixed after a later price change', function () {
    app(PriceService::class)->setPrice(1000, $this->admin);
    $order = Order::create([
        'user_id' => Customer::factory()->create()->id,
        'item_id' => $this->cylinder->id,
        'qty' => 2,
        'order_date' => now()->toDateString(),
    ]);

    app(PriceService::class)->setPrice(1500, $this->admin);
    $order->refresh();

    expect($order->amount)->toBe('2000.00');
    expect($order->cylinderPrice->price)->toBe('1000.00');
});

it('blocks a cylinder order when no current price exists', function () {
    expect(fn () => Order::create([
        'user_id' => Customer::factory()->create()->id,
        'item_id' => $this->cylinder->id,
        'qty' => 1,
        'order_date' => now()->toDateString(),
    ]))->toThrow(RuntimeException::class);
});

it('blocks an order with no item selected', function () {
    Item::query()->delete();

    expect(fn () => Order::create([
        'user_id' => Customer::factory()->create()->id,
        'qty' => 1,
        'order_date' => now()->toDateString(),
    ]))->toThrow(RuntimeException::class);
});

it('records who booked the order', function () {
    app(PriceService::class)->setPrice(1000, $this->admin);
    $order = Order::create([
        'user_id' => Customer::factory()->create()->id,
        'item_id' => $this->cylinder->id,
        'qty' => 1,
        'order_date' => now()->toDateString(),
    ]);

    expect($order->created_by)->toBe($this->admin->id);
});

it('allows pending -> delivered and pending -> cancelled', function () {
    app(PriceService::class)->setPrice(1000, $this->admin);
    app(StockService::class)->stockIn($this->cylinder, StockVariant::Full, 50);

    $o1 = Order::factory()->forItem($this->cylinder)->create();
    $o2 = Order::factory()->forItem($this->cylinder)->create();

    $o1->update(['status' => OrderStatus::Delivered]);
    $o2->update(['status' => OrderStatus::Cancelled]);

    expect($o1->fresh()->status)->toBe(OrderStatus::Delivered);
    expect($o2->fresh()->status)->toBe(OrderStatus::Cancelled);
});

it('on an "empty received" cylinder delivery: full out and empty in by qty', function () {
    app(PriceService::class)->setPrice(1000, $this->admin);
    app(StockService::class)->stockIn($this->cylinder, StockVariant::Full, 10);

    $order = Order::factory()->forItem($this->cylinder)->create([
        'qty' => 3,
        'exchange_type' => \App\Enums\OrderExchangeType::EmptyReceived,
    ]);
    $order->update(['status' => OrderStatus::Delivered]);

    expect((int) $this->cylinder->stocks()->where('status_variant', 'full')->value('qty_available'))->toBe(7);
    expect((int) $this->cylinder->stocks()->where('status_variant', 'empty')->value('qty_available'))->toBe(3);
    expect(\App\Models\Deposit::count())->toBe(0);
});

it('on a "new connection" cylinder delivery: full out and a deposit auto-recorded', function () {
    app(PriceService::class)->setPrice(1000, $this->admin);
    app(\App\Services\DepositRateService::class)->setRate(1500, $this->admin);
    app(StockService::class)->stockIn($this->cylinder, StockVariant::Full, 10);

    $customer = Customer::factory()->create();
    $order = Order::factory()->forItem($this->cylinder)->newConnection()->create([
        'user_id' => $customer->id,
        'qty' => 2,
    ]);
    $order->update(['status' => OrderStatus::Delivered]);

    expect((int) $this->cylinder->stocks()->where('status_variant', 'full')->value('qty_available'))->toBe(8);
    expect((int) $this->cylinder->stocks()->where('status_variant', 'empty')->value('qty_available'))->toBe(0);

    $deposit = \App\Models\Deposit::where('user_id', $customer->id)->sole();
    expect($deposit->type)->toBe(\App\Enums\DepositType::Deposit);
    expect($deposit->no_of_cylinders)->toBe(2);
    expect($deposit->amount)->toBe('3000.00');
    expect($deposit->item_id)->toBe($this->cylinder->id);
});

it('aborts a new-connection delivery when no deposit rate is set', function () {
    app(PriceService::class)->setPrice(1000, $this->admin);
    app(StockService::class)->stockIn($this->cylinder, StockVariant::Full, 10);

    $order = Order::factory()->forItem($this->cylinder)->newConnection()->create(['qty' => 2]);

    expect(fn () => $order->update(['status' => OrderStatus::Delivered]))->toThrow(RuntimeException::class);
    expect($order->fresh()->status)->toBe(OrderStatus::Pending);
    expect((int) $this->cylinder->stocks()->where('status_variant', 'full')->value('qty_available'))->toBe(10);
});

it('blocks delivery of a cylinder order with no exchange type chosen', function () {
    app(PriceService::class)->setPrice(1000, $this->admin);
    app(StockService::class)->stockIn($this->cylinder, StockVariant::Full, 10);

    $order = Order::factory()->forItem($this->cylinder)->create(['exchange_type' => null]);

    expect(fn () => $order->update(['status' => OrderStatus::Delivered]))->toThrow(RuntimeException::class);
});

it('blocks changing the exchange type after creation', function () {
    app(PriceService::class)->setPrice(1000, $this->admin);
    $order = Order::factory()->forItem($this->cylinder)->create();

    expect(fn () => $order->update(['exchange_type' => \App\Enums\OrderExchangeType::NewConnection]))
        ->toThrow(DomainException::class);
});

it('moves available stock out on delivery of a non-cylinder order', function () {
    $regulator = Item::factory()->create(['price' => 300]);
    app(StockService::class)->stockIn($regulator, StockVariant::Available, 8);

    $order = Order::factory()->forItem($regulator)->create(['qty' => 2]);
    $order->update(['status' => OrderStatus::Delivered]);

    expect((int) $regulator->stocks()->where('status_variant', 'available')->value('qty_available'))->toBe(6);
});

it('blocks any transition out of a terminal status', function () {
    app(PriceService::class)->setPrice(1000, $this->admin);
    app(StockService::class)->stockIn($this->cylinder, StockVariant::Full, 10);
    $order = Order::factory()->forItem($this->cylinder)->create(['status' => OrderStatus::Delivered]);

    expect(fn () => $order->update(['status' => OrderStatus::Pending]))
        ->toThrow(DomainException::class);
});

it('blocks changing the item on an existing order', function () {
    app(PriceService::class)->setPrice(1000, $this->admin);
    $other = Item::factory()->create(['price' => 100]);
    $order = Order::factory()->forItem($this->cylinder)->create();

    expect(fn () => $order->update(['item_id' => $other->id]))->toThrow(DomainException::class);
});

it('runs stock + deposit fulfilment when an order is booked as delivered on create', function () {
    app(PriceService::class)->setPrice(1000, $this->admin);
    app(\App\Services\DepositRateService::class)->setRate(1500, $this->admin);
    app(StockService::class)->stockIn($this->cylinder, StockVariant::Full, 10);
    $customer = Customer::factory()->create();

    $order = Order::create([
        'user_id' => $customer->id,
        'item_id' => $this->cylinder->id,
        'qty' => 2,
        'exchange_type' => \App\Enums\OrderExchangeType::NewConnection,
        'status' => OrderStatus::Delivered,
        'order_date' => now()->toDateString(),
    ]);

    expect((int) $this->cylinder->stocks()->where('status_variant', 'full')->value('qty_available'))->toBe(8);
    expect(\App\Models\Deposit::where('user_id', $customer->id)->count())->toBe(1);
    expect(\App\Models\StockMovement::where('reference_id', $order->id)->count())->toBe(1);
});

it('rolls back the order when create-as-delivered fulfilment fails', function () {
    app(PriceService::class)->setPrice(1000, $this->admin);
    app(StockService::class)->stockIn($this->cylinder, StockVariant::Full, 1);

    expect(fn () => Order::create([
        'user_id' => Customer::factory()->create()->id,
        'item_id' => $this->cylinder->id,
        'qty' => 5,
        'exchange_type' => \App\Enums\OrderExchangeType::EmptyReceived,
        'status' => OrderStatus::Delivered,
        'order_date' => now()->toDateString(),
    ]))->toThrow(DomainException::class);

    expect(Order::count())->toBe(0);
    expect((int) $this->cylinder->stocks()->where('status_variant', 'full')->value('qty_available'))->toBe(1);
});

it('creates a new customer inline from the order form', function () {
    app(PriceService::class)->setPrice(900, $this->admin);

    Livewire::actingAs($this->admin);
    $component = Livewire::test(CreateOrder::class)
        ->fillForm([
            'item_id' => $this->cylinder->id,
            'qty' => 2,
            'exchange_type' => 'empty_received',
            'order_date' => now()->toDateString(),
            'status' => 'pending',
        ])
        ->callFormComponentAction('user_id', 'createOption', [
            'name' => 'Inline Cust',
            'phone' => '9812345678',
            'address' => 'Ward 1',
        ]);

    $customer = Customer::where('name', 'Inline Cust')->sole();
    expect($customer->created_by)->toBe($this->admin->id);

    $component->call('create')->assertHasNoFormErrors();

    expect(Order::firstOrFail()->user_id)->toBe($customer->id);
});

it('requires manage_orders to access the resource', function () {
    $emp = User::factory()->create()->assignRole('Employee');
    $this->actingAs($emp);
    expect(OrderResource::canAccess())->toBeFalse();
});

it('creates an order through the panel with auto amount', function () {
    app(PriceService::class)->setPrice(900, $this->admin);
    $customer = Customer::factory()->create();

    Livewire::actingAs($this->admin);
    Livewire::test(CreateOrder::class)
        ->fillForm([
            'user_id' => $customer->id,
            'item_id' => $this->cylinder->id,
            'qty' => 4,
            'exchange_type' => 'empty_received',
            'order_date' => now()->toDateString(),
            'status' => 'pending',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $order = Order::firstOrFail();
    expect($order->amount)->toBe('3600.00');
    expect($order->created_by)->toBe($this->admin->id);
});
