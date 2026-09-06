<?php

use App\Enums\UserStatus;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\Employees\Pages\CreateEmployee;
use App\Filament\Resources\Employees\Pages\EditEmployee;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->create()->assignRole('Admin');
});

it('only allows Admin to access the Employee resource', function () {
    $employee = User::factory()->create()->assignRole('Employee');

    $this->actingAs($this->admin);
    expect(EmployeeResource::canAccess())->toBeTrue();

    $this->actingAs($employee);
    expect(EmployeeResource::canAccess())->toBeFalse();
});

it('blocks an inactive employee from the panel', function () {
    $employee = User::factory()->create(['status' => UserStatus::Inactive])->assignRole('Employee');

    expect($employee->canAccessPanel(filament()->getPanel('admin')))->toBeFalse();
    $this->actingAs($employee)->get('/admin')->assertForbidden();
});

it('applies a permission grant immediately without re-login', function () {
    $employee = User::factory()->create()->assignRole('Employee');

    expect($employee->can('manage_orders'))->toBeFalse();

    $employee->givePermissionTo('manage_orders');
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    expect($employee->fresh()->can('manage_orders'))->toBeTrue();
});

it('creates an employee with a role and direct permissions via the panel', function () {
    Livewire::actingAs($this->admin);

    Livewire::test(CreateEmployee::class)
        ->fillForm([
            'name' => 'Ravi',
            'email' => 'ravi@gaskhata.test',
            'password' => 'secret1234',
            'status' => 'active',
            'role' => 'Employee',
            'permissions' => ['manage_orders', 'manage_customers'],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $ravi = User::whereEmail('ravi@gaskhata.test')->firstOrFail();

    expect($ravi->hasRole('Employee'))->toBeTrue();
    expect($ravi->getDirectPermissions()->pluck('name')->sort()->values()->all())
        ->toBe(['manage_customers', 'manage_orders']);
    expect($ravi->created_by)->toBe($this->admin->id);
});

it('updates an employee\'s permissions via the panel', function () {
    $employee = User::factory()->create()->assignRole('Employee');
    $employee->givePermissionTo('manage_orders');

    Livewire::actingAs($this->admin);

    Livewire::test(EditEmployee::class, ['record' => $employee->getKey()])
        ->fillForm([
            'role' => 'Employee',
            'permissions' => ['manage_stock'],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($employee->fresh()->getDirectPermissions()->pluck('name')->all())->toBe(['manage_stock']);
});

it('drops direct permissions when an employee is promoted to Admin', function () {
    $employee = User::factory()->create()->assignRole('Employee');
    $employee->givePermissionTo('manage_orders');

    Livewire::actingAs($this->admin);

    Livewire::test(EditEmployee::class, ['record' => $employee->getKey()])
        ->fillForm(['role' => 'Admin'])
        ->call('save')
        ->assertHasNoFormErrors();

    $fresh = $employee->fresh();
    expect($fresh->hasRole('Admin'))->toBeTrue();
    expect($fresh->getDirectPermissions())->toHaveCount(0);
    expect($fresh->can('manage_orders'))->toBeTrue(); // via Admin role
});
