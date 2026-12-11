<?php

use App\Models\DeliveryCompany;
use App\Models\DeliveryRate;
use App\Models\User;
beforeEach(function () {
    $this->actingAs(User::factory()->create());
});


test('it creates province-wide and city-specific delivery rates', function () {
    $company = DeliveryCompany::create([
        'name' => 'Test Delivery',
        'is_active' => true,
    ]);

    $provinceRateResponse = $this->post(route('delivery-rates.store'), [
        'delivery_company_id' => $company->id,
        'province' => 'Babil',
        'city' => '',
        'fee' => 5000,
        'is_active' => true,
    ]);

    $provinceRateResponse->assertRedirect(route('delivery-rates.index'));

    $this->assertDatabaseHas('delivery_rates', [
        'delivery_company_id' => $company->id,
        'province' => 'Babil',
        'city' => '',
        'fee' => 5000,
    ]);

    $cityRateResponse = $this->post(route('delivery-rates.store'), [
        'delivery_company_id' => $company->id,
        'province' => 'Babil',
        'city' => 'Hilla',
        'fee' => 4000,
        'is_active' => true,
    ]);

    $cityRateResponse->assertRedirect(route('delivery-rates.index'));

    $this->assertDatabaseHas('delivery_rates', [
        'delivery_company_id' => $company->id,
        'province' => 'Babil',
        'city' => 'Hilla',
        'fee' => 4000,
    ]);
});

test('it rejects duplicate delivery rates for the same company province and city', function () {
    $company = DeliveryCompany::create([
        'name' => 'Test Delivery',
        'is_active' => true,
    ]);

    DeliveryRate::create([
        'delivery_company_id' => $company->id,
        'province' => 'Babil',
        'city' => '',
        'fee' => 5000,
        'is_active' => true,
    ]);

    $response = $this->from(route('delivery-rates.create'))
        ->post(route('delivery-rates.store'), [
            'delivery_company_id' => $company->id,
            'province' => 'Babil',
            'city' => '',
            'fee' => 6000,
            'is_active' => true,
        ]);

    $response->assertRedirect(route('delivery-rates.create'));
    $response->assertSessionHasErrors('delivery_company_id');

    expect(DeliveryRate::query()->count())->toBe(1);
});
