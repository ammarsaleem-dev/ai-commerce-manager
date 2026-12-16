<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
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
}
