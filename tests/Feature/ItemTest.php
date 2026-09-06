<?php

use App\Enums\StockVariant;
use App\Filament\Resources\Items\ItemResource;
use App\Filament\Resources\Items\Pages\CreateItem;
use App\Models\Item;
use App\Models\ItemStock;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->create()->assignRole('Admin');
});

it('requires manage_items to access the resource', function () {
    $emp = User::factory()->create()->assignRole('Employee');

    $this->actingAs($emp);
    expect(ItemResource::canAccess())->toBeFalse();

    $emp->givePermissionTo('manage_items');
    $this->actingAs($emp);
    expect(ItemResource::canAccess())->toBeTrue();
});

it('seeds full + empty stock rows at zero for a cylinder item', function () {
    $item = Item::factory()->cylinder()->create();

    $variants = $item->stocks()->pluck('qty_available', 'status_variant');
    expect($variants)->toHaveCount(2);
    expect($variants['full'])->toBe(0);
    expect($variants['empty'])->toBe(0);
});

it('seeds a single available stock row for a non-cylinder item', function () {
    $item = Item::factory()->create(['tracks_full_empty' => false]);

    expect($item->stocks()->get()->pluck('status_variant.value')->all())->toBe(['available']);
    expect($item->stocks()->sum('qty_available'))->toBe(0);
});

it('blocks changing tracks_full_empty once the item has stock activity', function () {
    $item = Item::factory()->cylinder()->create();

    ItemStock::$balanceWritable = true;
    $item->stocks()->where('status_variant', StockVariant::Full)->first()->update(['qty_available' => 5]);
    ItemStock::$balanceWritable = false;

    expect(fn () => $item->update(['tracks_full_empty' => false]))
        ->toThrow(RuntimeException::class);
});

it('reconciles stock rows when tracks_full_empty toggles with no activity', function () {
    $item = Item::factory()->create(['tracks_full_empty' => false]);

    $item->update(['tracks_full_empty' => true]);

    expect($item->stocks()->get()->pluck('status_variant.value')->sort()->values()->all())
        ->toBe(['empty', 'full']);
});

it('blocks a direct edit of qty_available', function () {
    $item = Item::factory()->create();
    $stock = $item->stocks()->first();

    expect(fn () => $stock->update(['qty_available' => 10]))
        ->toThrow(RuntimeException::class);
});

it('creates an item and stamps created_by via the panel', function () {
    Livewire::actingAs($this->admin);

    Livewire::test(CreateItem::class)
        ->fillForm([
            'name' => 'Regulator',
            'category' => 'accessory',
            'unit' => 'piece',
            'tracks_full_empty' => false,
            'status' => 'active',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $item = Item::firstOrFail();
    expect($item->created_by)->toBe($this->admin->id);
    expect($item->stocks()->count())->toBe(1);
});
