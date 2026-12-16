<?php

namespace App\Http\Controllers;

use App\Models\EmployeeInvitation;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Display employee accounts.
     */
    public function index(Request $request): Response
    {
        $users = User::query()
            ->with(['primaryRole:id,name,slug'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->trim()->toString();

                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $isSuperAdmin = $request->user()
            ->roles()
            ->where('slug', 'super-admin')
            ->exists();

        $assignableRoleSlugs = $isSuperAdmin
            ? ['admin', 'manager', 'staff']
            : ['manager', 'staff'];

        return Inertia::render('users/index', [
            'users' => $users,
            'isSuperAdmin' => $isSuperAdmin,
            'currentUserId' => $request->user()->id,
            'roles' => Role::query()
                ->whereIn('slug', $assignableRoleSlugs)
                ->orderBy('id')
                ->get(['id', 'name', 'slug']),
            'filters' => [
                'search' => $request->input('search', ''),
            ],
        ]);
    }

    /**
     * Create a one-time employee invitation and return its copyable URL.
     */
    public function storeInvitation(Request $request): RedirectResponse
    {
        $actor = $request->user();
        $isSuperAdmin = $actor->roles()->where('slug', 'super-admin')->exists();

        $assignableRoleSlugs = $isSuperAdmin
            ? ['admin', 'manager', 'staff']
            : ['manager', 'staff'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:255',
                'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('users', 'username'),
                Rule::unique('employee_invitations', 'username')
                    ->where(fn ($query) => $query->whereNull('accepted_at')->where('expires_at', '>', now())),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
                Rule::unique('employee_invitations', 'email')
                    ->where(fn ($query) => $query->whereNull('accepted_at')->where('expires_at', '>', now())),
            ],
            'role_id' => [
                'required',
                'integer',
                Rule::exists('roles', 'id')->whereIn('slug', $assignableRoleSlugs),
            ],
        ]);

        $plainToken = Str::random(64);

        DB::transaction(function () use ($validated, $actor, $plainToken) {
            return EmployeeInvitation::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => strtolower($validated['email']),
                'role_id' => $validated['role_id'],
                'token' => hash('sha256', $plainToken),
                'expires_at' => Carbon::now()->addDays(7),
                'invited_by' => $actor->id,
            ]);
        });

        return back()->with('invitation_url', url('/invitations/'.$plainToken));
    }

    /**
     * Show the employee account edit form.
     */
    public function edit(Request $request, User $employee): Response
    {
        abort_if($employee->roles()->where('slug', 'super-admin')->exists(), 403);

        $isSuperAdmin = $request->user()
            ->roles()
            ->where('slug', 'super-admin')
            ->exists();

        abort_if(
            ! $isSuperAdmin && $employee->primaryRole()->where('slug', 'admin')->exists(),
            403,
        );

        $assignableRoleSlugs = $isSuperAdmin
            ? ['admin', 'manager', 'staff']
            : ['manager', 'staff'];

        return Inertia::render('users/edit', [
            'employee' => [
                'id' => $employee->id,
                'name' => $employee->name,
                'username' => $employee->username,
                'email' => $employee->email,
                'primary_role_id' => $employee->primary_role_id,
                'expires_at' => $employee->expires_at?->format('Y-m-d\\TH:i'),
            ],
            'roles' => Role::query()
                ->whereIn('slug', $assignableRoleSlugs)
                ->orderBy('id')
                ->get(['id', 'name', 'slug']),
        ]);
    }

    /**
     * Update an employee's basic account details and primary role.
     */
    public function update(Request $request, User $employee): RedirectResponse
    {
        abort_if($employee->roles()->where('slug', 'super-admin')->exists(), 403);

        $isSuperAdmin = $request->user()
            ->roles()
            ->where('slug', 'super-admin')
            ->exists();

        abort_if(
            ! $isSuperAdmin && $employee->primaryRole()->where('slug', 'admin')->exists(),
            403,
        );

        $assignableRoleSlugs = $isSuperAdmin
            ? ['admin', 'manager', 'staff']
            : ['manager', 'staff'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:255',
                'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($employee->id),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($employee->id),
            ],
            'role_id' => [
                'required',
                'integer',
                Rule::exists('roles', 'id')->whereIn('slug', $assignableRoleSlugs),
            ],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        DB::transaction(function () use ($employee, $validated, $request) {
            $employee->loadMissing('primaryRole:id,name,slug');

            $oldValues = [
                'name' => $employee->name,
                'username' => $employee->username,
                'email' => $employee->email,
                'primary_role_id' => $employee->primary_role_id,
                'primary_role' => $employee->primaryRole?->name,
                'expires_at' => $employee->expires_at?->toISOString(),
            ];

            $oldPrimaryRoleId = $employee->primary_role_id;
            $newPrimaryRoleId = (int) $validated['role_id'];

            $employee->name = $validated['name'];
            $employee->username = $validated['username'];
            $employee->email = strtolower($validated['email']);
            $employee->expires_at = $validated['expires_at'] ?? null;
            $employee->save();

            $employee->roles()->syncWithoutDetaching([$newPrimaryRoleId]);

            if ($oldPrimaryRoleId && $oldPrimaryRoleId !== $newPrimaryRoleId) {
                $employee->roles()->detach($oldPrimaryRoleId);
            }

            $employee->primary_role_id = $newPrimaryRoleId;
            $employee->save();
            $employee->load('primaryRole:id,name,slug');

            $newValues = [
                'name' => $employee->name,
                'username' => $employee->username,
                'email' => $employee->email,
                'primary_role_id' => $employee->primary_role_id,
                'primary_role' => $employee->primaryRole?->name,
                'expires_at' => $employee->expires_at?->toISOString(),
            ];

            if ($oldValues !== $newValues) {
                app(ActivityLogService::class)->record(
                    event: 'employee.updated',
                    subject: $employee,
                    properties: ['old' => $oldValues, 'new' => $newValues],
                    description: 'Employee account details updated.',
                    actor: $request->user(),
                );
            }
        });

        return redirect()
            ->route('users.index')
            ->with('success', 'Employee updated successfully.');
    }


    /**
     * Deactivate an employee account without deleting its history.
     */
    public function deactivate(Request $request, User $employee): RedirectResponse
    {
        $this->authorizeEmployeeLifecycleAction($request, $employee);

        if (! $employee->is_active) {
            return back()->with('success', 'Employee account is already inactive.');
        }

        $employee->forceFill([
            'is_active' => false,
            'deactivated_at' => now(),
            'deactivated_by' => $request->user()->id,
            'reactivated_at' => null,
            'reactivated_by' => null,
        ])->save();

        app(ActivityLogService::class)->record(
            event: 'employee.deactivated',
            subject: $employee,
            properties: ['old' => ['is_active' => true], 'new' => ['is_active' => false]],
            description: 'Employee account deactivated.',
            actor: $request->user(),
        );

        return back()->with('success', 'Employee account deactivated successfully.');
    }

    /**
     * Reactivate a previously deactivated employee account.
     */
    public function reactivate(Request $request, User $employee): RedirectResponse
    {
        $this->authorizeEmployeeLifecycleAction($request, $employee);

        if ($employee->is_active) {
            return back()->with('success', 'Employee account is already active.');
        }

        $employee->forceFill([
            'is_active' => true,
            'reactivated_at' => now(),
            'reactivated_by' => $request->user()->id,
        ])->save();

        app(ActivityLogService::class)->record(
            event: 'employee.reactivated',
            subject: $employee,
            properties: ['old' => ['is_active' => false], 'new' => ['is_active' => true]],
            description: 'Employee account reactivated.',
            actor: $request->user(),
        );

        return back()->with('success', 'Employee account reactivated successfully.');
    }

    /**
     * Ensure the actor may manage the target employee's account lifecycle.
     */
    private function authorizeEmployeeLifecycleAction(Request $request, User $employee): void
    {
        abort_if($request->user()->is($employee), 403);
        abort_if($employee->roles()->where('slug', 'super-admin')->exists(), 403);

        $isSuperAdmin = $request->user()
            ->roles()
            ->where('slug', 'super-admin')
            ->exists();

        abort_if(
            ! $isSuperAdmin && $employee->primaryRole()->where('slug', 'admin')->exists(),
            403,
        );
    }

}
