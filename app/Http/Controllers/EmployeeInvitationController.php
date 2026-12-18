<?php

namespace App\Http\Controllers;

use App\Models\EmployeeInvitation;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeInvitationController extends Controller
{
    /**
     * Display a valid employee invitation.
     */
    public function show(string $token): Response
    {
        $invitation = $this->findUsableInvitation($token);

        return Inertia::render('invitations/accept', [
            'token' => $token,
            'invitation' => [
                'name' => $invitation->name,
                'username' => $invitation->username,
                'email' => $invitation->email,
                'role' => $invitation->role->name,
            ],
        ]);
    }

    /**
     * Accept an invitation and create the employee account.
     */
    public function accept(Request $request, string $token): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ]);

        DB::transaction(function () use ($token, $validated) {
            $invitation = EmployeeInvitation::query()
                ->where('token', hash('sha256', $token))
                ->whereNull('accepted_at')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureInvitationDoesNotEscalatePrivileges($invitation);

            $alreadyRegistered = User::query()
                ->where('username', $invitation->username)
                ->orWhere('email', $invitation->email)
                ->exists();

            abort_if($alreadyRegistered, 404);

            $user = User::create([
                'name' => $invitation->name,
                'username' => $invitation->username,
                'email' => $invitation->email,
                'password' => $validated['password'],
            ]);

            $user->roles()->attach($invitation->role_id);
            $user->primary_role_id = $invitation->role_id;
            $user->save();

            app(ActivityLogService::class)->record(
                event: 'employee.invitation.accepted',
                subject: $user,
                properties: [
                    'username' => $user->username,
                    'email' => $user->email,
                    'role_id' => $invitation->role_id,
                ],
                description: 'Employee account created by accepting an invitation.',
                actor: $user,
            );

            $invitation->forceFill([
                'accepted_at' => now(),
            ])->save();
        });

        return redirect()
            ->route('login')
            ->with('success', __('Your account has been created. You can now sign in.'));
    }

    /**
     * A stale invitation must not grant sensitive permission-management powers
     * if its role became privileged after the invitation was issued.
     */
    private function ensureInvitationDoesNotEscalatePrivileges(EmployeeInvitation $invitation): void
    {
        $roleGrantsSensitivePermission = DB::table('permission_role')
            ->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
            ->where('permission_role.role_id', $invitation->role_id)
            ->whereIn('permissions.name', ['permissions.assign', 'permissions.revoke'])
            ->where('permission_role.effect', 'allow')
            ->exists();

        if (! $roleGrantsSensitivePermission) {
            return;
        }

        $inviterIsSuperAdmin = User::query()
            ->whereKey($invitation->invited_by)
            ->whereHas('roles', fn ($query) => $query->where('slug', 'super-admin'))
            ->exists();

        abort_unless($inviterIsSuperAdmin, 404);
    }

    /**
     * Find a pending, unexpired invitation that does not conflict with an account.
     */
    private function findUsableInvitation(string $token): EmployeeInvitation
    {
        $invitation = EmployeeInvitation::query()
            ->with('role:id,name')
            ->where('token', hash('sha256', $token))
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->firstOrFail();

        $this->ensureInvitationDoesNotEscalatePrivileges($invitation);

        $alreadyRegistered = User::query()
            ->where('username', $invitation->username)
            ->orWhere('email', $invitation->email)
            ->exists();

        abort_if($alreadyRegistered, 404);

        return $invitation;
    }
}
