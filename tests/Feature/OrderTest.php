<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\Permission;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\User;
beforeEach(function () {
    $user = User::factory()->create();

    foreach (['orders.create', 'orders.update_status'] as $name) {
        [$module, $action] = explode('.', $name, 2);
        $permission = Permission::firstOrCreate(
            ['name' => $name],
            ['module' => $module, 'action' => $action],
        );

        $user->directPermissions()->attach($permission, ['effect' => 'allow']);
    }

    $this->actingAs($user);
});


test('it creates an order with calculated totals and an initial status history', function () {
    $customer = Customer::create([
        'name' => 'Test Customer',
        'phone' => '07700000000',
        'province' => 'Babil',
        'city' => 'Hilla',
        'address' => 'Test Street',
        'is_active' => true,
    ]);

    $product = Product::create([
        'name' => 'Test Product',
        'sku' => 'TEST-001',
        'selling_price' => 15000,
        'is_active' => true,
    ]);

    $response = $this->post(route('orders.store'), [
        'customer_id' => $customer->id,
        'channel' => 'manual',
        'order_discount_total' => 1000,
        // Legacy client input must not be added to COD under the free-delivery policy.
        'delivery_fee' => 5000,
        'items' => [
            [
                'product_id' => $product->id,
                'quantity' => 2,
                // A forged client price must be ignored in favor of products.selling_price.
                'unit_price' => 99999,
                'discount_amount' => 2000,
            ],
        ],
    ]);

    $response->assertRedirect(route('orders.index'));

    $this->assertDatabaseHas('orders', [
        'customer_id' => $customer->id,
        'status' => 'new',
        'subtotal' => 30000,
        'items_discount_total' => 2000,
        'order_discount_total' => 1000,
        'discount_total' => 3000,
        'delivery_fee' => 0,
        'grand_total' => 27000,
    ]);

    $order = Order::query()->firstOrFail();

    $this->assertDatabaseHas('order_items', [
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_name' => 'Test Product',
        'quantity' => 2,
        'unit_price' => 15000,
        'line_total' => 28000,
    ]);

    $this->assertDatabaseHas('order_status_histories', [
        'order_id' => $order->id,
        'old_status' => null,
        'new_status' => 'new',
    ]);
});

test('it updates an order status and records the transition with its note', function () {
    $order = Order::create([
        'order_number' => 'ORD-TEST-0001',
        'channel' => 'manual',
        'status' => 'new',
        'customer_name' => 'Test Customer',
        'customer_phone' => '07700000000',
        'currency' => 'IQD',
        'subtotal' => 10000,
        'discount_total' => 0,
        'delivery_fee' => 0,
        'grand_total' => 10000,
    ]);

    $response = $this->patch(route('orders.status.update', $order), [
        'status' => 'awaiting_confirmation',
        'notes' => 'Customer contacted',
    ]);

    $response->assertRedirect(route('orders.show', $order));

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => 'awaiting_confirmation',
    ]);

    $this->assertDatabaseHas('order_status_histories', [
        'order_id' => $order->id,
        'old_status' => 'new',
        'new_status' => 'awaiting_confirmation',
        'notes' => 'Customer contacted',
    ]);
});

test('it rejects an order status transition that is not allowed', function () {
    $order = Order::create([
        'order_number' => 'ORD-TEST-0002',
        'channel' => 'manual',
        'status' => 'new',
        'customer_name' => 'Test Customer',
        'customer_phone' => '07700000000',
        'currency' => 'IQD',
        'subtotal' => 10000,
        'discount_total' => 0,
        'delivery_fee' => 0,
        'grand_total' => 10000,
    ]);

    $response = $this->from(route('orders.show', $order))
        ->patch(route('orders.status.update', $order), [
            'status' => 'shipped',
        ]);

    $response->assertRedirect(route('orders.show', $order));
    $response->assertSessionHasErrors('status');

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => 'new',
    ]);

    expect(OrderStatusHistory::where('order_id', $order->id)->count())->toBe(0);
});


test('it prevents manually setting shipment-managed order statuses', function () {
    $order = Order::create([
        'order_number' => 'ORD-TEST-MANAGED-STATUS',
        'channel' => 'manual',
        'status' => 'ready_to_ship',
        'customer_name' => 'Test Customer',
        'customer_phone' => '07700000000',
        'currency' => 'IQD',
        'subtotal' => 10000,
        'discount_total' => 0,
        'delivery_fee' => 0,
        'grand_total' => 10000,
    ]);

    $response = $this->from(route('orders.show', $order))
        ->patch(route('orders.status.update', $order), ['status' => 'shipped']);

    $response->assertRedirect(route('orders.show', $order));
    $response->assertSessionHasErrors('status');

    expect($order->fresh()->status)->toBe('ready_to_ship')
        ->and(OrderStatusHistory::where('order_id', $order->id)->count())->toBe(0);
});
