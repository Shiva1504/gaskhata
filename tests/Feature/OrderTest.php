<?php

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use App\Services\PriceService;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->create()->assignRole('Admin');
    $this->actingAs($this->admin);
});

it('auto-calculates amount as qty x current price and snapshots the price', function () {
    $price = app(PriceService::class)->setPrice(1000, $this->admin);
    $customer = Customer::factory()->create();

    $order = Order::create([
        'user_id' => $customer->id,
        'qty' => 3,
        'order_date' => now()->toDateString(),
    ]);

    expect($order->amount)->toBe('3000.00');
    expect($order->cylinder_price_id)->toBe($price->id);
});

it('honours a manual amount override', function () {
    app(PriceService::class)->setPrice(1000, $this->admin);
    $customer = Customer::factory()->create();

    $order = Order::create([
        'user_id' => $customer->id,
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
        'qty' => 2,
        'order_date' => now()->toDateString(),
    ]);

    app(PriceService::class)->setPrice(1500, $this->admin);
    $order->refresh();

    expect($order->amount)->toBe('2000.00');
    expect($order->cylinderPrice->price)->toBe('1000.00');
});

it('blocks order creation when no current price exists', function () {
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
        'qty' => 1,
        'order_date' => now()->toDateString(),
    ]);

    expect($order->created_by)->toBe($this->admin->id);
});

it('allows pending -> delivered and pending -> cancelled', function () {
    app(PriceService::class)->setPrice(1000, $this->admin);
    $item = \App\Models\Item::factory()->cylinder()->create();
    app(\App\Services\StockService::class)->stockIn($item, \App\Enums\StockVariant::Full, 50);

    $o1 = Order::factory()->create(['item_id' => $item->id]);
    $o2 = Order::factory()->create(['item_id' => $item->id]);

    $o1->update(['status' => OrderStatus::Delivered]);
    $o2->update(['status' => OrderStatus::Cancelled]);

    expect($o1->fresh()->status)->toBe(OrderStatus::Delivered);
    expect($o2->fresh()->status)->toBe(OrderStatus::Cancelled);
});

it('blocks any transition out of a terminal status', function () {
    app(PriceService::class)->setPrice(1000, $this->admin);
    $order = Order::factory()->create(['status' => OrderStatus::Delivered]);

    expect(fn () => $order->update(['status' => OrderStatus::Pending]))
        ->toThrow(DomainException::class);
});

it('blocks changing the price snapshot on an existing order', function () {
    $first = app(PriceService::class)->setPrice(1000, $this->admin);
    $order = Order::factory()->create();
    $other = app(PriceService::class)->setPrice(1200, $this->admin);

    expect($order->cylinder_price_id)->toBe($first->id);
    expect(fn () => $order->update(['cylinder_price_id' => $other->id]))
        ->toThrow(DomainException::class);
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
            'qty' => 4,
            'order_date' => now()->toDateString(),
            'status' => 'pending',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $order = Order::firstOrFail();
    expect($order->amount)->toBe('3600.00');
    expect($order->created_by)->toBe($this->admin->id);
});
