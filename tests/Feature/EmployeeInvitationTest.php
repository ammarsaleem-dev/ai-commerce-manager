<?php

namespace Tests\Feature;

use App\Models\EmployeeInvitation;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EmployeeInvitationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake([
            'api.pwnedpasswords.com/*' => Http::response(''),
        ]);
    }

    private function actorWithPermission(string $roleSlug): User
    {
        $role = Role::firstOrCreate(
            ['slug' => $roleSlug],
            [
                'name' => str($roleSlug)->headline(),
                'is_system' => true,
            ],
        );

        $permission = Permission::firstOrCreate(
            ['name' => 'users.create'],
            [
                'module' => 'users',
                'action' => 'create',
            ],
        );

        $role->permissions()->attach($permission, ['effect' => 'allow']);

        $user = User::factory()->create();
        $user->roles()->attach($role);

        return $user;
    }

    private function targetRole(string $slug): Role
    {
        return Role::firstOrCreate(
            ['slug' => $slug],
            [
                'name' => str($slug)->headline(),
                'is_system' => $slug !== 'custom-role',
            ],
        );
    }

    public function test_super_admin_can_create_a_hashed_seven_day_employee_invitation(): void
    {
        $actor = $this->actorWithPermission('super-admin');
        $role = $this->targetRole('manager');

        $response = $this->actingAs($actor)->post(route('users.invitations.store'), [
            'name' => 'New Employee',
            'username' => 'new.employee',
            'email' => 'new.employee@example.com',
            'role_id' => $role->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('invitation_url');

        $invitation = EmployeeInvitation::firstOrFail();
        $plainToken = basename(parse_url(session('invitation_url'), PHP_URL_PATH));

        $this->assertSame(hash('sha256', $plainToken), $invitation->token);
        $this->assertNotSame($plainToken, $invitation->token);
        $this->assertTrue($invitation->expires_at->between(now()->addDays(7)->subMinute(), now()->addDays(7)->addMinute()));
        $this->assertSame($actor->id, $invitation->invited_by);
    }

    public function test_invitation_password_must_meet_the_centralized_security_policy(): void
    {
        $actor = $this->actorWithPermission('super-admin');
        $role = $this->targetRole('manager');

        $this->actingAs($actor)->post(route('users.invitations.store'), [
            'name' => 'New Employee',
            'username' => 'policy.employee',
            'email' => 'policy.employee@example.com',
            'role_id' => $role->id,
        ])->assertRedirect();

        $plainToken = basename(parse_url(session('invitation_url'), PHP_URL_PATH));

        // Invitation acceptance is a guest-only route.
        $this->post(route('logout'));

        $weakPasswords = [
            'Short1!a',
            'longpassword1!',
            'LONGPASSWORD1!',
            'LongPassword!!',
            'LongPassword123',
        ];

        foreach ($weakPasswords as $password) {
            $this->post(route('invitations.accept', $plainToken), [
                'password' => $password,
                'password_confirmation' => $password,
            ])->assertSessionHasErrors('password');
        }

        $this->assertDatabaseMissing('users', [
            'username' => 'policy.employee',
        ]);
    }

    public function test_user_without_users_create_permission_cannot_create_invitation(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('users.invitations.store'), [
                'name' => 'New Employee',
                'username' => 'new.employee',
                'email' => 'new.employee@example.com',
                'role_id' => $this->targetRole('staff')->id,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('employee_invitations', 0);
    }

    public function test_admin_cannot_assign_admin_or_super_admin_roles(): void
    {
        $actor = $this->actorWithPermission('admin');

        foreach (['admin', 'super-admin'] as $slug) {
            $this->actingAs($actor)->post(route('users.invitations.store'), [
                'name' => 'Privileged Employee',
                'username' => 'privileged.'.strtolower($slug),
                'email' => strtolower($slug).'@example.com',
                'role_id' => $this->targetRole($slug)->id,
            ])->assertSessionHasErrors('role_id');
        }

        $this->assertDatabaseCount('employee_invitations', 0);
    }

    public function test_stale_invitation_cannot_grant_sensitive_role_permissions_after_issue(): void
    {
        $actor = $this->actorWithPermission('manager');
        $staff = $this->targetRole('staff');

        $response = $this->actingAs($actor)->post(route('users.invitations.store'), [
            'name' => 'Invited Employee',
            'username' => 'invited.employee',
            'email' => 'invited.employee@example.com',
            'role_id' => $staff->id,
        ]);

        $response->assertRedirect();
        $invitation = EmployeeInvitation::firstOrFail();
        $plainToken = basename(parse_url(session('invitation_url'), PHP_URL_PATH));

        $sensitivePermission = Permission::firstOrCreate(
            ['name' => 'permissions.assign'],
            ['module' => 'permissions', 'action' => 'assign'],
        );
        $staff->permissions()->attach($sensitivePermission, ['effect' => 'allow']);

        // Invitation acceptance is a guest-only route; end the inviter's session
        // before simulating the invited employee opening the link.
        $this->post(route('logout'));

        $this->post(route('invitations.accept', $plainToken), [
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', [
            'username' => 'invited.employee',
        ]);
        $this->assertNull($invitation->fresh()->accepted_at);
    }

    public function test_super_admin_cannot_issue_a_super_admin_invitation(): void
    {
        $actor = $this->actorWithPermission('super-admin');

        $this->actingAs($actor)->post(route('users.invitations.store'), [
            'name' => 'Privileged Employee',
            'username' => 'new.superadmin',
            'email' => 'new.superadmin@example.com',
            'role_id' => $this->targetRole('super-admin')->id,
        ])->assertSessionHasErrors('role_id');

        $this->assertDatabaseCount('employee_invitations', 0);
    }
}
