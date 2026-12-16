<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Seed the default permission catalog.
     */
    public function run(): void
    {
        $permissions = [
            'dashboard' => [
                'view' => 'View the dashboard.',
            ],
            'products' => [
                'view' => 'View products.',
                'create' => 'Create products.',
                'update' => 'Update products.',
            ],
            'suppliers' => [
                'view' => 'View suppliers.',
                'create' => 'Create suppliers.',
                'update' => 'Update suppliers.',
            ],
            'categories' => [
                'view' => 'View categories.',
                'create' => 'Create categories.',
                'update' => 'Update categories.',
                'delete' => 'Delete categories.',
            ],
            'customers' => [
                'view' => 'View customers.',
                'create' => 'Create customers.',
                'update' => 'Update customers.',
                'delete' => 'Delete customers.',
            ],
            'orders' => [
                'view' => 'View orders.',
                'create' => 'Create orders.',
                'update_status' => 'Update order status.',
            ],
            'shipments' => [
                'view' => 'View shipments.',
                'create' => 'Create shipments.',
                'update_status' => 'Update shipment status.',
            ],
            'delivery_companies' => [
                'view' => 'View delivery companies.',
                'create' => 'Create delivery companies.',
                'update' => 'Update delivery companies.',
            ],
            'delivery_rates' => [
                'view' => 'View delivery rates.',
                'create' => 'Create delivery rates.',
                'update' => 'Update delivery rates.',
            ],
            'users' => [
                'view' => 'View employee accounts.',
                'create' => 'Create employee accounts.',
                'update' => 'Update employee accounts.',
                'deactivate' => 'Deactivate employee accounts.',
            ],
            'roles' => [
                'view' => 'View roles.',
                'create' => 'Create roles.',
                'update' => 'Update roles.',
                'delete' => 'Delete roles.',
            ],
            'activity_logs' => [\n                'view' => 'View activity history and audit details.',\n            ],\n            'permissions' => [
                'view' => 'View the permission catalog.',
                'assign' => 'Assign permissions.',
                'revoke' => 'Revoke permissions.',
            ],
        ];

        foreach ($permissions as $module => $actions) {
            foreach ($actions as $action => $description) {
                Permission::firstOrCreate(
                    ['name' => "{$module}.{$action}"],
                    [
                        'module' => $module,
                        'action' => $action,
                        'description' => $description,
                    ],
                );
            }
        }
    }
}
