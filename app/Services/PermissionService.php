<?php

namespace App\\Services;

use App\\Models\\User;
use Illuminate\\Support\\Facades\\DB;

class PermissionService
{
    /**
     * Determine whether the user may perform the named permission.
     *
     * Direct user rules take precedence over role rules. If no direct rule
     * applies, an explicit deny from any assigned role overrides role allows.
     */
    public function allows(User $user, string $permissionName): bool
    {
        $directEffect = DB::table('user_permissions')
            ->join('permissions', 'permissions.id', '=', 'user_permissions.permission_id')
            ->where('user_permissions.user_id', $user->id)
            ->where('permissions.name', $permissionName)
            ->where(function ($query) {
                $query->whereNull('user_permissions.expires_at')
                    ->orWhere('user_permissions.expires_at', '>', now());
            })
            ->value('user_permissions.effect');

        if ($directEffect === 'deny') {
            return false;
        }

        if ($directEffect === 'allow') {
            return true;
        }

        $roleEffects = DB::table('role_user')
            ->join('permission_role', 'permission_role.role_id', '=', 'role_user.role_id')
            ->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
            ->where('role_user.user_id', $user->id)
            ->where('permissions.name', $permissionName)
            ->pluck('permission_role.effect');

        if ($roleEffects->contains('deny')) {
            return false;
        }

        return $roleEffects->contains('allow');
    }
}
