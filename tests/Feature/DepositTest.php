<?php

use App\Enums\DepositType;
use App\Filament\Resources\Deposits\DepositResource;
use App\Filament\Resources\Deposits\Pages\CreateDeposit;
use App\Models\Customer;
use App\Models\Deposit;
use App\Models\User;
use App\Services\DepositRateService;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->create()->assignRole('Admin');
    $this->actingAs($this->admin);
    $this->rateService = app(DepositRateService::class);
});

it('auto-calculates amount as cylinders x current rate and snapshots the rate', function () {
    $rate = $this->rateService->setRate(1500, $this->admin);

    $deposit = Deposit::create([
        'user_id' => Customer::factory()->create()->id,
        'no_of_cylinders' => 2,
    ]);

    expect($deposit->amount)->toBe('3000.00');
    expect($deposit->deposit_rate_id)->toBe($rate->id);
});

it('honours a manual amount override', function () {
    $this->rateService->setRate(1500, $this->admin);

    $deposit = Deposit::create([
        'user_id' => Customer::factory()->create()->id,
        'no_of_cylinders' => 2,
        'amount' => 2800,
    ]);

    expect($deposit->amount)->toBe('2800.00');
});

it('keeps the rate snapshot fixed after a later rate change', function () {
    $this->rateService->setRate(1500, $this->admin);
    $deposit = Deposit::create([
        'user_id' => Customer::factory()->create()->id,
        'no_of_cylinders' => 2,
    ]);

    $this->rateService->setRate(2000, $this->admin);
    $deposit->refresh();

    expect($deposit->amount)->toBe('3000.00');
    expect($deposit->depositRate->amount)->toBe('1500.00');
});

it('blocks a transaction when no current rate exists', function () {
    expect(fn () => Deposit::create([
        'user_id' => Customer::factory()->create()->id,
        'no_of_cylinders' => 1,
    ]))->toThrow(RuntimeException::class);
});

it('blocks changing the rate snapshot on an existing transaction', function () {
    $first = $this->rateService->setRate(1500, $this->admin);
    $deposit = Deposit::factory()->create();
    $other = $this->rateService->setRate(2000, $this->admin);

    expect(fn () => $deposit->update(['deposit_rate_id' => $other->id]))
        ->toThrow(DomainException::class);
});

it('computes deposits held as deposits minus refunds', function () {
    $this->rateService->setRate(1000, $this->admin);
    cylinderItem();
    $customer = Customer::factory()->create();

    Deposit::create(['user_id' => $customer->id, 'no_of_cylinders' => 5]);           // +5000
    Deposit::create(['user_id' => $customer->id, 'no_of_cylinders' => 3]);           // +3000
    Deposit::create(['user_id' => $customer->id, 'no_of_cylinders' => 2, 'type' => DepositType::Refund]); // -2000

    expect(Deposit::heldTotal())->toBe('6000.00');
});

it('records who recorded the transaction', function () {
    $this->rateService->setRate(1000, $this->admin);
    $deposit = Deposit::create([
        'user_id' => Customer::factory()->create()->id,
        'no_of_cylinders' => 1,
    ]);

    expect($deposit->created_by)->toBe($this->admin->id);
});

it('requires manage_deposits to access the resource', function () {
    $emp = User::factory()->create()->assignRole('Employee');
    $this->actingAs($emp);
    expect(DepositResource::canAccess())->toBeFalse();
});

it('records a refund through the panel', function () {
    $this->rateService->setRate(1200, $this->admin);
    $item = cylinderItem();
    $customer = Customer::factory()->create();

    Livewire::actingAs($this->admin);
    Livewire::test(CreateDeposit::class)
        ->fillForm([
            'user_id' => $customer->id,
            'type' => 'refund',
            'no_of_cylinders' => 3,
            'item_id' => $item->id,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $deposit = Deposit::firstOrFail();
    expect($deposit->type)->toBe(DepositType::Refund);
    expect($deposit->amount)->toBe('3600.00');
    expect($deposit->created_by)->toBe($this->admin->id);
});
