<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Supplier;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('dashboard', [
            'stats' => [
                'products' => Product::count(),
                'categories' => Category::count(),
                'suppliers' => Supplier::count(),
                'orders' => Order::count(),
                'customers' => Customer::count(),
            ],
        ]);
    }
}
