<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryCompanyController;
use App\Http\Controllers\DeliveryRateController;
use App\Http\Controllers\EmployeeInvitationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('login.store');

    // Public employee invitation acceptance.
    Route::get('/invitations/{token}', [EmployeeInvitationController::class, 'show'])
        ->middleware('throttle:10,1')
        ->name('invitations.show');

    Route::post('/invitations/{token}', [EmployeeInvitationController::class, 'accept'])
        ->middleware('throttle:10,1')
        ->name('invitations.accept');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::post('/language/{locale}', function (Request $request, string $locale) {
    abort_unless(in_array($locale, ['ar', 'en'], true), 404);

    $request->session()->put('locale', $locale);

    return back();
})->name('language.switch');

// All administration pages and actions require an authenticated user.
Route::middleware(['auth', 'account.active'])->group(function () {
    Route::get('/account/password', [PasswordController::class, 'edit'])
        ->name('account.password.edit');

    Route::put('/account/password', [PasswordController::class, 'update'])
        ->name('account.password.update');

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    // Role management
    Route::get('/roles', [RoleController::class, 'index'])
        ->middleware('permission:roles.view')
        ->name('roles.index');

    Route::post('/roles', [RoleController::class, 'store'])
        ->middleware('permission:roles.create')
        ->name('roles.store');

    Route::put('/roles/{role}', [RoleController::class, 'update'])
        ->middleware('permission:roles.update')
        ->name('roles.update');

    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])
        ->middleware('permission:roles.delete')
        ->name('roles.destroy');

    Route::get('/roles/{role}/permissions', [RoleController::class, 'editPermissions'])
        ->middleware('permission:roles.update')
        ->name('roles.permissions.edit');

    Route::put('/roles/{role}/permissions', [RoleController::class, 'updatePermissions'])
        ->middleware('permission:roles.update')
        ->name('roles.permissions.update');

    // Activity history
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])
        ->middleware('permission:activity_logs.view')
        ->name('activity-logs.index');

    // Employee accounts
    Route::get('/users', [UserController::class, 'index'])
        ->middleware('permission:users.view')
        ->name('users.index');

    Route::post('/users/invitations', [UserController::class, 'storeInvitation'])
        ->middleware('permission:users.create')
        ->name('users.invitations.store');

    Route::get('/users/{employee}/permissions', [UserController::class, 'permissions'])
        ->middleware('permission:users.update')
        ->name('users.permissions.show');

    Route::put('/users/{employee}/permissions', [UserController::class, 'updatePermissions'])
        ->middleware('permission:users.update')
        ->name('users.permissions.update');

    Route::get('/users/{employee}/edit', [UserController::class, 'edit'])
        ->middleware('permission:users.update')
        ->name('users.edit');

    Route::put('/users/{employee}', [UserController::class, 'update'])
        ->middleware('permission:users.update')
        ->name('users.update');

    Route::patch('/users/{employee}/deactivate', [UserController::class, 'deactivate'])
        ->middleware('permission:users.deactivate')
        ->name('users.deactivate');

    Route::patch('/users/{employee}/reactivate', [UserController::class, 'reactivate'])
        ->middleware('permission:users.deactivate')
        ->name('users.reactivate');

    // Products
    Route::get('/products', [ProductController::class, 'index'])
        ->middleware('permission:products.view')
        ->name('products.index');
    Route::get('/products/create', [ProductController::class, 'create'])
        ->middleware('permission:products.create')
        ->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])
        ->middleware('permission:products.create')
        ->name('products.store');
    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])
        ->middleware('permission:products.update')
        ->name('products.edit');
    Route::put('/products/{product}', [ProductController::class, 'update'])
        ->middleware('permission:products.update')
        ->name('products.update');

    // Suppliers
    Route::get('/suppliers', [SupplierController::class, 'index'])
        ->middleware('permission:suppliers.view')
        ->name('suppliers.index');
    Route::get('/suppliers/create', [SupplierController::class, 'create'])
        ->middleware('permission:suppliers.create')
        ->name('suppliers.create');
    Route::post('/suppliers', [SupplierController::class, 'store'])
        ->middleware('permission:suppliers.create')
        ->name('suppliers.store');
    Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])
        ->middleware('permission:suppliers.update')
        ->name('suppliers.edit');
    Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])
        ->middleware('permission:suppliers.update')
        ->name('suppliers.update');

    // Delivery Companies
    Route::get('/delivery-companies', [DeliveryCompanyController::class, 'index'])
        ->middleware('permission:delivery_companies.view')
        ->name('delivery-companies.index');
    Route::get('/delivery-companies/create', [DeliveryCompanyController::class, 'create'])
        ->middleware('permission:delivery_companies.create')
        ->name('delivery-companies.create');
    Route::post('/delivery-companies', [DeliveryCompanyController::class, 'store'])
        ->middleware('permission:delivery_companies.create')
        ->name('delivery-companies.store');
    Route::get('/delivery-companies/{deliveryCompany}/edit', [DeliveryCompanyController::class, 'edit'])
        ->middleware('permission:delivery_companies.update')
        ->name('delivery-companies.edit');
    Route::put('/delivery-companies/{deliveryCompany}', [DeliveryCompanyController::class, 'update'])
        ->middleware('permission:delivery_companies.update')
        ->name('delivery-companies.update');

    // Delivery Rates
    Route::get('/delivery-rates', [DeliveryRateController::class, 'index'])
        ->middleware('permission:delivery_rates.view')
        ->name('delivery-rates.index');
    Route::get('/delivery-rates/create', [DeliveryRateController::class, 'create'])
        ->middleware('permission:delivery_rates.create')
        ->name('delivery-rates.create');
    Route::post('/delivery-rates', [DeliveryRateController::class, 'store'])
        ->middleware('permission:delivery_rates.create')
        ->name('delivery-rates.store');
    Route::get('/delivery-rates/{deliveryRate}/edit', [DeliveryRateController::class, 'edit'])
        ->middleware('permission:delivery_rates.update')
        ->name('delivery-rates.edit');
    Route::put('/delivery-rates/{deliveryRate}', [DeliveryRateController::class, 'update'])
        ->middleware('permission:delivery_rates.update')
        ->name('delivery-rates.update');

    // Categories
    Route::get('/categories', [CategoryController::class, 'index'])
        ->middleware('permission:categories.view')
        ->name('categories.index');
    Route::get('/categories/create', [CategoryController::class, 'create'])
        ->middleware('permission:categories.create')
        ->name('categories.create');
    Route::post('/categories', [CategoryController::class, 'store'])
        ->middleware('permission:categories.create')
        ->name('categories.store');
    Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])
        ->middleware('permission:categories.update')
        ->name('categories.edit');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])
        ->middleware('permission:categories.update')
        ->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])
        ->middleware('permission:categories.delete')
        ->name('categories.destroy');

    // Customers
    Route::get('/customers', [CustomerController::class, 'index'])
        ->middleware('permission:customers.view')
        ->name('customers.index');
    Route::get('/customers/create', [CustomerController::class, 'create'])
        ->middleware('permission:customers.create')
        ->name('customers.create');
    Route::post('/customers', [CustomerController::class, 'store'])
        ->middleware('permission:customers.create')
        ->name('customers.store');
    Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])
        ->middleware('permission:customers.update')
        ->name('customers.edit');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])
        ->middleware('permission:customers.update')
        ->name('customers.update');
    Route::patch('/customers/{customer}', [CustomerController::class, 'update'])
        ->middleware('permission:customers.update');
    Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])
        ->middleware('permission:customers.delete')
        ->name('customers.destroy');

    // Orders
    Route::get('/orders', [OrderController::class, 'index'])
        ->middleware('permission:orders.view')
        ->name('orders.index');

    Route::get('/orders/create', [OrderController::class, 'create'])
        ->middleware('permission:orders.create')
        ->name('orders.create');

    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])
        ->middleware('permission:orders.update_status')
        ->name('orders.status.update');

    Route::get('/orders/{order}', [OrderController::class, 'show'])
        ->middleware('permission:orders.view')
        ->name('orders.show');

    Route::post('/orders', [OrderController::class, 'store'])
        ->middleware('permission:orders.create')
        ->name('orders.store');

    // Shipments
    Route::get('/shipments', [ShipmentController::class, 'index'])
        ->middleware('permission:shipments.view')
        ->name('shipments.index');

    Route::get('/orders/{order}/shipments/create', [ShipmentController::class, 'create'])
        ->middleware('permission:shipments.create')
        ->name('shipments.create');

    Route::post('/orders/{order}/shipments', [ShipmentController::class, 'store'])
        ->middleware('permission:shipments.create')
        ->name('shipments.store');

    Route::patch('/shipments/{shipment}/status', [ShipmentController::class, 'updateStatus'])
        ->middleware('permission:shipments.update_status')
        ->name('shipments.status.update');
});
