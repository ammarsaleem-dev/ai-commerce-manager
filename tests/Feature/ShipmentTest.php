<?php

use App\Models\DeliveryCompany;
use App\Models\DeliveryRate;
use App\Models\Order;
use App\Models\Permission;
use App\Models\Shipment;
use App\Models\ShipmentAttempt;
use App\Models\ShipmentStatusHistory;
use App\Models\User;
beforeEach(function () {
    $user = User::factory()->create();

    foreach (['shipments.create', 'shipments.update_status', 'orders.update_status'] as $name) {
        [$module, $action] = explode('.', $name, 2);
        $permission = Permission::firstOrCreate(
            ['name' => $name],
            ['module' => $module, 'action' => $action],
        );

        $user->directPermissions()->attach($permission, ['effect' => 'allow']);
    }

    $this->actingAs($user);
});


function makeShipmentTestOrder(): Order
{
    return Order::create([
        'order_number' => 'ORD-SHIP-'.strtoupper(uniqid()),
        'channel' => 'manual',
        'status' => 'ready_to_ship',
        'customer_name' => 'Test Recipient',
        'customer_phone' => '07700000000',
        'customer_alternate_phone' => '07800000000',
        'province' => 'Babil',
        'city' => 'Hilla',
        'address' => 'Test Street',
        'currency' => 'IQD',
        'subtotal' => 30000,
        'discount_total' => 0,
        'delivery_fee' => 5000,
        'grand_total' => 35000,
    ]);
}

test('it creates a shipment using the city rate and order snapshots', function () {
    $company = DeliveryCompany::create([
        'name' => 'Test Delivery',
        'is_active' => true,
    ]);

    DeliveryRate::create([
        'delivery_company_id' => $company->id,
        'province' => 'Babil',
        'city' => '',
        'fee' => 6000,
        'is_active' => true,
    ]);

    $cityRate = DeliveryRate::create([
        'delivery_company_id' => $company->id,
        'province' => 'Babil',
        'city' => 'Hilla',
        'fee' => 4000,
        'is_active' => true,
    ]);

    $order = makeShipmentTestOrder();

    $response = $this->post(route('shipments.store', $order), [
        'delivery_company_id' => $company->id,
        'tracking_number' => 'TRK-001',
    ]);

    $response->assertRedirect(route('orders.show', $order));

    $shipment = Shipment::query()->firstOrFail();

    expect($shipment->delivery_rate_id)->toBe($cityRate->id)
        ->and((float) $shipment->shipping_fee)->toBe(4000.0)
        ->and((float) $shipment->cod_amount)->toBe(35000.0)
        ->and($shipment->recipient_name)->toBe('Test Recipient')
        ->and($shipment->province)->toBe('Babil')
        ->and($shipment->city)->toBe('Hilla')
        ->and($shipment->status)->toBe('pending');

    $this->assertDatabaseHas('shipment_status_histories', [
        'shipment_id' => $shipment->id,
        'from_status' => null,
        'to_status' => 'pending',
    ]);
});

test('it falls back to province rate when city rate is unavailable', function () {
    $company = DeliveryCompany::create([
        'name' => 'Province Delivery',
        'is_active' => true,
    ]);

    $provinceRate = DeliveryRate::create([
        'delivery_company_id' => $company->id,
        'province' => 'Babil',
        'city' => '',
        'fee' => 5500,
        'is_active' => true,
    ]);

    $order = makeShipmentTestOrder();

    $this->post(route('shipments.store', $order), [
        'delivery_company_id' => $company->id,
    ])->assertRedirect(route('orders.show', $order));

    $shipment = Shipment::query()->firstOrFail();

    expect($shipment->delivery_rate_id)->toBe($provinceRate->id)
        ->and((float) $shipment->shipping_fee)->toBe(5500.0);
});

test('it requires a manual shipping fee when no active rate exists', function () {
    $company = DeliveryCompany::create([
        'name' => 'No Rate Delivery',
        'is_active' => true,
    ]);

    $order = makeShipmentTestOrder();

    $response = $this->from(route('orders.show', $order))
        ->post(route('shipments.store', $order), [
            'delivery_company_id' => $company->id,
        ]);

    $response->assertRedirect(route('orders.show', $order));
    $response->assertSessionHasErrors('shipping_fee');

    expect(Shipment::query()->count())->toBe(0);
});

test('it rejects inactive delivery companies', function () {
    $company = DeliveryCompany::create([
        'name' => 'Inactive Delivery',
        'is_active' => false,
    ]);

    $order = makeShipmentTestOrder();

    $response = $this->from(route('orders.show', $order))
        ->post(route('shipments.store', $order), [
            'delivery_company_id' => $company->id,
            'shipping_fee' => 5000,
        ]);

    $response->assertRedirect(route('orders.show', $order));
    $response->assertSessionHasErrors('delivery_company_id');

    expect(ShipmentStatusHistory::query()->count())->toBe(0);
});


test('it prevents creating a second active shipment for the same order', function () {
    $company = DeliveryCompany::create([
        'name' => 'Duplicate Shipment Delivery',
        'is_active' => true,
    ]);

    $order = makeShipmentTestOrder();

    $this->post(route('shipments.store', $order), [
        'delivery_company_id' => $company->id,
        'shipping_fee' => 3000,
    ])->assertRedirect(route('orders.show', $order));

    $response = $this->from(route('orders.show', $order))
        ->post(route('shipments.store', $order), [
            'delivery_company_id' => $company->id,
            'shipping_fee' => 3000,
        ]);

    $response->assertRedirect(route('orders.show', $order));
    $response->assertSessionHasErrors('order');

    expect(Shipment::query()->where('order_id', $order->id)->count())->toBe(1)
        ->and(ShipmentStatusHistory::query()->count())->toBe(1);
});

test('it prevents cancelling an order while its shipment is active', function () {
    $company = DeliveryCompany::create([
        'name' => 'Active Shipment Cancellation Delivery',
        'is_active' => true,
    ]);

    $order = makeShipmentTestOrder();

    $this->post(route('shipments.store', $order), [
        'delivery_company_id' => $company->id,
        'shipping_fee' => 3000,
    ])->assertRedirect(route('orders.show', $order));

    $shipment = Shipment::query()->where('order_id', $order->id)->firstOrFail();

    $response = $this->from(route('orders.show', $order))
        ->patch(route('orders.status.update', $order), [
            'status' => 'cancelled',
        ]);

    $response->assertRedirect(route('orders.show', $order));
    $response->assertSessionHasErrors('status');

    expect($order->fresh()->status)->toBe('ready_to_ship')
        ->and($shipment->fresh()->status)->toBe('pending')
        ->and($order->statusHistories()->count())->toBe(0);
});

test('it updates a shipment status and records its history', function () {
    $company = DeliveryCompany::create([
        'name' => 'Status Test Delivery',
        'is_active' => true,
    ]);

    $order = makeShipmentTestOrder();

    $this->post(route('shipments.store', $order), [
        'delivery_company_id' => $company->id,
        'shipping_fee' => 3000,
    ])->assertRedirect(route('orders.show', $order));

    $shipment = Shipment::query()->firstOrFail();

    $this->patch(route('shipments.status.update', $shipment), [
        'status' => 'picked_up',
        'notes' => 'استلمت شركة التوصيل الشحنة.',
    ])->assertRedirect(route('orders.show', $order));

    expect($shipment->fresh()->status)->toBe('picked_up');

    $this->assertDatabaseHas('shipment_status_histories', [
        'shipment_id' => $shipment->id,
        'from_status' => 'pending',
        'to_status' => 'picked_up',
        'notes' => 'استلمت شركة التوصيل الشحنة.',
    ]);
});

test('it records each failed delivery attempt with a sequential number and reason', function () {
    $company = DeliveryCompany::create([
        'name' => 'Failed Attempt Delivery',
        'is_active' => true,
    ]);

    $order = makeShipmentTestOrder();

    $this->post(route('shipments.store', $order), [
        'delivery_company_id' => $company->id,
        'shipping_fee' => 3000,
    ])->assertRedirect(route('orders.show', $order));

    $shipment = Shipment::query()->firstOrFail();

    $this->patch(route('shipments.status.update', $shipment), [
        'status' => 'picked_up',
    ])->assertRedirect(route('orders.show', $order));

    $this->patch(route('shipments.status.update', $shipment), [
        'status' => 'delivery_failed',
        'failure_reason' => 'الزبون لم يكن متواجداً.',
        'notes' => 'تم الاتصال بالزبون دون إجابة.',
    ])->assertRedirect(route('orders.show', $order));

    $this->patch(route('shipments.status.update', $shipment), [
        'status' => 'out_for_delivery',
    ])->assertRedirect(route('orders.show', $order));

    $this->patch(route('shipments.status.update', $shipment), [
        'status' => 'delivery_failed',
        'failure_reason' => 'تعذر الوصول إلى العنوان.',
    ])->assertRedirect(route('orders.show', $order));

    expect(ShipmentAttempt::query()->where('shipment_id', $shipment->id)->count())->toBe(2);

    $this->assertDatabaseHas('shipment_attempts', [
        'shipment_id' => $shipment->id,
        'attempt_number' => 1,
        'result' => 'failed',
        'failure_reason' => 'الزبون لم يكن متواجداً.',
        'notes' => 'تم الاتصال بالزبون دون إجابة.',
    ]);

    $this->assertDatabaseHas('shipment_attempts', [
        'shipment_id' => $shipment->id,
        'attempt_number' => 2,
        'result' => 'failed',
        'failure_reason' => 'تعذر الوصول إلى العنوان.',
    ]);
});

test('it requires a reason when a delivery attempt fails', function () {
    $company = DeliveryCompany::create([
        'name' => 'Missing Failure Reason Delivery',
        'is_active' => true,
    ]);

    $order = makeShipmentTestOrder();

    $this->post(route('shipments.store', $order), [
        'delivery_company_id' => $company->id,
        'shipping_fee' => 3000,
    ]);

    $shipment = Shipment::query()->firstOrFail();

    $this->patch(route('shipments.status.update', $shipment), ['status' => 'picked_up']);

    $response = $this->from(route('orders.show', $order))
        ->patch(route('shipments.status.update', $shipment), [
            'status' => 'delivery_failed',
        ]);

    $response->assertRedirect(route('orders.show', $order));
    $response->assertSessionHasErrors('failure_reason');

    expect($shipment->fresh()->status)->toBe('picked_up')
        ->and(ShipmentAttempt::query()->count())->toBe(0);
});

test('it rejects a shipment status transition that is not allowed', function () {
    $company = DeliveryCompany::create([
        'name' => 'Invalid Transition Delivery',
        'is_active' => true,
    ]);

    $order = makeShipmentTestOrder();

    $this->post(route('shipments.store', $order), [
        'delivery_company_id' => $company->id,
        'shipping_fee' => 3000,
    ]);

    $shipment = Shipment::query()->firstOrFail();

    $response = $this->from(route('orders.show', $order))
        ->patch(route('shipments.status.update', $shipment), [
            'status' => 'delivered',
        ]);

    $response->assertRedirect(route('orders.show', $order));
    $response->assertSessionHasErrors('status');

    expect($shipment->fresh()->status)->toBe('pending')
        ->and($shipment->statusHistories()->count())->toBe(1);
});

test('it does not allow changing a terminal shipment status', function () {
    $company = DeliveryCompany::create([
        'name' => 'Terminal Status Delivery',
        'is_active' => true,
    ]);

    $order = makeShipmentTestOrder();

    $this->post(route('shipments.store', $order), [
        'delivery_company_id' => $company->id,
        'shipping_fee' => 3000,
    ]);

    $shipment = Shipment::query()->firstOrFail();
    $shipment->update(['status' => 'delivered']);

    $response = $this->from(route('orders.show', $order))
        ->patch(route('shipments.status.update', $shipment), [
            'status' => 'out_for_delivery',
        ]);

    $response->assertRedirect(route('orders.show', $order));
    $response->assertSessionHasErrors('status');

    expect($shipment->fresh()->status)->toBe('delivered')
        ->and($shipment->statusHistories()->count())->toBe(1);
});

test('it rejects shipment creation when the order is not ready to ship', function () {
    $company = DeliveryCompany::create([
        'name' => 'Premature Shipment Delivery',
        'is_active' => true,
    ]);

    $order = makeShipmentTestOrder();
    $order->update(['status' => 'new']);

    $response = $this->from(route('orders.show', $order))
        ->post(route('shipments.store', $order), [
            'delivery_company_id' => $company->id,
            'shipping_fee' => 3000,
        ]);

    $response->assertRedirect(route('orders.show', $order));
    $response->assertSessionHasErrors('order');

    expect(Shipment::query()->count())->toBe(0)
        ->and(ShipmentStatusHistory::query()->count())->toBe(0);
});


test('shipment pickup and delivery automatically synchronize the order status', function () {
    $company = DeliveryCompany::create([
        'name' => 'Order Sync Delivery',
        'is_active' => true,
    ]);

    $order = makeShipmentTestOrder();

    $this->post(route('shipments.store', $order), [
        'delivery_company_id' => $company->id,
        'shipping_fee' => 3000,
    ])->assertRedirect(route('orders.show', $order));

    $shipment = Shipment::query()->firstOrFail();

    $this->patch(route('shipments.status.update', $shipment), [
        'status' => 'picked_up',
    ])->assertRedirect(route('orders.show', $order));

    expect($order->fresh()->status)->toBe('shipped');

    $this->patch(route('shipments.status.update', $shipment), ['status' => 'in_transit']);
    $this->patch(route('shipments.status.update', $shipment), ['status' => 'out_for_delivery']);
    $this->patch(route('shipments.status.update', $shipment), ['status' => 'delivered'])
        ->assertRedirect(route('orders.show', $order));

    expect($order->fresh()->status)->toBe('completed');

    $this->assertDatabaseHas('order_status_histories', [
        'order_id' => $order->id,
        'old_status' => 'ready_to_ship',
        'new_status' => 'shipped',
    ]);

    $this->assertDatabaseHas('order_status_histories', [
        'order_id' => $order->id,
        'old_status' => 'shipped',
        'new_status' => 'completed',
    ]);
});

test('shipment return automatically marks the order as returned', function () {
    $company = DeliveryCompany::create([
        'name' => 'Return Sync Delivery',
        'is_active' => true,
    ]);

    $order = makeShipmentTestOrder();

    $this->post(route('shipments.store', $order), [
        'delivery_company_id' => $company->id,
        'shipping_fee' => 3000,
    ]);

    $shipment = Shipment::query()->firstOrFail();

    $this->patch(route('shipments.status.update', $shipment), ['status' => 'picked_up']);
    $this->patch(route('shipments.status.update', $shipment), ['status' => 'in_transit']);
    $this->patch(route('shipments.status.update', $shipment), ['status' => 'returned'])
        ->assertRedirect(route('orders.show', $order));

    expect($order->fresh()->status)->toBe('returned');

    $this->assertDatabaseHas('order_status_histories', [
        'order_id' => $order->id,
        'old_status' => 'shipped',
        'new_status' => 'returned',
    ]);
});
