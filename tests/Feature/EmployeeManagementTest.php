<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\ActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeManagementTest extends TestCase
{
    use RefreshDatabase;

    private function permission(): Permission
    {
        return Permission::firstOrCreate(
            ['name' => 'users.update'],
            ['module' => 'users', 'action' => 'update'],
        );
    }

    private function role(string $slug): Role
    {
        return Role::firstOrCreate(
            ['slug' => $slug],
            ['name' => str($slug)->headline()->toString(), 'is_system' => true],
        );
    }

    private function actor(string $roleSlug = 'super-admin'): User
    {
        $user = User::factory()->create();
        $user->roles()->attach($this->role($roleSlug));
        $user->directPermissions()->attach($this->permission(), ['effect' => 'allow']);

        return $user;
    }

    private function employee(string $roleSlug = 'manager'): User
    {
        $user = User::factory()->create();
        $role = $this->role($roleSlug);
        $user->roles()->attach($role);
        $user->primary_role_id = $role->id;
        $user->save();

        return $user;
    }

    public function test_super_admin_can_update_employee_details_primary_role_and_expiration(): void
    {
        $actor = $this->actor();
        $employee = $this->employee('manager');
        $staff = $this->role('staff');
        $expiresAt = now()->addDays(30)->format('Y-m-d\TH:i');

        $this->actingAs($actor)
            ->put(route('users.update', $employee), [
                'name' => 'Updated Employee',
                'username' => 'updated.employee',
                'email' => 'updated.employee@example.com',
                'role_id' => $staff->id,
                'expires_at' => $expiresAt,
            ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success', 'Employee updated successfully.');

        $employee->refresh();

        $this->assertSame('Updated Employee', $employee->name);
        $this->assertSame('updated.employee', $employee->username);
        $this->assertSame('updated.employee@example.com', $employee->email);
        $this->assertSame($staff->id, $employee->primary_role_id);
        $this->assertTrue($employee->roles()->whereKey($staff->id)->exists());
        $this->assertFalse($employee->roles()->where('slug', 'manager')->exists());
        $this->assertNotNull($employee->expires_at);

        $log = ActivityLog::where('event', 'employee.updated')->firstOrFail();
        $this->assertSame($actor->id, $log->actor_id);
        $this->assertSame($employee->id, $log->subject_id);
        $this->assertSame($employee->name, $log->properties['new']['name']);
        $this->assertArrayHasKey('old', $log->properties);
    }

    public function test_non_super_admin_cannot_assign_admin_role(): void
    {
        $actor = $this->actor('manager');
        $employee = $this->employee('staff');
        $admin = $this->role('admin');

        $this->actingAs($actor)
            ->from(route('users.index'))
            ->put(route('users.update', $employee), [
                'name' => $employee->name,
                'username' => $employee->username,
                'email' => $employee->email,
                'role_id' => $admin->id,
                'expires_at' => null,
            ])
            ->assertSessionHasErrors('role_id');

        $this->assertSame($this->role('staff')->id, $employee->fresh()->primary_role_id);
    }

    public function test_non_super_admin_cannot_assign_a_role_that_grants_sensitive_permissions(): void
    {
        $actor = $this->actor('manager');
        $employee = $this->employee('staff');
        $staff = $this->role('staff');
        $sensitivePermission = Permission::firstOrCreate(
            ['name' => 'permissions.assign'],
            ['module' => 'permissions', 'action' => 'assign'],
        );
        $staff->permissions()->syncWithoutDetaching([
            $sensitivePermission->id => ['effect' => 'allow'],
        ]);

        $this->actingAs($actor)
            ->put(route('users.update', $employee), [
                'name' => $employee->name,
                'username' => $employee->username,
                'email' => $employee->email,
                'role_id' => $staff->id,
                'expires_at' => null,
            ])
            ->assertForbidden();

        $this->assertSame($staff->id, $employee->fresh()->primary_role_id);
    }

    public function test_super_admin_account_cannot_be_edited(): void
    {
        $actor = $this->actor();
        $owner = User::factory()->create();
        $superAdmin = $this->role('super-admin');
        $owner->roles()->attach($superAdmin);
        $owner->primary_role_id = $superAdmin->id;
        $owner->save();

        $this->actingAs($actor)
            ->get(route('users.edit', $owner))
            ->assertForbidden();

        $this->actingAs($actor)
            ->put(route('users.update', $owner), [])
            ->assertForbidden();
    }

    public function test_employee_update_requires_users_update_permission(): void
    {
        $employee = $this->employee();

        $this->actingAs(User::factory()->create())
            ->get(route('users.edit', $employee))
            ->assertForbidden();
    }

    public function test_super_admin_can_deactivate_employee_and_records_actor_and_time(): void
    {
        $actor = $this->actor();
        $employee = $this->employee();

        $this->actingAs($actor)
            ->patch(route('users.deactivate', $employee))
            ->assertRedirect();

        $employee->refresh();

        $this->assertFalse($employee->is_active);
        $this->assertNotNull($employee->deactivated_at);
        $this->assertSame($actor->id, $employee->deactivated_by);
        $this->assertNull($employee->reactivated_at);
        $this->assertNull($employee->reactivated_by);

        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $actor->id,
            'event' => 'employee.deactivated',
            'subject_type' => User::class,
            'subject_id' => $employee->id,
        ]);
    }

    public function test_super_admin_can_reactivate_employee_and_records_actor_and_time(): void
    {
        $actor = $this->actor();
        $employee = $this->employee();
        $employee->forceFill([
            'is_active' => false,
            'deactivated_at' => now()->subDay(),
            'deactivated_by' => $actor->id,
        ])->save();

        $this->actingAs($actor)
            ->patch(route('users.reactivate', $employee))
            ->assertRedirect();

        $employee->refresh();

        $this->assertTrue($employee->is_active);
        $this->assertNotNull($employee->reactivated_at);
        $this->assertSame($actor->id, $employee->reactivated_by);
        $this->assertNotNull($employee->deactivated_at);
        $this->assertSame($actor->id, $employee->deactivated_by);

        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $actor->id,
            'event' => 'employee.reactivated',
            'subject_type' => User::class,
            'subject_id' => $employee->id,
        ]);
    }

    public function test_employee_cannot_deactivate_own_account(): void
    {
        $actor = $this->actor();

        $this->actingAs($actor)
            ->patch(route('users.deactivate', $actor))
            ->assertForbidden();

        $this->assertTrue($actor->fresh()->is_active);
    }

    public function test_super_admin_account_cannot_be_deactivated_or_reactivated(): void
    {
        $actor = $this->actor();
        $target = $this->employee('super-admin');

        $this->actingAs($actor)
            ->patch(route('users.deactivate', $target))
            ->assertForbidden();

        $target->forceFill(['is_active' => false])->save();

        $this->actingAs($actor)
            ->patch(route('users.reactivate', $target))
            ->assertForbidden();
    }

    public function test_non_super_admin_cannot_manage_admin_account_lifecycle(): void
    {
        $actor = $this->actor('manager');
        $admin = $this->employee('admin');

        $this->actingAs($actor)
            ->patch(route('users.deactivate', $admin))
            ->assertForbidden();

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_account_lifecycle_actions_require_users_update_permission(): void
    {
        $employee = $this->employee();

        $this->actingAs(User::factory()->create())
            ->patch(route('users.deactivate', $employee))
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->patch(route('users.reactivate', $employee))
            ->assertForbidden();
    }

}
