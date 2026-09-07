<?php

use App\Models\Item;
use App\Models\User;
use App\Services\DepositRateService;
use App\Services\PriceService;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->create()->assignRole('Admin');
});

it('renders the public home page with the real business identity', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee(config('business.name'))
        ->assertSee(config('business.brand'))
        ->assertSee(config('business.branch_head'))
        ->assertSee(config('business.phones')[0])
        ->assertSee('What an account gives you');
});

it('shows the current cylinder rate, deposit and new-account total when set', function () {
    app(PriceService::class)->setPrice(1100, $this->admin);
    app(DepositRateService::class)->setRate(2200, $this->admin);

    $this->get('/')
        ->assertSee('₹1,100')
        ->assertSee('₹2,200')
        ->assertSee('₹3,300'); // new account = first fill + deposit
});

it('falls back to "Rates on call" when no price is set', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Rates on call');
});

it('lists active accessories and spare parts, hiding cylinders and inactive items', function () {
    Item::factory()->create(['name' => 'Commercial Regulator', 'category' => 'accessory', 'price' => 450, 'status' => 'active']);
    Item::factory()->create(['name' => 'Old Lighter', 'category' => 'accessory', 'status' => 'inactive']);
    Item::factory()->cylinder()->create(['name' => '21kg Cylinder']);

    $this->get('/')
        ->assertSee('Commercial Regulator')
        ->assertSee('₹450')
        ->assertDontSee('Old Lighter')
        ->assertDontSee('21kg Cylinder');
});
