<?php

namespace App\\Http\\Controllers;

use App\\Models\\DeliveryCompany;
use App\\Models\\DeliveryRate;
use Illuminate\\Http\\RedirectResponse;
use Illuminate\\Http\\Request;
use Illuminate\\Validation\\Rule;
use Inertia\\Inertia;
use Inertia\\Response;

class DeliveryRateController extends Controller
{
    public function index(Request $request): Response
    {
        $deliveryRates = DeliveryRate::query()
            ->with('deliveryCompany:id,name')
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('province', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%")
                        ->orWhereHas('deliveryCompany', function ($companyQuery) use ($search) {
                            $companyQuery->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('delivery-rates/index', [
            'deliveryRates' => $deliveryRates,
            'filters' => ['search' => $request->search],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('delivery-rates/create', [
            'deliveryCompanies' => DeliveryCompany::query()
                ->orderBy('name')
                ->get(['id', 'name', 'is_active']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['city' => trim((string) $request->input('city', ''))]);

        $validated = $request->validate([
            'delivery_company_id' => ['required', 'integer', 'exists:delivery_companies,id'],
            'province' => ['required', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'fee' => ['required', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ]);

        $validated['city'] = $validated['city'] ?? '';

        validator($validated, [
            'delivery_company_id' => [
                Rule::unique('delivery_rates', 'delivery_company_id')
                    ->where('province', $validated['province'])
                    ->where('city', $validated['city']),
            ],
        ])->validate();

        DeliveryRate::create($validated);

        return redirect()
            ->route('delivery-rates.index')
            ->with('success', 'Delivery rate created successfully.');
    }

    public function edit(DeliveryRate $deliveryRate): Response
    {
        return Inertia::render('delivery-rates/edit', [
            'deliveryRate' => $deliveryRate,
            'deliveryCompanies' => DeliveryCompany::query()
                ->orderBy('name')
                ->get(['id', 'name', 'is_active']),
        ]);
    }

    public function update(Request $request, DeliveryRate $deliveryRate): RedirectResponse
    {
        $request->merge(['city' => trim((string) $request->input('city', ''))]);

        $validated = $request->validate([
            'delivery_company_id' => ['required', 'integer', 'exists:delivery_companies,id'],
            'province' => ['required', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'fee' => ['required', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ]);

        $validated['city'] = $validated['city'] ?? '';

        validator($validated, [
            'delivery_company_id' => [
                Rule::unique('delivery_rates', 'delivery_company_id')
                    ->where('province', $validated['province'])
                    ->where('city', $validated['city'])
                    ->ignore($deliveryRate->id, 'id'),
            ],
        ])->validate();

        $deliveryRate->update($validated);

        return redirect()
            ->route('delivery-rates.index')
            ->with('success', 'Delivery rate updated successfully.');
    }
}
