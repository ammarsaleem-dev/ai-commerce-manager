<?php

use App\\Models\\Permission;
use App\\Models\\Role;
use App\\Models\\User;
use App\\Services\\PermissionService;

function makePermissionServicePermission(): Permission
{
    return Permission::create([
        'name' => 'orders.view',
        'module' => 'orders',
        'action' => 'view',
    ]);
}

function makePermissionServiceRole(string $slug): Role
{
    return Role::create([
        'name' => ucfirst($slug),
        'slug' => $slug,
        'is_system' => false,
    ]);
}

test('it denies access when a direct user deny exists even if a role allows it', function () {
    $user = User::factory()->create();
    $permission = makePermissionServicePermission();
    $role = makePermissionServiceRole('order-manager');

    $user->roles()->attach($role);
    $role->permissions()->attach($permission, ['effect' => 'allow']);
    $user->directPermissions()->attach($permission, ['effect' => 'deny']);

    expect(app(PermissionService::class)->allows($user, 'orders.view'))->toBeFalse();
});

test('a direct user allow takes precedence over role rules', function () {
    $user = User::factory()->create();
    $permission = makePermissionServicePermission();
    $role = makePermissionServiceRole('restricted-manager');

    $user->roles()->attach($role);
    $role->permissions()->attach($permission, ['effect' => 'deny']);
    $user->directPermissions()->attach($permission, ['effect' => 'allow']);

    expect(app(PermissionService::class)->allows($user, 'orders.view'))->toBeTrue();
});

test('a role deny overrides an allow from another assigned role', function () {
    $user = User::factory()->create();
    $permission = makePermissionServicePermission();
    $allowRole = makePermissionServiceRole('viewer');
    $denyRole = makePermissionServiceRole('blocked-viewer');

    $user->roles()->attach([$allowRole->id, $denyRole->id]);
    $allowRole->permissions()->attach($permission, ['effect' => 'allow']);
    $denyRole->permissions()->attach($permission, ['effect' => 'deny']);

    expect(app(PermissionService::class)->allows($user, 'orders.view'))->toBeFalse();
});

test('it grants access when an assigned role allows the permission and no role denies it', function () {
    $user = User::factory()->create();
    $permission = makePermissionServicePermission();
    $role = makePermissionServiceRole('viewer');

    $user->roles()->attach($role);
    $role->permissions()->attach($permission, ['effect' => 'allow']);

    expect(app(PermissionService::class)->allows($user, 'orders.view'))->toBeTrue();
});

test('it ignores expired direct rules and denies by default when no role grants access', function () {
    $user = User::factory()->create();
    $permission = makePermissionServicePermission();

    $user->directPermissions()->attach($permission, [
        'effect' => 'allow',
        'expires_at' => now()->subMinute(),
    ]);

    expect(app(PermissionService::class)->allows($user, 'orders.view'))->toBeFalse();
});

test('it denies access by default when no matching rule exists', function () {
    $user = User::factory()->create();

    expect(app(PermissionService::class)->allows($user, 'orders.view'))->toBeFalse();
});
