<?php

namespace App\Http\Controllers;

use App\Models\DeliveryCompany;
use App\Models\DeliveryRate;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Shipment;
use App\Models\ShipmentAttempt;
use App\Models\ShipmentStatusHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ShipmentController extends Controller
{
    private const STATUS_TRANSITIONS = [
        'pending' => ['picked_up', 'cancelled'],
        'picked_up' => ['in_transit', 'delivery_failed', 'returned'],
        'in_transit' => ['out_for_delivery', 'delivery_failed', 'returned'],
        'out_for_delivery' => ['delivered', 'delivery_failed', 'returned'],
        'delivery_failed' => ['out_for_delivery', 'returned', 'cancelled'],
        'delivered' => [],
        'returned' => [],
        'cancelled' => [],
    ];

    public function index(Request $request): Response
    {
        $search = $request->input('search');

        $shipments = Shipment::query()
            ->with([
                'order:id,order_number',
                'deliveryCompany:id,name',
            ])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('tracking_number', 'like', "%{$search}%")
                        ->orWhere('recipient_name', 'like', "%{$search}%")
                        ->orWhere('recipient_phone', 'like', "%{$search}%")
                        ->orWhereHas('order', fn ($orderQuery) => $orderQuery
                            ->where('order_number', 'like', "%{$search}%"))
                        ->orWhereHas('deliveryCompany', fn ($companyQuery) => $companyQuery
                            ->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('shipments/index', [
            'shipments' => $shipments,
            'filters' => ['search' => $search],
        ]);
    }

    public function create(Order $order): Response
    {
        $deliveryCompanies = DeliveryCompany::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $deliveryRates = DeliveryRate::query()
            ->where('is_active', true)
            ->where('province', $order->province)
            ->whereIn('city', array_values(array_unique([$order->city ?? '', ''])))
            ->get(['id', 'delivery_company_id', 'province', 'city', 'fee']);

        return Inertia::render('shipments/create', [
            'order' => $order,
            'deliveryCompanies' => $deliveryCompanies,
            'deliveryRates' => $deliveryRates,
        ]);
    }

    public function store(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'delivery_company_id' => [
                'required',
                'integer',
                Rule::exists('delivery_companies', 'id')->where('is_active', true),
            ],
            'tracking_number' => ['nullable', 'string', 'max:255'],
            'cod_amount' => ['nullable', 'numeric', 'min:0'],
            'shipping_fee' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $shipment = DB::transaction(function () use ($validated, $order) {
            $lockedOrder = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            if ($lockedOrder->status !== 'ready_to_ship') {
                throw ValidationException::withMessages([
                    'order' => 'لا يمكن إنشاء شحنة إلا للطلب الذي وصل إلى حالة جاهز للشحن.',
                ]);
            }

            $hasActiveShipment = $lockedOrder->shipments()
                ->whereNotIn('status', ['delivered', 'returned', 'cancelled'])
                ->exists();

            if ($hasActiveShipment) {
                throw ValidationException::withMessages([
                    'order' => 'يوجد طلب توصيل نشط لهذا الطلب. ألغِ الشحنة الحالية أولاً قبل إنشاء شحنة جديدة.',
                ]);
            }

            $company = DeliveryCompany::query()
                ->where('is_active', true)
                ->findOrFail($validated['delivery_company_id']);

            $rate = null;

            if ($lockedOrder->province) {
                $rates = DeliveryRate::query()
                    ->where('delivery_company_id', $company->id)
                    ->where('province', $lockedOrder->province)
                    ->where('is_active', true);

                if ($lockedOrder->city) {
                    $rate = (clone $rates)
                        ->where('city', $lockedOrder->city)
                        ->first();
                }

                if (! $rate) {
                    $rate = (clone $rates)
                        ->where('city', '')
                        ->first();
                }
            }

            if (! $rate && ! isset($validated['shipping_fee'])) {
                throw ValidationException::withMessages([
                    'shipping_fee' => 'لا يوجد سعر توصيل مسجل لهذه المنطقة. أدخل أجرة الشحن يدوياً.',
                ]);
            }

            $shipment = Shipment::create([
                'order_id' => $lockedOrder->id,
                'delivery_company_id' => $company->id,
                'delivery_rate_id' => $rate?->id,
                'tracking_number' => $validated['tracking_number'] ?? null,
                'status' => 'pending',
                'recipient_name' => $lockedOrder->customer_name,
                'recipient_phone' => $lockedOrder->customer_phone,
                'recipient_alternate_phone' => $lockedOrder->customer_alternate_phone,
                'province' => $lockedOrder->province,
                'city' => $lockedOrder->city,
                'address' => $lockedOrder->address,
                'cod_amount' => $validated['cod_amount'] ?? $lockedOrder->grand_total,
                'shipping_fee' => $rate?->fee ?? $validated['shipping_fee'],
                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            ShipmentStatusHistory::create([
                'shipment_id' => $shipment->id,
                'from_status' => null,
                'to_status' => 'pending',
                'notes' => 'تم إنشاء الشحنة.',
                'changed_by' => auth()->id(),
            ]);

            return $shipment;
        });

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Shipment created successfully.');
    }

    public function updateStatus(Request $request, Shipment $shipment): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(self::STATUS_TRANSITIONS))],
            'notes' => ['nullable', 'string', 'max:2000'],
            'failure_reason' => ['required_if:status,delivery_failed', 'nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($shipment, $validated) {
            // Lock the order first to keep lock ordering consistent with shipment creation.
            $lockedOrder = Order::query()
                ->lockForUpdate()
                ->findOrFail($shipment->order_id);

            $lockedShipment = Shipment::query()
                ->lockForUpdate()
                ->findOrFail($shipment->id);

            $allowedTransitions = self::STATUS_TRANSITIONS[$lockedShipment->status] ?? [];

            if (! in_array($validated['status'], $allowedTransitions, true)) {
                throw ValidationException::withMessages([
                    'status' => 'انتقال حالة الشحنة غير مسموح من الحالة الحالية.',
                ]);
            }

            $previousStatus = $lockedShipment->status;

            $lockedShipment->update([
                'status' => $validated['status'],
            ]);

            ShipmentStatusHistory::create([
                'shipment_id' => $lockedShipment->id,
                'from_status' => $previousStatus,
                'to_status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
                'changed_by' => auth()->id(),
            ]);

            if ($validated['status'] === 'delivery_failed') {
                $attemptNumber = ((int) $lockedShipment->attempts()->max('attempt_number')) + 1;

                ShipmentAttempt::create([
                    'shipment_id' => $lockedShipment->id,
                    'attempt_number' => $attemptNumber,
                    'attempted_at' => now(),
                    'result' => 'failed',
                    'failure_reason' => $validated['failure_reason'],
                    'notes' => $validated['notes'] ?? null,
                    'created_by' => auth()->id(),
                ]);
            }

            $orderStatus = match ($validated['status']) {
                'picked_up' => 'shipped',
                'delivered' => 'completed',
                'returned' => 'returned',
                default => null,
            };

            if ($orderStatus !== null) {
                $expectedOrderStatus = match ($orderStatus) {
                    'shipped' => 'ready_to_ship',
                    'completed', 'returned' => 'shipped',
                };

                if ($lockedOrder->status !== $expectedOrderStatus) {
                    throw ValidationException::withMessages([
                        'status' => 'لا تتوافق حالة الطلب الحالية مع تحديث حالة الشحنة.',
                    ]);
                }

                $previousOrderStatus = $lockedOrder->status;
                $lockedOrder->update(['status' => $orderStatus]);

                OrderStatusHistory::create([
                    'order_id' => $lockedOrder->id,
                    'old_status' => $previousOrderStatus,
                    'new_status' => $orderStatus,
                    'notes' => $validated['notes'] ?? 'تم تحديث حالة الطلب تلقائياً وفقاً لحالة الشحنة.',
                    'changed_by' => auth()->id(),
                ]);
            }
        });

        return redirect()
            ->route('orders.show', $shipment->order_id)
            ->with('success', 'Shipment status updated successfully.');
    }
}
