<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    /**
     * Create a custom role.
     */
    public function store(Request $request, ActivityLogService $activityLog): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:roles,name'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $baseSlug = Str::slug($validated['name']);
        $baseSlug = $baseSlug !== '' ? $baseSlug : 'custom-role';
        $slug = $baseSlug;
        $suffix = 2;

        while (Role::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $suffix++;
        }

        $role = Role::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'is_system' => false,
        ]);

        $activityLog->record(
            'role.created',
            $role,
            ['name' => $role->name, 'slug' => $role->slug],
            'Custom role created',
        );

        return to_route('roles.index')->with('success', 'Role created successfully.');
    }


    /**
     * Update the name and description of a custom role.
     */
    public function update(
        Request $request,
        Role $role,
        ActivityLogService $activityLog,
    ): RedirectResponse {
        abort_if($role->is_system, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:roles,name,' . $role->id],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $old = [
            'name' => $role->name,
            'description' => $role->description,
        ];

        $new = [
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ];

        if ($old !== $new) {
            DB::transaction(function () use ($role, $new, $old, $activityLog): void {
                $role->update($new);

                $activityLog->record(
                    'role.updated',
                    $role,
                    ['old' => $old, 'new' => $new],
                    'Custom role updated',
                );
            });
        }

        return to_route('roles.index')->with('success', 'Role updated successfully.');
    }


    /**
     * Delete an unused custom role.
     */
    public function destroy(Role $role, ActivityLogService $activityLog): RedirectResponse
    {
        abort_if($role->is_system, 403);

        if ($role->users()->exists() || $role->primaryUsers()->exists()) {
            return to_route('roles.index')
                ->with('error', 'A role assigned to employees cannot be deleted.');
        }

        DB::transaction(function () use ($role, $activityLog): void {
            $activityLog->record(
                'role.deleted',
                $role,
                ['name' => $role->name, 'slug' => $role->slug],
                'Custom role deleted',
            );

            $role->permissions()->detach();
            $role->delete();
        });

        return to_route('roles.index')->with('success', 'Role deleted successfully.');
    }

    /**
     * Show the permission matrix for a role.
     */
    public function editPermissions(Request $request, Role $role): Response
    {
        $this->ensureRoleCanBeManaged($request, $role);
        $isSuperAdmin = $request->user()?->roles()->where('slug', 'super-admin')->exists()
            || $request->user()?->primaryRole()->where('slug', 'super-admin')->exists();

        $permissions = Permission::query()
            ->orderBy('module')
            ->orderBy('action')
            ->get()
            ->map(fn (Permission $permission) => [
                'id' => $permission->id,
                'name' => $permission->name,
                'module' => $permission->module,
                'action' => $permission->action,
                'description' => $permission->description,
                'effect' => $role->permissions
                    ->firstWhere('id', $permission->id)?->pivot?->effect,
                'is_sensitive' => in_array($permission->name, ['permissions.assign', 'permissions.revoke'], true),
            ]);

        return Inertia::render('roles/permissions', [
            'isSuperAdmin' => (bool) $isSuperAdmin,
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'slug' => $role->slug,
                'is_system' => $role->is_system,
            ],
            'permissions' => $permissions,
        ]);
    }

    /**
     * Replace the role's permission rules. Omitted permissions are unassigned.
     */
    public function updatePermissions(
        Request $request,
        Role $role,
        ActivityLogService $activityLog,
    ): RedirectResponse {
        $this->ensureRoleCanBeManaged($request, $role);

        $validated = $request->validate([
            'permissions' => ['present', 'array'],
            'permissions.*.id' => ['required', 'integer', 'distinct', 'exists:permissions,id'],
            'permissions.*.effect' => ['required', 'in:allow,deny'],
        ]);

        $before = $role->permissions()
            ->get()
            ->mapWithKeys(fn (Permission $permission) => [
                $permission->id => $permission->pivot->effect,
            ])
            ->all();

        $sensitivePermissionIds = Permission::query()
            ->whereIn('name', ['permissions.assign', 'permissions.revoke'])
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $requestedSensitive = collect($validated['permissions'])
            ->filter(fn (array $rule) => in_array((int) $rule['id'], $sensitivePermissionIds, true))
            ->mapWithKeys(fn (array $rule) => [(int) $rule['id'] => $rule['effect']])
            ->all();

        $sensitiveRulesChanged = false;
        foreach ($sensitivePermissionIds as $permissionId) {
            if (($before[$permissionId] ?? null) !== ($requestedSensitive[$permissionId] ?? null)) {
                $sensitiveRulesChanged = true;
                break;
            }
        }

        $isSuperAdmin = $request->user()?->roles()->where('slug', 'super-admin')->exists()
            || $request->user()?->primaryRole()->where('slug', 'super-admin')->exists();

        abort_if($sensitiveRulesChanged && ! $isSuperAdmin, 403);

        $sync = collect($validated['permissions'])
            ->mapWithKeys(fn (array $rule) => [
                $rule['id'] => ['effect' => $rule['effect']],
            ])
            ->all();

        DB::transaction(function () use ($role, $sync): void {
            $role->permissions()->sync($sync);
        });

        $after = $role->permissions()
            ->get()
            ->mapWithKeys(fn (Permission $permission) => [
                $permission->id => $permission->pivot->effect,
            ])
            ->all();

        if ($before !== $after) {
            $activityLog->record(
                'role.permissions_updated',
                $role,
                ['old' => $before, 'new' => $after],
                'Role permissions updated',
            );
        }

        return to_route('roles.permissions.edit', $role)
            ->with('success', 'Role permissions updated successfully.');
    }


    /**
     * Built-in roles are protected: only a Super Admin may change their rules.
     */
    private function ensureRoleCanBeManaged(Request $request, Role $role): void
    {
        if (! $role->is_system) {
            return;
        }

        $user = $request->user();
        $isSuperAdmin = $user?->roles()->where('slug', 'super-admin')->exists()
            || $user?->primaryRole()->where('slug', 'super-admin')->exists();

        abort_unless($isSuperAdmin, 403);
    }

    /**
     * Display the available system and custom roles.
     */
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $roles = Role::query()
            ->withCount(['users', 'primaryUsers', 'permissions'])
            ->when($validated['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('roles/index', [
            'roles' => $roles,
            'filters' => [
                'search' => $validated['search'] ?? '',
            ],
            'summary' => [
                'total' => Role::count(),
                'system' => Role::where('is_system', true)->count(),
                'custom' => Role::where('is_system', false)->count(),
            ],
        ]);
    }
}
