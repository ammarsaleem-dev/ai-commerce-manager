<?php

namespace App\\Http\\Controllers;

use App\\Models\\DeliveryCompany;
use Illuminate\\Http\\RedirectResponse;
use Illuminate\\Http\\Request;
use Inertia\\Inertia;
use Inertia\\Response;

class DeliveryCompanyController extends Controller
{
    public function index(Request $request): Response
    {
        $deliveryCompanies = DeliveryCompany::query()
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('contact_person', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('delivery-companies/index', [
            'deliveryCompanies' => $deliveryCompanies,
            'filters' => [
                'search' => $request->search,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('delivery-companies/create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ]);

        DeliveryCompany::create($validated);

        return redirect()
            ->route('delivery-companies.index')
            ->with('success', 'Delivery company created successfully.');
    }

    public function edit(DeliveryCompany $deliveryCompany): Response
    {
        return Inertia::render('delivery-companies/edit', [
            'deliveryCompany' => $deliveryCompany,
        ]);
    }

    public function update(Request $request, DeliveryCompany $deliveryCompany): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ]);

        $deliveryCompany->update($validated);

        return redirect()
            ->route('delivery-companies.index')
            ->with('success', 'Delivery company updated successfully.');
    }
}
