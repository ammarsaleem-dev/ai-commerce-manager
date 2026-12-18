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
        ->middleware('permission:users.update')
        ->name('users.deactivate');

    Route::patch('/users/{employee}/reactivate', [UserController::class, 'reactivate'])
        ->middleware('permission:users.update')
        ->name('users.reactivate');

    // Products
    Route::get('/products', [ProductController::class, 'index'])
        ->name('products.index');
    Route::get('/products/create', [ProductController::class, 'create'])
        ->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])
        ->name('products.store');
    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])
        ->name('products.edit');
    Route::put('/products/{product}', [ProductController::class, 'update'])
        ->name('products.update');

    // Suppliers
    Route::get('/suppliers', [SupplierController::class, 'index'])
        ->name('suppliers.index');
    Route::get('/suppliers/create', [SupplierController::class, 'create'])
        ->name('suppliers.create');
    Route::post('/suppliers', [SupplierController::class, 'store'])
        ->name('suppliers.store');
    Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])
        ->name('suppliers.edit');
    Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])
        ->name('suppliers.update');

    // Delivery Companies
    Route::get('/delivery-companies', [DeliveryCompanyController::class, 'index'])
        ->name('delivery-companies.index');
    Route::get('/delivery-companies/create', [DeliveryCompanyController::class, 'create'])
        ->name('delivery-companies.create');
    Route::post('/delivery-companies', [DeliveryCompanyController::class, 'store'])
        ->name('delivery-companies.store');
    Route::get('/delivery-companies/{deliveryCompany}/edit', [DeliveryCompanyController::class, 'edit'])
        ->name('delivery-companies.edit');
    Route::put('/delivery-companies/{deliveryCompany}', [DeliveryCompanyController::class, 'update'])
        ->name('delivery-companies.update');

    // Delivery Rates
    Route::get('/delivery-rates', [DeliveryRateController::class, 'index'])
        ->name('delivery-rates.index');
    Route::get('/delivery-rates/create', [DeliveryRateController::class, 'create'])
        ->name('delivery-rates.create');
    Route::post('/delivery-rates', [DeliveryRateController::class, 'store'])
        ->name('delivery-rates.store');
    Route::get('/delivery-rates/{deliveryRate}/edit', [DeliveryRateController::class, 'edit'])
        ->name('delivery-rates.edit');
    Route::put('/delivery-rates/{deliveryRate}', [DeliveryRateController::class, 'update'])
        ->name('delivery-rates.update');

    // Categories
    Route::get('/categories', [CategoryController::class, 'index'])
        ->name('categories.index');
    Route::get('/categories/create', [CategoryController::class, 'create'])
        ->name('categories.create');
    Route::post('/categories', [CategoryController::class, 'store'])
        ->name('categories.store');
    Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])
        ->name('categories.edit');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])
        ->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])
        ->name('categories.destroy');

    // Customers
    Route::resource('customers', CustomerController::class)
        ->except(['show']);

    // Orders
    Route::get('/orders', [OrderController::class, 'index'])
        ->name('orders.index');

    Route::get('/orders/create', [OrderController::class, 'create'])
        ->name('orders.create');

    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])
        ->name('orders.status.update');

    Route::get('/orders/{order}', [OrderController::class, 'show'])
        ->name('orders.show');

    Route::post('/orders', [OrderController::class, 'store'])
        ->name('orders.store');

    // Shipments
    Route::get('/orders/{order}/shipments/create', [ShipmentController::class, 'create'])
        ->name('shipments.create');

    Route::post('/orders/{order}/shipments', [ShipmentController::class, 'store'])
        ->name('shipments.store');

    Route::patch('/shipments/{shipment}/status', [ShipmentController::class, 'updateStatus'])
        ->name('shipments.status.update');
});
