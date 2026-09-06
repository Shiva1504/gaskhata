<?php

use App\Filament\Resources\DepositRates\DepositRateResource;
use App\Filament\Resources\DepositRates\Pages\ListDepositRates;
use App\Models\DepositRate;
use App\Models\User;
use App\Services\DepositRateService;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->create()->assignRole('Admin');
    $this->service = app(DepositRateService::class);
});

it('opens a single current rate on first set', function () {
    $this->service->setRate(1500, $this->admin);

    expect(DepositRate::count())->toBe(1);
    expect(DepositRate::current()->count())->toBe(1);
    expect(DepositRate::currentRate())->toBe('1500.00');
});

it('closes the old rate and opens a new one, never overwriting history', function () {
    $first = $this->service->setRate(1500, $this->admin);
    $second = $this->service->setRate(1800, $this->admin);

    expect(DepositRate::count())->toBe(2);

    $first->refresh();
    expect($first->amount)->toBe('1500.00');
    expect($first->effective_to)->not->toBeNull();

    expect($second->effective_to)->toBeNull();
    expect(DepositRate::current()->count())->toBe(1);
    expect($second->effective_from->gte($first->effective_to))->toBeTrue();
});

it('refuses to update the amount of a closed rate', function () {
    $this->service->setRate(1500, $this->admin);
    $this->service->setRate(1800, $this->admin);
    $closed = DepositRate::where('amount', 1500)->first();

    expect(fn () => $closed->update(['amount' => 9999]))->toThrow(RuntimeException::class);
    expect($closed->fresh()->amount)->toBe('1500.00');
});

it('refuses to update the current rate directly', function () {
    $current = $this->service->setRate(1500, $this->admin);
    expect(fn () => $current->update(['amount' => 1600]))->toThrow(RuntimeException::class);
});

it('refuses to delete a history row', function () {
    $row = $this->service->setRate(1500, $this->admin);
    expect(fn () => $row->delete())->toThrow(RuntimeException::class);
});

it('rejects a non-positive rate', function () {
    expect(fn () => $this->service->setRate(0, $this->admin))->toThrow(InvalidArgumentException::class);
});

it('records who changed the rate', function () {
    $row = $this->service->setRate(1500, $this->admin);
    expect($row->changed_by)->toBe($this->admin->id);
});

it('requires manage_prices to view the resource', function () {
    $emp = User::factory()->create()->assignRole('Employee');
    $this->actingAs($emp);
    expect(DepositRateResource::canAccess())->toBeFalse();
});

it('sets a new rate through the panel header action', function () {
    Livewire::actingAs($this->admin);

    Livewire::test(ListDepositRates::class)
        ->callAction('setRate', ['amount' => 2000]);

    expect(DepositRate::currentRate())->toBe('2000.00');
    expect(DepositRate::latest('id')->first()->changed_by)->toBe($this->admin->id);
});

it('exposes no create or edit capability', function () {
    expect(DepositRateResource::canCreate())->toBeFalse();
    expect(DepositRateResource::canEdit(DepositRate::factory()->make()))->toBeFalse();
});
