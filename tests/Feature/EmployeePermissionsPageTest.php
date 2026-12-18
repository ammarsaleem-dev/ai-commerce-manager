<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeePermissionsPageTest extends TestCase
{
    use RefreshDatabase;

    private function role(string $slug): Role
    {
        return Role::firstOrCreate(
            ['slug' => $slug],
            ['name' => str($slug)->headline()->toString(), 'is_system' => true],
        );
    }

    private function permission(string $name): Permission
    {
        [$module, $action] = explode('.', $name, 2);

        return Permission::firstOrCreate(
            ['name' => $name],
            ['module' => $module, 'action' => $action],
        );
    }

    private function actor(): User
    {
        $actor = User::factory()->create();
        $actor->roles()->attach($this->role('super-admin'));
        $actor->directPermissions()->attach($this->permission('users.update'), ['effect' => 'allow']);

        return $actor;
    }

    private function employee(string $roleSlug = 'manager'): User
    {
        $employee = User::factory()->create();
        $role = $this->role($roleSlug);
        $employee->roles()->attach($role);
        $employee->primary_role_id = $role->id;
        $employee->save();

        return $employee;
    }

    public function test_authorized_user_can_view_employee_permission_sources_and_effective_result(): void
    {
        $actor = $this->actor();
        $employee = $this->employee();
        $allowRole = $this->role('catalog-manager');
        $denyRole = $this->role('restricted-operator');
        $viewProducts = $this->permission('products.view');
        $updateProducts = $this->permission('products.update');
        $deleteProducts = $this->permission('products.delete');

        $employee->roles()->attach([$allowRole->id, $denyRole->id]);
        $allowRole->permissions()->attach($viewProducts, ['effect' => 'allow']);
        $denyRole->permissions()->attach($viewProducts, ['effect' => 'deny']);
        $allowRole->permissions()->attach($updateProducts, ['effect' => 'allow']);
        $employee->directPermissions()->attach($viewProducts, ['effect' => 'allow']);
        $employee->directPermissions()->attach($deleteProducts, ['effect' => 'deny']);

        $this->actingAs($actor)
            ->get(route('users.permissions.show', $employee))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('users/permissions')
                ->where('employee.id', $employee->id)
                ->where('employee.primary_role.slug', 'manager')
                ->has('employee.roles', 3)
                ->where('permissions', function ($permissions) use ($viewProducts, $updateProducts, $deleteProducts) {
                    $view = collect($permissions)->firstWhere('id', $viewProducts->id);
                    $update = collect($permissions)->firstWhere('id', $updateProducts->id);
                    $delete = collect($permissions)->firstWhere('id', $deleteProducts->id);

                    return $view['direct_effect'] === 'allow'
                        && $view['effective_effect'] === 'allow'
                        && $view['effective_source'] === 'direct'
                        && collect($view['role_rules'])->contains('effect', 'deny')
                        && $update['direct_effect'] === null
                        && $update['effective_effect'] === 'allow'
                        && $update['effective_source'] === 'role'
                        && $delete['direct_effect'] === 'deny'
                        && $delete['effective_effect'] === 'deny';
                }));
    }

    public function test_expired_direct_permission_is_not_displayed_as_active_override(): void
    {
        $actor = $this->actor();
        $employee = $this->employee();
        $permission = $this->permission('orders.create');
        $employee->directPermissions()->attach($permission, [
            'effect' => 'allow',
            'expires_at' => now()->subMinute(),
        ]);

        $this->actingAs($actor)
            ->get(route('users.permissions.show', $employee))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('permissions', function ($permissions) use ($permission) {
                    $row = collect($permissions)->firstWhere('id', $permission->id);

                    return $row['direct_effect'] === null
                        && $row['effective_effect'] === 'not_set';
                }));
    }

    public function test_employee_permissions_page_requires_users_update_permission(): void
    {
        $employee = $this->employee();

        $this->actingAs(User::factory()->create())
            ->get(route('users.permissions.show', $employee))
            ->assertForbidden();
    }

    public function test_employee_cannot_view_own_permissions_or_super_admin_permissions(): void
    {
        $actor = $this->actor();
        $superAdmin = $this->employee('super-admin');

        $this->actingAs($actor)
            ->get(route('users.permissions.show', $actor))
            ->assertForbidden();

        $this->actingAs($actor)
            ->get(route('users.permissions.show', $superAdmin))
            ->assertForbidden();
    }

    public function test_non_super_admin_cannot_view_admin_employee_permissions(): void
    {
        $actor = User::factory()->create();
        $manager = $this->role('manager');
        $actor->roles()->attach($manager);
        $actor->directPermissions()->attach($this->permission('users.update'), ['effect' => 'allow']);
        $admin = $this->employee('admin');

        $this->actingAs($actor)
            ->get(route('users.permissions.show', $admin))
            ->assertForbidden();
    }
}
