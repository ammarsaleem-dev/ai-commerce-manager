<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(): Response
    {
        $products = Product::query()
            ->withCount('suppliers')
            ->withMin([
                'suppliers as lowest_purchase_price' => function ($query) {
                    $query->where('product_supplier.is_available', true);
                },
            ], 'product_supplier.purchase_price')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('products/index', [
            'products' => $products,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('products/create', [
            'suppliers' => Supplier::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:255', 'unique:products,sku'],
            'barcode' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'unit' => ['required', 'string', 'max:50'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['required', 'boolean'],

            'suppliers' => ['nullable', 'array'],
            'suppliers.*.id' => ['required', 'integer', 'exists:suppliers,id'],
            'suppliers.*.purchase_price' => ['required', 'numeric', 'min:0'],
            'suppliers.*.supplier_sku' => ['nullable', 'string', 'max:255'],
            'suppliers.*.min_order_quantity' => ['required', 'integer', 'min:1'],
            'suppliers.*.is_available' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($validated) {
            $product = Product::create([
                'name' => $validated['name'],
                'sku' => $validated['sku'],
                'barcode' => $validated['barcode'] ?? null,
                'description' => $validated['description'] ?? null,
                'unit' => $validated['unit'],
                'selling_price' => $validated['selling_price'],
                'is_active' => $validated['is_active'],
            ]);

            $supplierData = [];

            foreach ($validated['suppliers'] ?? [] as $supplier) {
                $supplierData[$supplier['id']] = [
                    'purchase_price' => $supplier['purchase_price'],
                    'supplier_sku' => $supplier['supplier_sku'] ?? null,
                    'min_order_quantity' => $supplier['min_order_quantity'],
                    'is_available' => $supplier['is_available'],
                ];
            }

            $product->suppliers()->sync($supplierData);
        });

        return redirect()
            ->route('products.index')
            ->with('success', 'Product created successfully.');
    }

    public function edit(Product $product): Response
    {
        $product->load('suppliers');

        return Inertia::render('products/edit', [
            'product' => $product,
            'suppliers' => Supplier::query()
                ->where('is_active', true)
                ->orWhereHas('products', function ($query) use ($product) {
                    $query->where('products.id', $product->id);
                })
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => [
                'required',
                'string',
                'max:255',
                Rule::unique('products', 'sku')->ignore($product->id),
            ],
            'barcode' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'unit' => ['required', 'string', 'max:50'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['required', 'boolean'],

            'suppliers' => ['nullable', 'array'],
            'suppliers.*.id' => [
                'required',
                'integer',
                'distinct',
                'exists:suppliers,id',
            ],
            'suppliers.*.purchase_price' => ['required', 'numeric', 'min:0'],
            'suppliers.*.supplier_sku' => ['nullable', 'string', 'max:255'],
            'suppliers.*.min_order_quantity' => ['required', 'integer', 'min:1'],
            'suppliers.*.is_available' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $product) {
            $product->update([
                'name' => $validated['name'],
                'sku' => $validated['sku'],
                'barcode' => $validated['barcode'] ?? null,
                'description' => $validated['description'] ?? null,
                'unit' => $validated['unit'],
                'selling_price' => $validated['selling_price'],
                'is_active' => $validated['is_active'],
            ]);

            $supplierData = [];

            foreach ($validated['suppliers'] ?? [] as $supplier) {
                $supplierData[$supplier['id']] = [
                    'purchase_price' => $supplier['purchase_price'],
                    'supplier_sku' => $supplier['supplier_sku'] ?? null,
                    'min_order_quantity' => $supplier['min_order_quantity'],
                    'is_available' => $supplier['is_available'],
                ];
            }

            $product->suppliers()->sync($supplierData);
        });

        return redirect()
            ->route('products.index')
            ->with('success', 'Product updated successfully.');
    }
}
