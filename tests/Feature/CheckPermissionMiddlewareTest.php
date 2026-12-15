<?php

use App\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Route;

function registerPermissionMiddlewareTestRoute(): void
{
    Route::middleware(['auth', 'permission:orders.view'])
        ->get('/_test/permission-check', fn () => response()->noContent());
}

function makePermissionMiddlewareTestPermission(): Permission
{
    return Permission::create([
        'name' => 'orders.view',
        'module' => 'orders',
        'action' => 'view',
    ]);
}

test('it allows an authenticated user with the required direct permission', function () {
    registerPermissionMiddlewareTestRoute();

    $user = User::factory()->create();
    $permission = makePermissionMiddlewareTestPermission();

    $user->directPermissions()->attach($permission, ['effect' => 'allow']);

    $this->actingAs($user)
        ->get('/_test/permission-check')
        ->assertNoContent();
});

test('it forbids an authenticated user without the required permission', function () {
    registerPermissionMiddlewareTestRoute();

    $this->actingAs(User::factory()->create())
        ->get('/_test/permission-check')
        ->assertForbidden();
});

test('it redirects a guest to login before checking the permission', function () {
    registerPermissionMiddlewareTestRoute();

    $this->get('/_test/permission-check')
        ->assertRedirect(route('login'));
});
