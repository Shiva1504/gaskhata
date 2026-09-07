<?php

use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Customers\Pages\CreateCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Models\Customer;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->create()->assignRole('Admin');
});

it('requires the manage_customers permission to access the resource', function () {
    $noPerm = User::factory()->create()->assignRole('Employee');
    $withPerm = User::factory()->create()->assignRole('Employee');
    $withPerm->givePermissionTo('manage_customers');

    $this->actingAs($noPerm);
    expect(CustomerResource::canAccess())->toBeFalse();

    $this->actingAs($withPerm);
    expect(CustomerResource::canAccess())->toBeTrue();
});

it('creates a customer and stamps created_by via the panel', function () {
    Livewire::actingAs($this->admin);

    Livewire::test(CreateCustomer::class)
        ->fillForm([
            'name' => 'Sita Devi',
            'phone' => '9800000001',
            'address' => 'Ward 5, Butwal',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $customer = Customer::firstOrFail();
    expect($customer->name)->toBe('Sita Devi');
    expect($customer->created_by)->toBe($this->admin->id);
});

it('stamps created_by automatically on direct model create', function () {
    $this->actingAs($this->admin);

    $c = Customer::create(['name' => 'X', 'phone' => '98111']);

    expect($c->created_by)->toBe($this->admin->id);
});

it('rejects a phone that is not exactly 10 digits', function () {
    Livewire::actingAs($this->admin);

    Livewire::test(CreateCustomer::class)
        ->fillForm(['name' => 'Short Phone', 'phone' => '98123', 'address' => 'x'])
        ->call('create')
        ->assertHasFormErrors(['phone']);

    Livewire::test(CreateCustomer::class)
        ->fillForm(['name' => 'Long Phone', 'phone' => '981234567890', 'address' => 'x'])
        ->call('create')
        ->assertHasFormErrors(['phone']);

    Livewire::test(CreateCustomer::class)
        ->fillForm(['name' => 'Good Phone', 'phone' => '9812345678', 'address' => 'x'])
        ->call('create')
        ->assertHasNoFormErrors();
});

it('rejects a duplicate phone', function () {
    Customer::factory()->create(['phone' => '9800000009']);

    Livewire::actingAs($this->admin);
    Livewire::test(CreateCustomer::class)
        ->fillForm(['name' => 'Dupe', 'phone' => '9800000009', 'address' => 'x'])
        ->call('create')
        ->assertHasFormErrors(['phone']);
});

it('lets only an admin delete a customer, and the delete is soft', function () {
    $c = Customer::factory()->create();

    $emp = User::factory()->create()->assignRole('Employee');
    $emp->givePermissionTo('manage_customers');
    Livewire::actingAs($emp);
    Livewire::test(ListCustomers::class)->assertTableBulkActionHidden('delete');

    Livewire::actingAs($this->admin);
    Livewire::test(ListCustomers::class)->callTableBulkAction('delete', [$c]);

    expect(Customer::count())->toBe(0);
    expect(Customer::withTrashed()->find($c->id)->trashed())->toBeTrue();
});

it('shows Delete on an active row and Restore/Force delete only on a trashed row', function () {
    $active = Customer::factory()->create();
    $trashed = Customer::factory()->create();
    $trashed->delete();

    Livewire::actingAs($this->admin);
    $c = Livewire::test(ListCustomers::class);

    $c->assertTableActionVisible('delete', $active)
        ->assertTableActionHidden('restore', $active)
        ->assertTableActionHidden('forceDelete', $active);

    $c->assertTableActionHidden('delete', $trashed)
        ->assertTableActionVisible('restore', $trashed)
        ->assertTableActionVisible('forceDelete', $trashed);
});

it('hides every delete/restore action from a non-admin', function () {
    $emp = User::factory()->create()->assignRole('Employee');
    $emp->givePermissionTo('manage_customers');
    $row = Customer::factory()->create();

    Livewire::actingAs($emp);
    Livewire::test(ListCustomers::class)
        ->assertTableActionHidden('delete', $row)
        ->assertTableActionHidden('restore', $row)
        ->assertTableActionHidden('forceDelete', $row)
        ->assertTableBulkActionHidden('delete');
});

it('searches customers by name and phone', function () {
    Customer::factory()->create(['name' => 'Ram Bahadur', 'phone' => '9811111111']);
    Customer::factory()->create(['name' => 'Hari Prasad', 'phone' => '9822222222']);

    Livewire::actingAs($this->admin);

    Livewire::test(ListCustomers::class)
        ->searchTable('Ram')
        ->assertCanSeeTableRecords(Customer::where('name', 'Ram Bahadur')->get())
        ->assertCanNotSeeTableRecords(Customer::where('name', 'Hari Prasad')->get());

    Livewire::test(ListCustomers::class)
        ->searchTable('9822222222')
        ->assertCanSeeTableRecords(Customer::where('phone', '9822222222')->get())
        ->assertCanNotSeeTableRecords(Customer::where('phone', '9811111111')->get());
});
