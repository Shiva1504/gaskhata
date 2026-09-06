<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * All granular permissions used across the application.
     */
    public const PERMISSIONS = [
        'manage_orders',
        'manage_deposits',
        'manage_customers',
        'manage_items',
        'manage_stock',
        'manage_prices',
        'view_dashboard',
        'view_reports',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $admin = Role::findOrCreate('Admin', 'web');
        $admin->syncPermissions(self::PERMISSIONS);

        // Employee starts with no permissions; admin grants them per employee.
        Role::findOrCreate('Employee', 'web');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
