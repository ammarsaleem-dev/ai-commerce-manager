<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ModuleRoutePermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_business_module_route_declares_its_expected_permission(): void
    {
        $expected = [
            'dashboard' => 'dashboard.view',

            'products.index' => 'products.view',
            'products.create' => 'products.create',
            'products.store' => 'products.create',
            'products.edit' => 'products.update',
            'products.update' => 'products.update',

            'suppliers.index' => 'suppliers.view',
            'suppliers.create' => 'suppliers.create',
            'suppliers.store' => 'suppliers.create',
            'suppliers.edit' => 'suppliers.update',
            'suppliers.update' => 'suppliers.update',

            'categories.index' => 'categories.view',
            'categories.create' => 'categories.create',
            'categories.store' => 'categories.create',
            'categories.edit' => 'categories.update',
            'categories.update' => 'categories.update',
            'categories.destroy' => 'categories.delete',

            'customers.index' => 'customers.view',
            'customers.create' => 'customers.create',
            'customers.store' => 'customers.create',
            'customers.edit' => 'customers.update',
            'customers.update' => 'customers.update',
            'customers.destroy' => 'customers.delete',

            'orders.index' => 'orders.view',
            'orders.show' => 'orders.view',
            'orders.create' => 'orders.create',
            'orders.store' => 'orders.create',
            'orders.status.update' => 'orders.update_status',

            'shipments.index' => 'shipments.view',
            'shipments.create' => 'shipments.create',
            'shipments.store' => 'shipments.create',
            'shipments.status.update' => 'shipments.update_status',

            'delivery-companies.index' => 'delivery_companies.view',
            'delivery-companies.create' => 'delivery_companies.create',
            'delivery-companies.store' => 'delivery_companies.create',
            'delivery-companies.edit' => 'delivery_companies.update',
            'delivery-companies.update' => 'delivery_companies.update',

            'delivery-rates.index' => 'delivery_rates.view',
            'delivery-rates.create' => 'delivery_rates.create',
            'delivery-rates.store' => 'delivery_rates.create',
            'delivery-rates.edit' => 'delivery_rates.update',
            'delivery-rates.update' => 'delivery_rates.update',
        ];

        foreach ($expected as $routeName => $permission) {
            $route = Route::getRoutes()->getByName($routeName);

            $this->assertNotNull($route, "Route [{$routeName}] must exist.");
            $this->assertContains(
                "permission:{$permission}",
                $route->gatherMiddleware(),
                "Route [{$routeName}] must require [{$permission}].",
            );
        }
    }

    public function test_employee_without_module_permissions_cannot_open_dashboard_or_products(): void
    {
        $employee = User::factory()->create();

        $this->actingAs($employee)
            ->get(route('dashboard'))
            ->assertForbidden();

        $this->actingAs($employee)
            ->get(route('products.index'))
            ->assertForbidden();
    }

    public function test_employee_with_view_permissions_can_open_dashboard_and_products(): void
    {
        $employee = User::factory()->create();

        $employee->directPermissions()->attach(
            Permission::firstOrCreate(
                ['name' => 'dashboard.view'],
                ['module' => 'dashboard', 'action' => 'view'],
            ),
            ['effect' => 'allow'],
        );

        $employee->directPermissions()->attach(
            Permission::firstOrCreate(
                ['name' => 'products.view'],
                ['module' => 'products', 'action' => 'view'],
            ),
            ['effect' => 'allow'],
        );

        $this->actingAs($employee)
            ->get(route('dashboard'))
            ->assertOk();

        $this->actingAs($employee)
            ->get(route('products.index'))
            ->assertOk();
    }

    public function test_products_page_only_shows_actions_allowed_by_shared_permissions(): void
    {
        $employee = User::factory()->create();

        $grant = function (string $name) use ($employee): void {
            $permission = Permission::firstOrCreate(
                ['name' => $name],
                [
                    'module' => 'products',
                    'action' => explode('.', $name)[1],
                ],
            );

            $employee->directPermissions()->syncWithoutDetaching([
                $permission->id => ['effect' => 'allow'],
            ]);
        };

        $grant('products.view');

        $this->actingAs($employee)
            ->get(route('products.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.can_create_products', false)
                ->where('auth.can_update_products', false)
            );

        $grant('products.create');
        $grant('products.update');

        $this->actingAs($employee)
            ->get(route('products.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.can_create_products', true)
                ->where('auth.can_update_products', true)
            );
    }


    public function test_shared_module_action_permissions_are_calculated_for_the_employee(): void
    {
        $employee = User::factory()->create();

        $permissions = [
            'can_create_products' => 'products.create',
            'can_update_products' => 'products.update',
            'can_suppliers_create' => 'suppliers.create',
            'can_suppliers_update' => 'suppliers.update',
            'can_categories_create' => 'categories.create',
            'can_categories_update' => 'categories.update',
            'can_categories_delete' => 'categories.delete',
            'can_customers_create' => 'customers.create',
            'can_customers_update' => 'customers.update',
            'can_customers_delete' => 'customers.delete',
            'can_orders_create' => 'orders.create',
            'can_orders_update_status' => 'orders.update_status',
            'can_shipments_create' => 'shipments.create',
            'can_shipments_update_status' => 'shipments.update_status',
            'can_delivery_companies_create' => 'delivery_companies.create',
            'can_delivery_companies_update' => 'delivery_companies.update',
            'can_delivery_rates_create' => 'delivery_rates.create',
            'can_delivery_rates_update' => 'delivery_rates.update',
            'can_create_users' => 'users.create',
            'can_update_users' => 'users.update',
        ];

        $grant = function (string $name) use ($employee): void {
            [$module, $action] = explode('.', $name, 2);
            $permission = Permission::firstOrCreate(
                ['name' => $name],
                ['module' => $module, 'action' => $action],
            );

            $employee->directPermissions()->syncWithoutDetaching([
                $permission->id => ['effect' => 'allow'],
            ]);
        };

        $grant('products.view');

        $response = $this->actingAs($employee)->get(route('products.index'));
        $response->assertOk()->assertInertia(function (Assert $page) use ($permissions) {
            foreach ($permissions as $prop => $permission) {
                $page->where("auth.{$prop}", false);
            }
        });

        foreach ($permissions as $permission) {
            $grant($permission);
        }

        $this->actingAs($employee)
            ->get(route('products.index'))
            ->assertOk()
            ->assertInertia(function (Assert $page) use ($permissions) {
                foreach ($permissions as $prop => $permission) {
                    $page->where("auth.{$prop}", true);
                }
            });
    }

    public function test_dashboard_displays_the_actual_order_count(): void
    {
        $employee = User::factory()->create();

        $permission = Permission::firstOrCreate(
            ['name' => 'dashboard.view'],
            ['module' => 'dashboard', 'action' => 'view'],
        );

        $employee->directPermissions()->attach($permission, ['effect' => 'allow']);

        Order::create([
            'order_number' => 'ORD-DASH-0001',
            'channel' => 'manual',
            'status' => 'new',
            'customer_name' => 'Dashboard Customer',
            'customer_phone' => '07700000000',
            'currency' => 'IQD',
            'subtotal' => 10000,
            'discount_total' => 0,
            'delivery_fee' => 0,
            'grand_total' => 10000,
        ]);

        $this->actingAs($employee)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.orders', 1)
            );
    }

    public function test_employee_with_shipment_view_permission_can_open_shipments_index(): void
    {
        $employee = User::factory()->create();

        $permission = Permission::firstOrCreate(
            ['name' => 'shipments.view'],
            ['module' => 'shipments', 'action' => 'view'],
        );

        $employee->directPermissions()->attach($permission, ['effect' => 'allow']);

        $this->actingAs($employee)
            ->get(route('shipments.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('shipments/index')
                ->has('shipments.data')
                ->where('filters.search', null)
            );
    }

    public function test_employee_deactivation_routes_require_the_dedicated_permission(): void
    {
        $routes = [
            'users.deactivate',
            'users.reactivate',
        ];

        foreach ($routes as $routeName) {
            $route = Route::getRoutes()->getByName($routeName);

            $this->assertNotNull($route);
            $this->assertContains('permission:users.deactivate', $route->gatherMiddleware());
        }
    }
}
