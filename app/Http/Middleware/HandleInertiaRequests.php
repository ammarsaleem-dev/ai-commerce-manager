<?php

namespace App\Http\Middleware;

use App\Services\PermissionService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $locale = app()->getLocale();

        $translations = json_decode(
            file_get_contents(lang_path("{$locale}.json")),
            true
        ) ?? [];

        return [
            ...parent::share($request),

            'name' => config('app.name'),

            'auth' => [
                'user' => $request->user()?->only(['id', 'name', 'username']),
                'can_view_roles' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'roles.view')
                    : false,
                'can_create_roles' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'roles.create')
                    : false,
                'can_update_roles' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'roles.update')
                    : false,
                'can_delete_roles' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'roles.delete')
                    : false,
                'can_deactivate_users' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'users.deactivate')
                    : false,
                'can_create_products' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'products.create')
                    : false,
                'can_update_products' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'products.update')
                    : false,
                'can_view_activity_logs' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'activity_logs.view')
                    : false,
            ],

            'locale' => $locale,

            'direction' => $locale === 'ar' ? 'rtl' : 'ltr',

            'translations' => $translations,

            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'invitation_url' => fn () => $request->session()->get('invitation_url'),
            ],
        ];
    }
}
