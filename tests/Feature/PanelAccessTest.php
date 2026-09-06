<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

it('seeds all granular permissions and both roles', function () {
    expect(Permission::count())->toBe(count(RolePermissionSeeder::PERMISSIONS));
    expect(Role::pluck('name')->sort()->values()->all())->toBe(['Admin', 'Employee']);
});

it('grants every permission to Admin and none to Employee by default', function () {
    expect(Role::findByName('Admin')->permissions)->toHaveCount(count(RolePermissionSeeder::PERMISSIONS));
    expect(Role::findByName('Employee')->permissions)->toHaveCount(0);
});

it('lets an Admin user reach the panel', function () {
    $user = User::factory()->create()->assignRole('Admin');

    $this->actingAs($user)->get('/admin')->assertSuccessful();
});

it('lets an Employee user reach the panel', function () {
    $user = User::factory()->create()->assignRole('Employee');

    $this->actingAs($user)->get('/admin')->assertSuccessful();
});

it('blocks a user with no role from the panel', function () {
    $user = User::factory()->create();

    expect($user->canAccessPanel(filament()->getPanel('admin')))->toBeFalse();
    $this->actingAs($user)->get('/admin')->assertForbidden();
});

it('redirects guests to the login page', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});
