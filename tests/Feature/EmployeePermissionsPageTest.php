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

    private function actor(bool $canAssign = true, bool $canRevoke = true): User
    {
        $actor = User::factory()->create();
        $actor->roles()->attach($this->role('super-admin'));
        $actor->directPermissions()->attach($this->permission('users.update'), ['effect' => 'allow']);

        if ($canAssign) {
            $actor->directPermissions()->attach($this->permission('permissions.assign'), ['effect' => 'allow']);
        }

        if ($canRevoke) {
            $actor->directPermissions()->attach($this->permission('permissions.revoke'), ['effect' => 'allow']);
        }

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

    
    public function test_authorized_user_can_update_direct_allow_deny_and_remove_override_with_audit_log(): void
    {
        $actor = $this->actor();
        $employee = $this->employee();
        $viewProducts = $this->permission('products.view');
        $deleteProducts = $this->permission('products.delete');
        $viewOrders = $this->permission('orders.view');
        $role = $this->role('manager');
        $role->permissions()->attach($viewProducts, ['effect' => 'deny']);

        $employee->directPermissions()->attach($viewOrders, [
            'effect' => 'allow',
            'assigned_by' => $actor->id,
        ]);

        $expiresAt = now()->addDays(5)->format('Y-m-d\\TH:i');

        $this->actingAs($actor)
            ->put(route('users.permissions.update', $employee), [
                'permissions' => [
                    ['id' => $viewProducts->id, 'effect' => 'allow', 'expires_at' => $expiresAt],
                    ['id' => $deleteProducts->id, 'effect' => 'deny', 'expires_at' => null],
                    ['id' => $viewOrders->id, 'effect' => 'not_set', 'expires_at' => null],
                ],
            ])
            ->assertRedirect(route('users.permissions.show', $employee))
            ->assertSessionHas('success', 'Employee permissions updated successfully.');

        $this->assertDatabaseHas('user_permissions', [
            'user_id' => $employee->id,
            'permission_id' => $viewProducts->id,
            'effect' => 'allow',
            'assigned_by' => $actor->id,
        ]);
        $this->assertDatabaseHas('user_permissions', [
            'user_id' => $employee->id,
            'permission_id' => $deleteProducts->id,
            'effect' => 'deny',
            'assigned_by' => $actor->id,
        ]);
        $this->assertSame(
            \Illuminate\Support\Carbon::parse($expiresAt)->utc()->format('Y-m-d H:i:s'),
            \Illuminate\Support\Facades\DB::table('user_permissions')
                ->where('user_id', $employee->id)
                ->where('permission_id', $viewProducts->id)
                ->value('expires_at'),
        );
        $this->assertDatabaseMissing('user_permissions', [
            'user_id' => $employee->id,
            'permission_id' => $viewOrders->id,
        ]);

        $log = \App\Models\ActivityLog::where('event', 'employee.permissions_updated')->firstOrFail();
        $this->assertSame($actor->id, $log->actor_id);
        $this->assertSame($employee->id, $log->subject_id);
        $this->assertSame('allow', $log->properties['new']['products.view']['effect']);
        $this->assertSame('deny', $log->properties['new']['products.delete']['effect']);
        $this->assertNull($log->properties['new']['orders.view']);
    }

    public function test_super_admin_can_grant_sensitive_direct_permissions(): void
    {
        $actor = $this->actor();
        $employee = $this->employee();
        $permission = $this->permission('permissions.assign');

        $this->actingAs($actor)
            ->put(route('users.permissions.update', $employee), [
                'permissions' => [
                    ['id' => $permission->id, 'effect' => 'allow', 'expires_at' => null],
                ],
            ])
            ->assertRedirect(route('users.permissions.show', $employee));

        $this->assertDatabaseHas('user_permissions', [
            'user_id' => $employee->id,
            'permission_id' => $permission->id,
            'effect' => 'allow',
        ]);
    }

    public function test_allow_rule_requires_permissions_assign(): void
    {
        $actor = $this->actor(canAssign: false);
        $employee = $this->employee();
        $permission = $this->permission('products.view');

        $this->actingAs($actor)
            ->put(route('users.permissions.update', $employee), [
                'permissions' => [
                    ['id' => $permission->id, 'effect' => 'allow', 'expires_at' => null],
                ],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('user_permissions', [
            'user_id' => $employee->id,
            'permission_id' => $permission->id,
        ]);
    }

    public function test_extending_direct_allow_expiration_requires_permissions_assign(): void
    {
        $actor = $this->actor(canAssign: false, canRevoke: true);
        $employee = $this->employee();
        $permission = $this->permission('products.view');
        $oldExpiry = now()->addDay()->startOfMinute();

        $employee->directPermissions()->attach($permission, [
            'effect' => 'allow',
            'expires_at' => $oldExpiry,
        ]);

        $newExpiry = now()->addDays(10)->format('Y-m-d\\TH:i');

        $this->actingAs($actor)
            ->put(route('users.permissions.update', $employee), [
                'permissions' => [
                    ['id' => $permission->id, 'effect' => 'allow', 'expires_at' => $newExpiry],
                ],
            ])
            ->assertForbidden();

        $this->assertSame(
            $oldExpiry->utc()->format('Y-m-d H:i:s'),
            \Illuminate\Support\Facades\DB::table('user_permissions')
                ->where('user_id', $employee->id)
                ->where('permission_id', $permission->id)
                ->value('expires_at'),
        );
    }

    public function test_extending_direct_allow_expiration_succeeds_with_permissions_assign(): void
    {
        $actor = $this->actor(canAssign: true, canRevoke: false);
        $employee = $this->employee();
        $permission = $this->permission('products.view');

        $employee->directPermissions()->attach($permission, [
            'effect' => 'allow',
            'expires_at' => now()->addDay(),
        ]);

        $newExpiry = now()->addDays(10)->format('Y-m-d\\TH:i');

        $this->actingAs($actor)
            ->put(route('users.permissions.update', $employee), [
                'permissions' => [
                    ['id' => $permission->id, 'effect' => 'allow', 'expires_at' => $newExpiry],
                ],
            ])
            ->assertRedirect(route('users.permissions.show', $employee));

        $this->assertSame(
            \Illuminate\Support\Carbon::parse($newExpiry)->utc()->format('Y-m-d H:i:s'),
            \Illuminate\Support\Facades\DB::table('user_permissions')
                ->where('user_id', $employee->id)
                ->where('permission_id', $permission->id)
                ->value('expires_at'),
        );
    }

    public function test_deny_or_removal_requires_permissions_revoke(): void
    {
        $actor = $this->actor(canRevoke: false);
        $employee = $this->employee();
        $permission = $this->permission('products.view');

        $this->actingAs($actor)
            ->put(route('users.permissions.update', $employee), [
                'permissions' => [
                    ['id' => $permission->id, 'effect' => 'deny', 'expires_at' => null],
                ],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('user_permissions', [
            'user_id' => $employee->id,
            'permission_id' => $permission->id,
        ]);

        $employee->directPermissions()->attach($permission, ['effect' => 'allow']);

        $this->actingAs($actor)
            ->put(route('users.permissions.update', $employee), [
                'permissions' => [
                    ['id' => $permission->id, 'effect' => 'not_set', 'expires_at' => null],
                ],
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('user_permissions', [
            'user_id' => $employee->id,
            'permission_id' => $permission->id,
            'effect' => 'allow',
        ]);
    }

    public function test_direct_permission_update_is_audited_only_when_a_rule_changes(): void
    {
        $actor = $this->actor(canAssign: false, canRevoke: false);
        $employee = $this->employee();
        $permission = $this->permission('products.view');

        $this->actingAs($actor)
            ->put(route('users.permissions.update', $employee), [
                'permissions' => [
                    ['id' => $permission->id, 'effect' => 'not_set', 'expires_at' => null],
                ],
            ])
            ->assertRedirect(route('users.permissions.show', $employee));

        $this->assertDatabaseMissing('activity_logs', [
            'event' => 'employee.permissions_updated',
            'subject_id' => $employee->id,
        ]);
    }

    public function test_direct_permission_update_rejects_past_expiration(): void
    {
        $actor = $this->actor();
        $employee = $this->employee();
        $permission = $this->permission('products.view');

        $this->actingAs($actor)
            ->put(route('users.permissions.update', $employee), [
                'permissions' => [
                    ['id' => $permission->id, 'effect' => 'allow', 'expires_at' => now()->subDay()->format('Y-m-d\\TH:i')],
                ],
            ])
            ->assertSessionHasErrors('permissions.0.expires_at');

        $this->assertDatabaseMissing('user_permissions', [
            'user_id' => $employee->id,
            'permission_id' => $permission->id,
        ]);
    }

    public function test_direct_permission_update_requires_users_update_permission(): void
    {
        $employee = $this->employee();
        $permission = $this->permission('products.view');

        $this->actingAs(User::factory()->create())
            ->put(route('users.permissions.update', $employee), [
                'permissions' => [
                    ['id' => $permission->id, 'effect' => 'allow', 'expires_at' => null],
                ],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('user_permissions', [
            'user_id' => $employee->id,
            'permission_id' => $permission->id,
        ]);
    }

    public function test_direct_permission_update_cannot_target_own_account_or_super_admin(): void
    {
        $actor = $this->actor();
        $permission = $this->permission('products.view');
        $superAdmin = $this->employee('super-admin');

        $payload = [
            'permissions' => [
                ['id' => $permission->id, 'effect' => 'allow', 'expires_at' => null],
            ],
        ];

        $this->actingAs($actor)
            ->put(route('users.permissions.update', $actor), $payload)
            ->assertForbidden();

        $this->actingAs($actor)
            ->put(route('users.permissions.update', $superAdmin), $payload)
            ->assertForbidden();
    }

    public function test_non_super_admin_cannot_grant_or_revoke_sensitive_direct_permissions(): void
    {
        $actor = User::factory()->create();
        $manager = $this->role('manager');
        $actor->roles()->attach($manager);
        $actor->directPermissions()->attach($this->permission('users.update'), ['effect' => 'allow']);
        $actor->directPermissions()->attach($this->permission('permissions.assign'), ['effect' => 'allow']);
        $actor->directPermissions()->attach($this->permission('permissions.revoke'), ['effect' => 'allow']);

        $employee = $this->employee();
        $assign = $this->permission('permissions.assign');
        $revoke = $this->permission('permissions.revoke');

        $this->actingAs($actor)
            ->put(route('users.permissions.update', $employee), [
                'permissions' => [
                    ['id' => $assign->id, 'effect' => 'allow', 'expires_at' => null],
                ],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('user_permissions', [
            'user_id' => $employee->id,
            'permission_id' => $assign->id,
        ]);

        $this->actingAs($actor)
            ->put(route('users.permissions.update', $employee), [
                'permissions' => [
                    ['id' => $revoke->id, 'effect' => 'deny', 'expires_at' => null],
                ],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('user_permissions', [
            'user_id' => $employee->id,
            'permission_id' => $revoke->id,
        ]);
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

    public function test_mixed_permission_changes_require_both_capabilities_before_any_write(): void
    {
        $actor = $this->actor(canAssign: true, canRevoke: false);
        $employee = $this->employee();
        $allowPermission = $this->permission('products.view');
        $denyPermission = $this->permission('products.delete');

        $this->actingAs($actor)
            ->put(route('users.permissions.update', $employee), [
                'permissions' => [
                    ['id' => $allowPermission->id, 'effect' => 'allow', 'expires_at' => null],
                    ['id' => $denyPermission->id, 'effect' => 'deny', 'expires_at' => null],
                ],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('user_permissions', [
            'user_id' => $employee->id,
            'permission_id' => $allowPermission->id,
        ]);
        $this->assertDatabaseMissing('user_permissions', [
            'user_id' => $employee->id,
            'permission_id' => $denyPermission->id,
        ]);
        $this->assertDatabaseMissing('activity_logs', [
            'event' => 'employee.permissions_updated',
            'subject_id' => $employee->id,
        ]);
    }

    public function test_changing_existing_allow_to_deny_requires_revoke_not_assign(): void
    {
        $actor = $this->actor(canAssign: false, canRevoke: true);
        $employee = $this->employee();
        $permission = $this->permission('products.view');

        $employee->directPermissions()->attach($permission, ['effect' => 'allow']);

        $this->actingAs($actor)
            ->put(route('users.permissions.update', $employee), [
                'permissions' => [
                    ['id' => $permission->id, 'effect' => 'deny', 'expires_at' => null],
                ],
            ])
            ->assertRedirect(route('users.permissions.show', $employee));

        $this->assertDatabaseHas('user_permissions', [
            'user_id' => $employee->id,
            'permission_id' => $permission->id,
            'effect' => 'deny',
        ]);
    }

}
