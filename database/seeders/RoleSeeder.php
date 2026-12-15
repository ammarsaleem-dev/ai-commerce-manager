<?php

namespace Database\\Seeders;

use App\\Models\\Permission;
use App\\Models\\Role;
use Illuminate\\Database\\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Seed the built-in roles and their default permissions.
     */
    public function run(): void
    {
        $roles = [
            'super-admin' => [
                'name' => 'Super Admin',
                'description' => 'Full system access.',
            ],
            'admin' => [
                'name' => 'Admin',
                'description' => 'Manages daily operations and employee accounts.',
            ],
            'manager' => [
                'name' => 'Manager',
                'description' => 'Manages day-to-day commerce operations.',
            ],
            'staff' => [
                'name' => 'Staff',
                'description' => 'Performs assigned day-to-day tasks.',
            ],
        ];

        foreach ($roles as $slug => $attributes) {
            Role::firstOrCreate(
                ['slug' => $slug],
                [
                    ...$attributes,
                    'is_system' => true,
                ],
            );
        }

        $allPermissions = Permission::query()->pluck('id')->all();

        $operationalPermissions = Permission::query()
            ->whereIn('module', [
                'dashboard',
                'products',
                'suppliers',
                'categories',
                'customers',
                'orders',
                'shipments',
                'delivery_companies',
                'delivery_rates',
            ])
            ->pluck('id')
            ->all();

        $adminPermissions = Permission::query()
            ->whereIn('module', [
                'dashboard',
                'products',
                'suppliers',
                'categories',
                'customers',
                'orders',
                'shipments',
                'delivery_companies',
                'delivery_rates',
                'users',
            ])
            ->pluck('id')
            ->all();

        $staffPermissionNames = [
            'dashboard.view',
            'products.view',
            'suppliers.view',
            'categories.view',
            'customers.view',
            'customers.create',
            'orders.view',
            'orders.create',
            'shipments.view',
        ];

        $staffPermissions = Permission::query()
            ->whereIn('name', $staffPermissionNames)
            ->pluck('id')
            ->all();

        $assignments = [
            'super-admin' => $allPermissions,
            'admin' => $adminPermissions,
            'manager' => $operationalPermissions,
            'staff' => $staffPermissions,
        ];

        foreach ($assignments as $slug => $permissionIds) {
            $role = Role::where('slug', $slug)->firstOrFail();

            $role->permissions()->syncWithoutDetaching(
                collect($permissionIds)
                    ->mapWithKeys(fn (int $permissionId): array => [
                        $permissionId => ['effect' => 'allow'],
                    ])
                    ->all(),
            );
        }
    }
}
