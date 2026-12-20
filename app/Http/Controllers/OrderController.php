<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class OrderController extends Controller
{
    private const STATUS_TRANSITIONS = [
        'new' => ['awaiting_confirmation', 'confirmed', 'cancelled'],
        'awaiting_confirmation' => ['confirmed', 'cancelled'],
        'confirmed' => ['preparing', 'cancelled'],
        'preparing' => ['ready_to_ship', 'cancelled'],
        'ready_to_ship' => ['cancelled'],
        'shipped' => [],
        'completed' => [],
        'cancelled' => [],
        'returned' => [],
    ];
    public function index(Request $request)
    {
        $search = $request->input('search');

        $orders = Order::query()
            ->withCount('items')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('order_number', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_phone', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('orders/index', [
            'orders' => $orders,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function show(Order $order)
    {
        $order->load([
            'items',
            'statusHistories' => fn ($query) => $query->with('changedBy')->orderBy('created_at'),
            'shipments.deliveryCompany',
            'shipments.statusHistories' => fn ($query) => $query->orderBy('created_at'),
            'shipments.attempts' => fn ($query) => $query->with('creator')->orderBy('attempt_number'),
        ]);

        return Inertia::render('orders/show', [
            'order' => $order,
        ]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($order, $validated) {
            $lockedOrder = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            $allowedStatuses = self::STATUS_TRANSITIONS[$lockedOrder->status] ?? [];

            if (in_array($validated['status'], ['shipped', 'completed', 'returned'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'يتم تحديث هذه الحالة تلقائياً بناءً على حالة الشحنة، ولا يمكن تعديلها يدوياً.',
                ]);
            }

            if (! in_array($validated['status'], $allowedStatuses, true)) {
                throw ValidationException::withMessages([
                    'status' => 'لا يمكن الانتقال من حالة الطلب الحالية إلى الحالة المحددة.',
                ]);
            }

            if ($validated['status'] === 'cancelled') {
                $hasActiveShipment = $lockedOrder->shipments()
                    ->whereNotIn('status', ['delivered', 'returned', 'cancelled'])
                    ->exists();

                if ($hasActiveShipment) {
                    throw ValidationException::withMessages([
                        'status' => 'يجب إلغاء الشحنة النشطة أولاً قبل إلغاء الطلب.',
                    ]);
                }
            }

            $oldStatus = $lockedOrder->status;
            $lockedOrder->update([
                'status' => $validated['status'],
            ]);

            OrderStatusHistory::create([
                'order_id' => $lockedOrder->id,
                'old_status' => $oldStatus,
                'new_status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
                'changed_by' => auth()->id(),
            ]);
        });

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Order status updated successfully');
    }

    public function create()
    {
        $customers = Customer::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'phone',
                'alternate_phone',
                'province',
                'city',
                'address',
            ]);

        $products = Product::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'sku',
                'selling_price',
            ]);

        return Inertia::render('orders/create', [
            'customers' => $customers,
            'products' => $products,
        ]);
    }

    /**
     * إنشاء طلب جديد
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],

            'customer_name' => ['required_without:customer_id', 'nullable', 'string', 'max:255'],
            'customer_phone' => ['required_without:customer_id', 'nullable', 'string', 'max:50'],
            'customer_alternate_phone' => ['nullable', 'string', 'max:50'],

            'province' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string'],

            'channel' => ['nullable', 'in:manual,whatsapp,instagram,store'],
            'notes' => ['nullable', 'string'],

            'order_discount_total' => ['nullable', 'numeric', 'min:0'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $customer = null;

        if (! empty($validated['customer_id'])) {
            $customer = Customer::findOrFail($validated['customer_id']);
        }

        return DB::transaction(function () use ($validated, $customer) {

            $subtotal = 0;
            $itemsDiscount = 0;
            $orderItems = [];

            foreach ($validated['items'] as $item) {
                $product = Product::query()
                    ->whereKey($item['product_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $quantity = (float) $item['quantity'];
                // Always use the current database price; never trust the client value.
                $unitPrice = (float) $product->selling_price;
                $discount = (float) ($item['discount_amount'] ?? 0);

                $grossTotal = $quantity * $unitPrice;

                if ($discount > $grossTotal) {
                    throw ValidationException::withMessages([
                        'items' => "خصم المنتج {$product->name} لا يمكن أن يتجاوز إجمالي سعره.",
                    ]);
                }

                $lineTotal = $grossTotal - $discount;

                $subtotal += $grossTotal;
                $itemsDiscount += $discount;

                $orderItems[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'discount_amount' => $discount,
                    'line_total' => $lineTotal,
                ];
            }

            $orderDiscount = (float) ($validated['order_discount_total'] ?? 0);

            $totalDiscount = $itemsDiscount + $orderDiscount;

            if ($totalDiscount > $subtotal) {
                throw ValidationException::withMessages([
                    'order_discount_total' => 'إجمالي الخصومات لا يمكن أن يتجاوز مجموع أسعار المنتجات.',
                ]);
            }

            // Delivery is included in product pricing; courier cost is recorded on the shipment.
            $grandTotal = $subtotal - $totalDiscount;

            // إنشاء رقم طلب فريد
            do {
                $orderNumber = 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
            } while (Order::where('order_number', $orderNumber)->exists());
            // إنشاء عميل جديد إذا لم يتم اختيار عميل موجود
            if (! $customer) {
                $customer = Customer::create([
                    'name' => $validated['customer_name'],
                    'phone' => $validated['customer_phone'],
                    'alternate_phone' => $validated['customer_alternate_phone'] ?? null,
                    'province' => $validated['province'] ?? null,
                    'city' => $validated['city'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'is_active' => true,
                ]);
            }
            // إنشاء الطلب
            $order = Order::create([
                'order_number' => $orderNumber,

                'customer_id' => $customer?->id,

                'channel' => $validated['channel'] ?? 'manual',
                'status' => 'new',

                'customer_name' => $customer?->name ?? $validated['customer_name'],
                'customer_phone' => $customer?->phone ?? $validated['customer_phone'],
                'customer_alternate_phone' => $validated['customer_alternate_phone'] ?? $customer?->alternate_phone,

                'province' => $validated['province'] ?? $customer?->province,
                'city' => $validated['city'] ?? $customer?->city,
                'address' => $validated['address'] ?? $customer?->address,

                'currency' => 'IQD',

                'subtotal' => $subtotal,
                'items_discount_total' => $itemsDiscount,
                'order_discount_total' => $orderDiscount,
                // Kept as the combined total for legacy compatibility.
                'discount_total' => $totalDiscount,
                // Retained for legacy records; new orders do not charge delivery separately.
                'delivery_fee' => 0,
                'grand_total' => $grandTotal,

                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            // حفظ تفاصيل المنتجات
            foreach ($orderItems as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product']->id,
                    'product_name' => $item['product']->name,
                    'product_sku' => $item['product']->sku,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount_amount' => $item['discount_amount'],
                    'line_total' => $item['line_total'],
                ]);
            }

            // تسجيل الحالة الأولية
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'old_status' => null,
                'new_status' => 'new',
                'notes' => 'تم إنشاء الطلب.',
                'changed_by' => auth()->id(),
            ]);

            return redirect()->route('orders.index')->with('success', 'Order created successfully');
        });
    }
}
