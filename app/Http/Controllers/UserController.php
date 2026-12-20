<?php

namespace App\Http\Controllers;

use App\Models\EmployeeInvitation;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\PermissionService;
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

        $this->authorizeAssignableRole($request, (int) $validated['role_id']);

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
     * Display an employee's direct and role-inherited permission rules.
     */
    public function permissions(Request $request, User $employee): Response
    {
        $this->authorizeEmployeePermissionsView($request, $employee);

        $employee->load(['primaryRole:id,name,slug', 'roles:id,name,slug']);
        $assignedRoleIds = $employee->roles->modelKeys();
        $permissions = \App\Models\Permission::query()
            ->with(['roles' => fn ($query) => $query
                ->whereIn('roles.id', $assignedRoleIds)
                ->select('roles.id', 'roles.name', 'roles.slug')])
            ->orderBy('module')
            ->orderBy('action')
            ->get();

        $directRules = \Illuminate\Support\Facades\DB::table('user_permissions')
            ->where('user_id', $employee->id)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->get(['permission_id', 'effect', 'expires_at'])
            ->keyBy('permission_id');

        $permissionRows = $permissions->map(function ($permission) use ($directRules) {
            $direct = $directRules->get($permission->id);
            $roleRules = $permission->roles
                ->filter(fn ($role) => $role->pivot->effect === 'allow' || $role->pivot->effect === 'deny')
                ->map(fn ($role) => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'slug' => $role->slug,
                    'effect' => $role->pivot->effect,
                ])->values();

            if ($direct?->effect === 'deny') {
                $effective = 'deny';
                $source = 'direct';
            } elseif ($direct?->effect === 'allow') {
                $effective = 'allow';
                $source = 'direct';
            } elseif ($roleRules->contains('effect', 'deny')) {
                $effective = 'deny';
                $source = 'role';
            } elseif ($roleRules->contains('effect', 'allow')) {
                $effective = 'allow';
                $source = 'role';
            } else {
                $effective = 'not_set';
                $source = 'none';
            }

            return [
                'id' => $permission->id,
                'name' => $permission->name,
                'module' => $permission->module,
                'action' => $permission->action,
                'description' => $permission->description,
                'direct_effect' => $direct?->effect,
                'direct_expires_at' => $direct?->expires_at
                    ? Carbon::parse($direct->expires_at, 'UTC')->toISOString()
                    : null,
                'role_rules' => $roleRules,
                'effective_effect' => $effective,
                'effective_source' => $source,
            ];
        });

        return Inertia::render('users/permissions', [
            'employee' => [
                'id' => $employee->id,
                'name' => $employee->name,
                'username' => $employee->username,
                'email' => $employee->email,
                'primary_role' => $employee->primaryRole?->only(['id', 'name', 'slug']),
                'roles' => $employee->roles->map(fn ($role) => $role->only(['id', 'name', 'slug']))->values(),
            ],
            'permissions' => $permissionRows,
        ]);
    }

    /**
     * Update direct permission rules for an employee.
     */
    public function updatePermissions(
        Request $request,
        User $employee,
        ActivityLogService $activityLog,
        PermissionService $permissionService,
    ): RedirectResponse {
        $this->authorizeEmployeePermissionsView($request, $employee);

        $validated = $request->validate([
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*.id' => ['required', 'integer', 'distinct', 'exists:permissions,id'],
            'permissions.*.effect' => ['required', 'in:allow,deny,not_set'],
            'permissions.*.expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        $rules = collect($validated['permissions']);
        $actor = $request->user();

        DB::transaction(function () use (
            $rules,
            $employee,
            $actor,
            $activityLog,
            $permissionService,
        ): void {
            // Serialize permission updates for this employee before reading the
            // current rules, so concurrent requests cannot authorize stale state.
            User::query()
                ->whereKey($employee->id)
                ->lockForUpdate()
                ->firstOrFail();

            $permissionIds = $rules->pluck('id')->map(fn ($id) => (int) $id)->all();

            $permissionNames = Permission::query()
                ->whereIn('id', $permissionIds)
                ->pluck('name', 'id');

            $beforeRows = DB::table('user_permissions')
                ->where('user_id', $employee->id)
                ->whereIn('permission_id', $permissionIds)
                ->lockForUpdate()
                ->get(['permission_id', 'effect', 'expires_at'])
                ->keyBy('permission_id');

            $changedRules = $rules->filter(function (array $rule) use ($beforeRows): bool {
                $old = $beforeRows->get((int) $rule['id']);

                if ($rule['effect'] === 'not_set') {
                    return $old !== null;
                }

                $newExpiry = ! empty($rule['expires_at'])
                    ? Carbon::parse($rule['expires_at'])->utc()->format('Y-m-d H:i:s')
                    : null;

                return $old === null
                    || $old->effect !== $rule['effect']
                    || $old->expires_at !== $newExpiry;
            })->values();

            if ($changedRules->isEmpty()) {
                return;
            }

            $isSuperAdmin = $actor->roles()->where('slug', 'super-admin')->exists()
                || $actor->primaryRole()->where('slug', 'super-admin')->exists();

            $changesSensitivePermission = $changedRules->contains(
                fn (array $rule) => in_array(
                    $permissionNames[(int) $rule['id']] ?? null,
                    ['permissions.assign', 'permissions.revoke'],
                    true,
                ),
            );

            abort_if($changesSensitivePermission && ! $isSuperAdmin, 403);

            $requiresAssign = $changedRules->contains(
                fn (array $rule) => $rule['effect'] === 'allow',
            );

            $requiresRevoke = $changedRules->contains(function (array $rule) use ($beforeRows): bool {
                $old = $beforeRows->get((int) $rule['id']);

                return $rule['effect'] === 'deny'
                    || $rule['effect'] === 'not_set'
                    || ($old !== null && $old->effect !== $rule['effect']);
            });

            if ($requiresAssign) {
                abort_unless($permissionService->allows($actor, 'permissions.assign'), 403);
            }

            if ($requiresRevoke) {
                abort_unless($permissionService->allows($actor, 'permissions.revoke'), 403);
            }

            $changedIds = $changedRules->pluck('id')->map(fn ($id) => (int) $id)->all();

            $before = collect($changedIds)->mapWithKeys(function (int $id) use ($beforeRows, $permissionNames) {
                $row = $beforeRows->get($id);

                return [
                    $permissionNames[$id] => $row ? [
                        'effect' => $row->effect,
                        'expires_at' => $row->expires_at,
                    ] : null,
                ];
            })->all();

            foreach ($changedRules as $rule) {
                $permissionId = (int) $rule['id'];
                $query = DB::table('user_permissions')
                    ->where('user_id', $employee->id)
                    ->where('permission_id', $permissionId);

                if ($rule['effect'] === 'not_set') {
                    $query->delete();

                    continue;
                }

                $values = [
                    'effect' => $rule['effect'],
                    'assigned_by' => $actor->id,
                    'expires_at' => ! empty($rule['expires_at'])
                        ? Carbon::parse($rule['expires_at'])->utc()->format('Y-m-d H:i:s')
                        : null,
                    'updated_at' => now(),
                ];

                if ($query->exists()) {
                    $query->update($values);
                } else {
                    DB::table('user_permissions')->insert([
                        'user_id' => $employee->id,
                        'permission_id' => $permissionId,
                        ...$values,
                        'created_at' => now(),
                    ]);
                }
            }

            $afterRows = DB::table('user_permissions')
                ->where('user_id', $employee->id)
                ->whereIn('permission_id', $changedIds)
                ->get(['permission_id', 'effect', 'expires_at'])
                ->keyBy('permission_id');

            $after = collect($changedIds)->mapWithKeys(function (int $id) use ($afterRows, $permissionNames) {
                $row = $afterRows->get($id);

                return [
                    $permissionNames[$id] => $row ? [
                        'effect' => $row->effect,
                        'expires_at' => $row->expires_at,
                    ] : null,
                ];
            })->all();

            if ($before !== $after) {
                $activityLog->record(
                    event: 'employee.permissions_updated',
                    subject: $employee,
                    properties: ['old' => $before, 'new' => $after],
                    description: 'Employee direct permissions updated.',
                    actor: $actor,
                );
            }
        });

        return to_route('users.permissions.show', $employee)
            ->with('success', 'Employee permissions updated successfully.');
    }

    /**
     * Prevent non-Super Admin users from assigning a role that grants sensitive
     * permission-management capabilities.
     */
    private function authorizeAssignableRole(Request $request, int $roleId): void
    {
        $actor = $request->user();
        $isSuperAdmin = $actor->roles()->where('slug', 'super-admin')->exists()
            || $actor->primaryRole()->where('slug', 'super-admin')->exists();

        if ($isSuperAdmin) {
            return;
        }

        $roleGrantsSensitivePermission = DB::table('permission_role')
            ->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
            ->where('permission_role.role_id', $roleId)
            ->whereIn('permissions.name', ['permissions.assign', 'permissions.revoke'])
            ->where('permission_role.effect', 'allow')
            ->exists();

        abort_if($roleGrantsSensitivePermission, 403);
    }

    /**
     * Apply the same target-account restrictions used by employee editing.
     */
    private function authorizeEmployeePermissionsView(Request $request, User $employee): void
    {
        abort_if($request->user()->is($employee), 403);
        abort_if($employee->roles()->where('slug', 'super-admin')->exists(), 403);

        $isSuperAdmin = $request->user()->roles()->where('slug', 'super-admin')->exists();

        abort_if(
            ! $isSuperAdmin && $employee->primaryRole()->where('slug', 'admin')->exists(),
            403,
        );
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

        $this->authorizeAssignableRole($request, (int) $validated['role_id']);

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
