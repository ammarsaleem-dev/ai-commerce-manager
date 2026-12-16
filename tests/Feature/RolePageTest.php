<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePageTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRoleViewPermission(): User
    {
        $user = User::factory()->create();
        $permission = Permission::firstOrCreate(
            ['name' => 'roles.view'],
            ['module' => 'roles', 'action' => 'view'],
        );

        $user->directPermissions()->attach($permission, ['effect' => 'allow']);

        return $user;
    }

    public function test_custom_role_can_be_created_with_create_permission(): void
    {
        $user = User::factory()->create();
        $permission = Permission::firstOrCreate(
            ['name' => 'roles.create'],
            ['module' => 'roles', 'action' => 'create'],
        );
        $user->directPermissions()->attach($permission, ['effect' => 'allow']);

        $this->actingAs($user)
            ->post(route('roles.store'), [
                'name' => 'Warehouse Clerk',
                'description' => 'Handles warehouse operations.',
            ])
            ->assertRedirect(route('roles.index'))
            ->assertSessionHas('success', 'Role created successfully.');

        $this->assertDatabaseHas('roles', [
            'name' => 'Warehouse Clerk',
            'slug' => 'warehouse-clerk',
            'description' => 'Handles warehouse operations.',
            'is_system' => false,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'event' => 'role.created',
            'description' => 'Custom role created',
        ]);
    }

    public function test_custom_role_creation_requires_create_permission(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('roles.store'), [
                'name' => 'Warehouse Clerk',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('roles', 0);
    }

    public function test_roles_page_requires_view_permission(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('roles.index'))
            ->assertForbidden();
    }

    public function test_authorized_user_can_view_roles_and_summary_counts(): void
    {
        $user = $this->userWithRoleViewPermission();

        $systemRole = Role::create([
            'name' => 'System Manager',
            'slug' => 'system-manager',
            'description' => 'Built-in role.',
            'is_system' => true,
        ]);
        $customRole = Role::create([
            'name' => 'Warehouse Clerk',
            'slug' => 'warehouse-clerk',
            'description' => 'Custom role.',
            'is_system' => false,
        ]);

        $permission = Permission::create([
            'name' => 'inventory.view',
            'module' => 'inventory',
            'action' => 'view',
        ]);

        $systemRole->permissions()->attach($permission, ['effect' => 'allow']);
        $systemRole->users()->attach(User::factory()->create());

        $this->actingAs($user)
            ->get(route('roles.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('roles/index')
                ->has('roles.data', 2)
                ->where('roles.data.0.slug', 'system-manager')
                ->where('roles.data.0.is_system', true)
                ->where('roles.data.0.users_count', 1)
                ->where('roles.data.0.permissions_count', 1)
                ->where('roles.data.1.slug', 'warehouse-clerk')
                ->where('summary.total', 2)
                ->where('summary.system', 1)
                ->where('summary.custom', 1)
            );
    }

    public function test_roles_can_be_searched_by_name_or_slug(): void
    {
        $user = $this->userWithRoleViewPermission();

        Role::create([
            'name' => 'Warehouse Clerk',
            'slug' => 'warehouse-clerk',
            'is_system' => false,
        ]);
        Role::create([
            'name' => 'Sales Manager',
            'slug' => 'sales-manager',
            'is_system' => false,
        ]);

        $this->actingAs($user)
            ->get(route('roles.index', ['search' => 'warehouse']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('roles.data', 1)
                ->where('roles.data.0.slug', 'warehouse-clerk')
                ->where('filters.search', 'warehouse')
            );
    }
}
