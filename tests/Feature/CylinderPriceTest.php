<?php

use App\Filament\Resources\CylinderPrices\CylinderPriceResource;
use App\Filament\Resources\CylinderPrices\Pages\ListCylinderPrices;
use App\Models\CylinderPrice;
use App\Models\User;
use App\Services\PriceService;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->create()->assignRole('Admin');
    $this->service = app(PriceService::class);
});

it('opens a single current record on first set', function () {
    $this->service->setPrice(1100, $this->admin);

    expect(CylinderPrice::count())->toBe(1);
    expect(CylinderPrice::current()->count())->toBe(1);
    expect(CylinderPrice::currentPrice())->toBe('1100.00');
});

it('closes the old record and opens a new one, never overwriting history', function () {
    $first = $this->service->setPrice(1100, $this->admin);
    $originalId = $first->id;

    $second = $this->service->setPrice(1250, $this->admin);

    expect(CylinderPrice::count())->toBe(2);

    $first->refresh();
    expect($first->price)->toBe('1100.00');          // price never changed
    expect($first->effective_to)->not->toBeNull();     // closed off
    expect($first->id)->toBe($originalId);

    expect($second->effective_to)->toBeNull();
    expect(CylinderPrice::current()->count())->toBe(1);
    expect($second->effective_from->gte($first->effective_to))->toBeTrue();
});

it('refuses to update the price of a closed record', function () {
    $this->service->setPrice(1100, $this->admin);
    $closed = $this->service->setPrice(1250, $this->admin) // this closes the 1100 row
        ? CylinderPrice::where('price', 1100)->first()
        : null;

    expect(fn () => $closed->update(['price' => 9999]))->toThrow(RuntimeException::class);
    expect($closed->fresh()->price)->toBe('1100.00');
});

it('refuses to update the price of the current record directly', function () {
    $current = $this->service->setPrice(1100, $this->admin);

    expect(fn () => $current->update(['price' => 1200]))->toThrow(RuntimeException::class);
});

it('refuses to delete a history record', function () {
    $row = $this->service->setPrice(1100, $this->admin);

    expect(fn () => $row->delete())->toThrow(RuntimeException::class);
});

it('rejects a non-positive price', function () {
    expect(fn () => $this->service->setPrice(0, $this->admin))->toThrow(InvalidArgumentException::class);
});

it('records who changed the price', function () {
    $row = $this->service->setPrice(1100, $this->admin);

    expect($row->changed_by)->toBe($this->admin->id);
    expect($row->changedBy->is($this->admin))->toBeTrue();
});

it('requires manage_prices to view the resource', function () {
    $emp = User::factory()->create()->assignRole('Employee');
    $this->actingAs($emp);
    expect(CylinderPriceResource::canAccess())->toBeFalse();
});

it('sets a new price through the panel header action', function () {
    Livewire::actingAs($this->admin);

    Livewire::test(ListCylinderPrices::class)
        ->callAction('setPrice', ['price' => 1300]);

    expect(CylinderPrice::currentPrice())->toBe('1300.00');
    expect(CylinderPrice::latest('id')->first()->changed_by)->toBe($this->admin->id);
});

it('exposes no create or edit capability', function () {
    expect(CylinderPriceResource::canCreate())->toBeFalse();
    expect(CylinderPriceResource::canEdit(CylinderPrice::factory()->make()))->toBeFalse();
});
