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

    public function test_role_permissions_page_requires_update_permission(): void
    {
        $role = Role::create([
            'name' => 'Warehouse Clerk',
            'slug' => 'warehouse-clerk',
            'is_system' => false,
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('roles.permissions.edit', $role))
            ->assertForbidden();
    }

    public function test_non_super_admin_cannot_manage_system_role_permissions(): void
    {
        $user = User::factory()->create();
        $manage = Permission::firstOrCreate(
            ['name' => 'roles.update'],
            ['module' => 'roles', 'action' => 'update'],
        );
        $user->directPermissions()->attach($manage, ['effect' => 'allow']);

        $systemRole = Role::create([
            'name' => 'Manager',
            'slug' => 'manager',
            'is_system' => true,
        ]);

        $this->actingAs($user)
            ->get(route('roles.permissions.edit', $systemRole))
            ->assertForbidden();

        $this->actingAs($user)
            ->put(route('roles.permissions.update', $systemRole), ['permissions' => []])
            ->assertForbidden();
    }

    public function test_authorized_user_can_view_role_permission_matrix(): void
    {
        $user = User::factory()->create();
        $permission = Permission::firstOrCreate(
            ['name' => 'roles.update'],
            ['module' => 'roles', 'action' => 'update'],
        );
        $user->directPermissions()->attach($permission, ['effect' => 'allow']);

        $role = Role::create([
            'name' => 'Warehouse Clerk',
            'slug' => 'warehouse-clerk',
            'is_system' => false,
        ]);
        Permission::create([
            'name' => 'inventory.view',
            'module' => 'inventory',
            'action' => 'view',
        ]);

        $this->actingAs($user)
            ->get(route('roles.permissions.edit', $role))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('roles/permissions')
                ->where('role.slug', 'warehouse-clerk')
                ->has('permissions')
                ->where('permissions.0.name', 'inventory.view')
                ->where('permissions.0.effect', null)
            );
    }

    public function test_authorized_user_can_update_allow_and_deny_role_permissions(): void
    {
        $user = User::factory()->create();
        $manage = Permission::firstOrCreate(
            ['name' => 'roles.update'],
            ['module' => 'roles', 'action' => 'update'],
        );
        $user->directPermissions()->attach($manage, ['effect' => 'allow']);

        $role = Role::create([
            'name' => 'Warehouse Clerk',
            'slug' => 'warehouse-clerk',
            'is_system' => false,
        ]);
        $viewProducts = Permission::create([
            'name' => 'products.view',
            'module' => 'products',
            'action' => 'view',
        ]);
        $deleteProducts = Permission::create([
            'name' => 'products.delete',
            'module' => 'products',
            'action' => 'delete',
        ]);

        $this->actingAs($user)
            ->put(route('roles.permissions.update', $role), [
                'permissions' => [
                    ['id' => $viewProducts->id, 'effect' => 'allow'],
                    ['id' => $deleteProducts->id, 'effect' => 'deny'],
                ],
            ])
            ->assertRedirect(route('roles.permissions.edit', $role))
            ->assertSessionHas('success', 'Role permissions updated successfully.');

        $this->assertDatabaseHas('permission_role', [
            'role_id' => $role->id,
            'permission_id' => $viewProducts->id,
            'effect' => 'allow',
        ]);
        $this->assertDatabaseHas('permission_role', [
            'role_id' => $role->id,
            'permission_id' => $deleteProducts->id,
            'effect' => 'deny',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'event' => 'role.permissions_updated',
            'subject_type' => $role->getMorphClass(),
            'subject_id' => $role->id,
        ]);
    }

    public function test_non_super_admin_cannot_assign_or_revoke_sensitive_role_permissions(): void
    {
        $user = User::factory()->create();
        $manage = Permission::firstOrCreate(
            ['name' => 'roles.update'],
            ['module' => 'roles', 'action' => 'update'],
        );
        $user->directPermissions()->attach($manage, ['effect' => 'allow']);

        $role = Role::create([
            'name' => 'Warehouse Clerk',
            'slug' => 'warehouse-clerk',
            'is_system' => false,
        ]);
        $assign = Permission::firstOrCreate(
            ['name' => 'permissions.assign'],
            ['module' => 'permissions', 'action' => 'assign'],
        );
        $revoke = Permission::firstOrCreate(
            ['name' => 'permissions.revoke'],
            ['module' => 'permissions', 'action' => 'revoke'],
        );

        $this->actingAs($user)
            ->put(route('roles.permissions.update', $role), [
                'permissions' => [
                    ['id' => $assign->id, 'effect' => 'allow'],
                ],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('permission_role', [
            'role_id' => $role->id,
            'permission_id' => $assign->id,
        ]);

        $role->permissions()->attach($revoke, ['effect' => 'allow']);

        $this->actingAs($user)
            ->put(route('roles.permissions.update', $role), [
                'permissions' => [],
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('permission_role', [
            'role_id' => $role->id,
            'permission_id' => $revoke->id,
            'effect' => 'allow',
        ]);
    }

    public function test_super_admin_can_assign_sensitive_permissions_to_a_role(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::firstOrCreate(
            ['slug' => 'super-admin'],
            ['name' => 'Super Admin', 'is_system' => true],
        ));
        $manageRoles = Permission::firstOrCreate(
            ['name' => 'roles.update'],
            ['module' => 'roles', 'action' => 'update'],
        );
        $user->directPermissions()->attach($manageRoles, ['effect' => 'allow']);

        $role = Role::create([
            'name' => 'Privileged Operator',
            'slug' => 'privileged-operator',
            'is_system' => false,
        ]);
        $permission = Permission::firstOrCreate(
            ['name' => 'permissions.assign'],
            ['module' => 'permissions', 'action' => 'assign'],
        );

        $this->actingAs($user)
            ->put(route('roles.permissions.update', $role), [
                'permissions' => [
                    ['id' => $permission->id, 'effect' => 'allow'],
                ],
            ])
            ->assertRedirect(route('roles.permissions.edit', $role));

        $this->assertDatabaseHas('permission_role', [
            'role_id' => $role->id,
            'permission_id' => $permission->id,
            'effect' => 'allow',
        ]);
    }

    public function test_omitted_role_permission_is_unassigned(): void
    {
        $user = User::factory()->create();
        $manage = Permission::firstOrCreate(
            ['name' => 'roles.update'],
            ['module' => 'roles', 'action' => 'update'],
        );
        $user->directPermissions()->attach($manage, ['effect' => 'allow']);

        $role = Role::create([
            'name' => 'Warehouse Clerk',
            'slug' => 'warehouse-clerk',
            'is_system' => false,
        ]);
        $permission = Permission::create([
            'name' => 'products.view',
            'module' => 'products',
            'action' => 'view',
        ]);
        $role->permissions()->attach($permission, ['effect' => 'allow']);

        $this->actingAs($user)
            ->put(route('roles.permissions.update', $role), ['permissions' => []])
            ->assertRedirect(route('roles.permissions.edit', $role));

        $this->assertDatabaseMissing('permission_role', [
            'role_id' => $role->id,
            'permission_id' => $permission->id,
        ]);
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

    public function test_authorized_user_can_update_a_custom_role_and_audit_the_change(): void
    {
        $user = User::factory()->create();
        $manage = Permission::firstOrCreate(
            ['name' => 'roles.update'],
            ['module' => 'roles', 'action' => 'update'],
        );
        $user->directPermissions()->attach($manage, ['effect' => 'allow']);

        $role = Role::create([
            'name' => 'Warehouse Clerk',
            'slug' => 'warehouse-clerk',
            'description' => 'Old description.',
            'is_system' => false,
        ]);

        $this->actingAs($user)
            ->put(route('roles.update', $role), [
                'name' => 'Warehouse Supervisor',
                'description' => 'Manages warehouse operations.',
            ])
            ->assertRedirect(route('roles.index'))
            ->assertSessionHas('success', 'Role updated successfully.');

        $this->assertDatabaseHas('roles', [
            'id' => $role->id,
            'name' => 'Warehouse Supervisor',
            'slug' => 'warehouse-clerk',
            'description' => 'Manages warehouse operations.',
            'is_system' => false,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'event' => 'role.updated',
            'subject_type' => $role->getMorphClass(),
            'subject_id' => $role->id,
            'description' => 'Custom role updated',
        ]);

        $log = \App\Models\ActivityLog::where('event', 'role.updated')->firstOrFail();
        $this->assertSame('Warehouse Clerk', $log->properties['old']['name']);
        $this->assertSame('Warehouse Supervisor', $log->properties['new']['name']);
    }

    public function test_custom_role_update_requires_update_permission(): void
    {
        $role = Role::create([
            'name' => 'Warehouse Clerk',
            'slug' => 'warehouse-clerk',
            'is_system' => false,
        ]);

        $this->actingAs(User::factory()->create())
            ->put(route('roles.update', $role), [
                'name' => 'Warehouse Supervisor',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('roles', [
            'id' => $role->id,
            'name' => 'Warehouse Clerk',
        ]);
    }

    public function test_system_roles_cannot_be_renamed_or_edited(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::firstOrCreate(
            ['slug' => 'super-admin'],
            ['name' => 'Super Admin', 'is_system' => true],
        ));
        $manage = Permission::firstOrCreate(
            ['name' => 'roles.update'],
            ['module' => 'roles', 'action' => 'update'],
        );
        $user->directPermissions()->attach($manage, ['effect' => 'allow']);

        $role = Role::create([
            'name' => 'Built-in Manager',
            'slug' => 'built-in-manager',
            'is_system' => true,
        ]);

        $this->actingAs($user)
            ->put(route('roles.update', $role), [
                'name' => 'Renamed System Role',
                'description' => 'Should not be changed.',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('roles', [
            'id' => $role->id,
            'name' => 'Built-in Manager',
            'description' => null,
        ]);
    }

    public function test_unchanged_custom_role_does_not_create_an_audit_event(): void
    {
        $user = User::factory()->create();
        $manage = Permission::firstOrCreate(
            ['name' => 'roles.update'],
            ['module' => 'roles', 'action' => 'update'],
        );
        $user->directPermissions()->attach($manage, ['effect' => 'allow']);

        $role = Role::create([
            'name' => 'Warehouse Clerk',
            'slug' => 'warehouse-clerk',
            'description' => 'Handles warehouse operations.',
            'is_system' => false,
        ]);

        $this->actingAs($user)
            ->put(route('roles.update', $role), [
                'name' => 'Warehouse Clerk',
                'description' => 'Handles warehouse operations.',
            ])
            ->assertRedirect(route('roles.index'));

        $this->assertDatabaseMissing('activity_logs', [
            'event' => 'role.updated',
            'subject_type' => $role->getMorphClass(),
            'subject_id' => $role->id,
        ]);
    }

    public function test_authorized_user_can_delete_an_unused_custom_role_and_audit_it(): void
    {
        $user = User::factory()->create();
        $manage = Permission::firstOrCreate(
            ['name' => 'roles.delete'],
            ['module' => 'roles', 'action' => 'delete'],
        );
        $user->directPermissions()->attach($manage, ['effect' => 'allow']);

        $role = Role::create([
            'name' => 'Temporary Role',
            'slug' => 'temporary-role',
            'is_system' => false,
        ]);
        $permission = Permission::create([
            'name' => 'reports.view',
            'module' => 'reports',
            'action' => 'view',
        ]);
        $role->permissions()->attach($permission, ['effect' => 'allow']);

        $this->actingAs($user)
            ->delete(route('roles.destroy', $role))
            ->assertRedirect(route('roles.index'))
            ->assertSessionHas('success', 'Role deleted successfully.');

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
        $this->assertDatabaseMissing('permission_role', ['role_id' => $role->id]);
        $this->assertDatabaseHas('activity_logs', [
            'event' => 'role.deleted',
            'subject_type' => $role->getMorphClass(),
            'subject_id' => $role->id,
            'description' => 'Custom role deleted',
        ]);
    }

    public function test_role_deletion_requires_delete_permission(): void
    {
        $role = Role::create([
            'name' => 'Temporary Role',
            'slug' => 'temporary-role',
            'is_system' => false,
        ]);

        $this->actingAs(User::factory()->create())
            ->delete(route('roles.destroy', $role))
            ->assertForbidden();

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_role_assigned_through_roles_pivot_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $manage = Permission::firstOrCreate(
            ['name' => 'roles.delete'],
            ['module' => 'roles', 'action' => 'delete'],
        );
        $user->directPermissions()->attach($manage, ['effect' => 'allow']);

        $role = Role::create([
            'name' => 'Assigned Role',
            'slug' => 'assigned-role',
            'is_system' => false,
        ]);
        $role->users()->attach(User::factory()->create());

        $this->actingAs($user)
            ->delete(route('roles.destroy', $role))
            ->assertRedirect(route('roles.index'))
            ->assertSessionHas('error', 'A role assigned to employees cannot be deleted.');

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_role_used_as_primary_role_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $manage = Permission::firstOrCreate(
            ['name' => 'roles.delete'],
            ['module' => 'roles', 'action' => 'delete'],
        );
        $user->directPermissions()->attach($manage, ['effect' => 'allow']);

        $role = Role::create([
            'name' => 'Primary Role',
            'slug' => 'primary-role',
            'is_system' => false,
        ]);
        $user->primary_role_id = $role->id;
        $user->save();

        $this->actingAs($user)
            ->delete(route('roles.destroy', $role))
            ->assertRedirect(route('roles.index'))
            ->assertSessionHas('error', 'A role assigned to employees cannot be deleted.');

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_system_roles_cannot_be_deleted_even_by_super_admin(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::firstOrCreate(
            ['slug' => 'super-admin'],
            ['name' => 'Super Admin', 'is_system' => true],
        ));
        $manage = Permission::firstOrCreate(
            ['name' => 'roles.delete'],
            ['module' => 'roles', 'action' => 'delete'],
        );
        $user->directPermissions()->attach($manage, ['effect' => 'allow']);

        $role = Role::create([
            'name' => 'Built-in Role',
            'slug' => 'built-in-role',
            'is_system' => true,
        ]);

        $this->actingAs($user)
            ->delete(route('roles.destroy', $role))
            ->assertForbidden();

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

}
