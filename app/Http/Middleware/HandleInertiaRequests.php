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
                'can_create_users' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'users.create')
                    : false,
                'can_update_users' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'users.update')
                    : false,
                'can_create_products' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'products.create')
                    : false,
                'can_update_products' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'products.update')
                    : false,
                'can_suppliers_create' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'suppliers.create')
                    : false,
                'can_suppliers_update' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'suppliers.update')
                    : false,
                'can_categories_create' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'categories.create')
                    : false,
                'can_categories_update' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'categories.update')
                    : false,
                'can_categories_delete' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'categories.delete')
                    : false,
                'can_customers_create' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'customers.create')
                    : false,
                'can_customers_update' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'customers.update')
                    : false,
                'can_customers_delete' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'customers.delete')
                    : false,
                'can_orders_create' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'orders.create')
                    : false,
                'can_orders_update_status' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'orders.update_status')
                    : false,
                'can_shipments_create' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'shipments.create')
                    : false,
                'can_shipments_update_status' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'shipments.update_status')
                    : false,
                'can_delivery_companies_create' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'delivery_companies.create')
                    : false,
                'can_delivery_companies_update' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'delivery_companies.update')
                    : false,
                'can_delivery_rates_create' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'delivery_rates.create')
                    : false,
                'can_delivery_rates_update' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'delivery_rates.update')
                    : false,
                'can_view_dashboard' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'dashboard.view')
                    : false,
                'can_view_products' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'products.view')
                    : false,
                'can_view_suppliers' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'suppliers.view')
                    : false,
                'can_view_categories' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'categories.view')
                    : false,
                'can_view_customers' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'customers.view')
                    : false,
                'can_view_orders' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'orders.view')
                    : false,
                'can_view_shipments' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'shipments.view')
                    : false,
                'can_view_delivery_companies' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'delivery_companies.view')
                    : false,
                'can_view_delivery_rates' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'delivery_rates.view')
                    : false,
                'can_view_users' => $request->user()
                    ? app(PermissionService::class)->allows($request->user(), 'users.view')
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
