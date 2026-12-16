<?php

namespace Tests\Feature;

use App\Models\EmployeeInvitation;
use App\Models\Role;
use App\Models\User;
use App\Models\ActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EmployeeInvitationAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private function createInvitation(string $token = 'valid-invitation-token', ?string $expiresAt = null): EmployeeInvitation
    {
        $role = Role::firstOrCreate(
            ['slug' => 'manager'],
            ['name' => 'Manager', 'is_system' => true],
        );

        return EmployeeInvitation::create([
            'name' => 'Invited Employee',
            'username' => 'invited.employee',
            'email' => 'invited.employee@example.com',
            'role_id' => $role->id,
            'token' => hash('sha256', $token),
            'expires_at' => $expiresAt ?? now()->addDays(7),
        ]);
    }

    public function test_valid_invitation_displays_employee_details(): void
    {
        $this->createInvitation();

        $this->get(route('invitations.show', 'valid-invitation-token'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('invitations/accept')
                ->where('invitation.name', 'Invited Employee')
                ->where('invitation.username', 'invited.employee')
                ->where('invitation.email', 'invited.employee@example.com')
                ->where('invitation.role', 'Manager')
            );
    }

    public function test_invalid_or_expired_invitation_cannot_be_opened(): void
    {
        $this->get(route('invitations.show', 'unknown-token'))->assertNotFound();

        $this->createInvitation('expired-token', now()->subMinute()->toDateTimeString());

        $this->get(route('invitations.show', 'expired-token'))->assertNotFound();
    }

    public function test_employee_can_accept_invitation_and_set_password(): void
    {
        $invitation = $this->createInvitation();

        $response = $this->post(route('invitations.accept', 'valid-invitation-token'), [
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');

        $user = User::where('username', 'invited.employee')->firstOrFail();

        $this->assertSame($invitation->role_id, $user->primary_role_id);
        $this->assertTrue($user->roles()->whereKey($invitation->role_id)->exists());
        $this->assertTrue(Hash::check('StrongPass123', $user->password));

        $this->assertNotNull($invitation->fresh()->accepted_at);

        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $user->id,
            'event' => 'employee.invitation.accepted',
            'subject_type' => User::class,
            'subject_id' => $user->id,
        ]);
    }

    public function test_accepted_invitation_cannot_be_used_again(): void
    {
        $invitation = $this->createInvitation();

        $payload = [
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ];

        $this->post(route('invitations.accept', 'valid-invitation-token'), $payload)
            ->assertRedirect(route('login'));

        $this->post(route('invitations.accept', 'valid-invitation-token'), $payload)
            ->assertNotFound();

        $this->assertDatabaseCount('users', 1);
        $this->assertNotNull($invitation->fresh()->accepted_at);
    }

    public function test_invitation_is_rejected_if_username_or_email_is_already_registered(): void
    {
        $this->createInvitation();

        User::factory()->create([
            'username' => 'invited.employee',
            'email' => 'existing@example.com',
        ]);

        $this->get(route('invitations.show', 'valid-invitation-token'))
            ->assertNotFound();

        $this->post(route('invitations.accept', 'valid-invitation-token'), [
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ])->assertNotFound();
    }

    public function test_password_must_be_confirmed_and_at_least_eight_characters(): void
    {
        $this->createInvitation();

        $this->post(route('invitations.accept', 'valid-invitation-token'), [
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseCount('users', 0);
    }
}
