import { Head, Link, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../../layouts/app-layout';
import { useTranslation } from '../../hooks/use-translation';

interface OrderItem {
    id: number;
    product_name: string;
    product_sku: string | null;
    quantity: string;
    unit_price: string;
    discount_amount: string;
    line_total: string;
}

interface StatusHistory {
    id: number;
    old_status: string | null;
    new_status: string;
    notes: string | null;
    created_at: string;
    changed_by?: { name: string } | null;
}

interface ShipmentHistory {
    id: number;
    from_status: string | null;
    to_status: string;
    notes: string | null;
    created_at: string;
}

interface ShipmentAttempt {
    id: number;
    attempt_number: number;
    attempted_at: string;
    result: string;
    failure_reason: string | null;
    notes: string | null;
    creator?: { name: string } | null;
}

interface Shipment {
    id: number;
    tracking_number: string | null;
    status: string;
    cod_amount: string;
    shipping_fee: string;
    created_at: string;
    delivery_company: { name: string } | null;
    status_histories: ShipmentHistory[];
    attempts: ShipmentAttempt[];
}

interface Order {
    id: number;
    order_number: string;
    customer_name: string;
    customer_phone: string;
    customer_alternate_phone: string | null;
    province: string | null;
    city: string | null;
    address: string | null;
    channel: string;
    status: string;
    subtotal: string;
    items_discount_total: string;
    order_discount_total: string;
    discount_total: string;
    delivery_fee: string;
    grand_total: string;
    notes: string | null;
    created_at: string;
    items: OrderItem[];
    status_histories: StatusHistory[];
    shipments: Shipment[];
}

const shipmentNextStatuses: Record<string, string[]> = {
    pending: ['picked_up', 'cancelled'],
    picked_up: ['in_transit', 'delivery_failed', 'returned'],
    in_transit: ['out_for_delivery', 'delivery_failed', 'returned'],
    out_for_delivery: ['delivered', 'delivery_failed', 'returned'],
    delivery_failed: ['out_for_delivery', 'returned', 'cancelled'],
    delivered: [],
    returned: [],
    cancelled: [],
};

function ShipmentStatusEditor({ shipment, canUpdate }: { shipment: Shipment; canUpdate: boolean }) {
    const { t } = useTranslation();
    const availableStatuses = shipmentNextStatuses[shipment.status] ?? [];

    const statusForm = useForm({
        status: availableStatuses[0] ?? '',
        notes: '',
        failure_reason: '',
    });

    const submitStatus = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        statusForm.patch(`/shipments/${shipment.id}/status`, {
            preserveScroll: true,
            onSuccess: () => statusForm.reset('notes', 'failure_reason'),
        });
    };

    const labels: Record<string, string> = {
        pending: 'Pending Pickup',
        picked_up: 'Picked Up',
        in_transit: 'In Transit',
        out_for_delivery: 'Out for Delivery',
        delivery_failed: 'Delivery Failed',
        delivered: 'Delivered',
        returned: 'Shipment Returned',
        cancelled: 'Shipment Cancelled',
    };

    if (!canUpdate) return null;

    if (availableStatuses.length === 0) {
        return (
            <p className="mt-4 rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-500 dark:bg-gray-950 dark:text-gray-400">
                {t('No further status changes allowed')}
            </p>
        );
    }

    return (
        <form onSubmit={submitStatus} className="mt-4 space-y-3 border-t border-gray-100 pt-4 dark:border-gray-700">
            <h3 className="text-sm font-semibold text-gray-900 dark:text-white">{t('Update Shipment Status')}</h3>
            <div>
                <label htmlFor={`shipment-status-${shipment.id}`} className="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {t('New Status')}
                </label>
                <select
                    id={`shipment-status-${shipment.id}`}
                    value={statusForm.data.status}
                    onChange={(event) => statusForm.setData('status', event.target.value)}
                    className="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-950 dark:text-white"
                >
                    {availableStatuses.map((status) => (
                        <option key={status} value={status}>{t(labels[status] ?? status)}</option>
                    ))}
                </select>
                {statusForm.errors.status && <p className="mt-1 text-sm text-red-600">{statusForm.errors.status}</p>}
            </div>
            {statusForm.data.status === 'delivery_failed' && (
                <div>
                    <label htmlFor={`shipment-failure-reason-${shipment.id}`} className="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        {t('Delivery Failure Reason')}
                    </label>
                    <input
                        id={`shipment-failure-reason-${shipment.id}`}
                        type="text"
                        value={statusForm.data.failure_reason}
                        onChange={(event) => statusForm.setData('failure_reason', event.target.value)}
                        maxLength={255}
                        required
                        placeholder={t('Enter why delivery failed')}
                        className="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-950 dark:text-white"
                    />
                    {statusForm.errors.failure_reason && <p className="mt-1 text-sm text-red-600">{statusForm.errors.failure_reason}</p>}
                </div>
            )}
            <div>
                <label htmlFor={`shipment-notes-${shipment.id}`} className="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {t('Status Notes')}
                </label>
                <textarea
                    id={`shipment-notes-${shipment.id}`}
                    value={statusForm.data.notes}
                    onChange={(event) => statusForm.setData('notes', event.target.value)}
                    rows={2}
                    maxLength={2000}
                    placeholder={t('Add an optional note about this status change')}
                    className="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-950 dark:text-white"
                />
                {statusForm.errors.notes && <p className="mt-1 text-sm text-red-600">{statusForm.errors.notes}</p>}
            </div>
            <button
                type="submit"
                disabled={statusForm.processing || !statusForm.data.status}
                className="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
            >
                {statusForm.processing ? t('Updating...') : t('Update Status')}
            </button>
        </form>
    );
}

export default function OrderShow({ order }: { order: Order }) {
    const { t } = useTranslation();
    const auth = (usePage().props as { auth?: Record<string, boolean> }).auth;
    const canCreateShipments = Boolean(auth?.can_shipments_create);
    const canUpdateShipments = Boolean(auth?.can_shipments_update_status);
    const canUpdateOrders = Boolean(auth?.can_orders_update_status);
    const nextStatuses: Record<string, string[]> = {
        new: ['awaiting_confirmation', 'confirmed', 'cancelled'],
        awaiting_confirmation: ['confirmed', 'cancelled'],
        confirmed: ['preparing', 'cancelled'],
        preparing: ['ready_to_ship', 'cancelled'],
        ready_to_ship: ['cancelled'],
        shipped: [],
        completed: [],
        cancelled: [],
        returned: [],
    };
    const availableStatuses = nextStatuses[order.status] ?? [];
    const statusForm = useForm({
        status: availableStatuses[0] ?? '',
        notes: '',
    });
    const submitStatus = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        statusForm.patch(`/orders/${order.id}/status`, {
            preserveScroll: true,
            onSuccess: () => statusForm.reset('notes'),
        });
    };
    const money = (value: string | number) => `${Number(value).toLocaleString()} د.ع`;
    const date = (value: string) => new Date(value).toLocaleString();
    const statuses: Record<string, string> = {
        new: 'New',
        awaiting_confirmation: 'Awaiting Confirmation',
        confirmed: 'Confirmed',
        preparing: 'Preparing',
        ready_to_ship: 'Ready to Ship',
        shipped: 'Shipped',
        completed: 'Completed',
        cancelled: 'Cancelled',
        returned: 'Returned',
    };
    const shipmentStatuses: Record<string, string> = {
        pending: 'Pending Pickup', picked_up: 'Picked Up', in_transit: 'In Transit',
        out_for_delivery: 'Out for Delivery', delivery_failed: 'Delivery Failed',
        delivered: 'Delivered', returned: 'Returned', cancelled: 'Cancelled',
    };

    return (
        <AppLayout title={t('Order Details')}>
            <Head title={`${t('Order Details')} - ${order.order_number}`} />
            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <Link href="/orders" className="text-sm text-blue-600 hover:underline dark:text-blue-400">← {t('Back to Orders')}</Link>
                    <h1 className="mt-3 text-2xl font-bold text-gray-900 dark:text-white">{order.order_number}</h1>
                    <p className="mt-1 text-sm text-gray-500">{date(order.created_at)}</p>
                </div>
                <span className="rounded-full bg-blue-100 px-3 py-1.5 text-sm font-medium text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">{t(statuses[order.status] ?? order.status)}</span>
            </div>

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <section className="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <h2 className="mb-4 text-lg font-semibold text-gray-900 dark:text-white">{t('Customer Information')}</h2>
                    <dl className="grid grid-cols-1 gap-4 sm:grid-cols-2 text-sm">
                        <div><dt className="text-gray-500">{t('Customer')}</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{order.customer_name}</dd></div>
                        <div><dt className="text-gray-500">{t('Phone')}</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{order.customer_phone}</dd></div>
                        <div><dt className="text-gray-500">{t('Alternate Phone')}</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{order.customer_alternate_phone || '—'}</dd></div>
                        <div><dt className="text-gray-500">{t('Province')}</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{order.province || '—'}</dd></div>
                        <div><dt className="text-gray-500">{t('City')}</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{order.city || '—'}</dd></div>
                        <div className="sm:col-span-2"><dt className="text-gray-500">{t('Address')}</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{order.address || '—'}</dd></div>
                    </dl>
                </section>

                <section className="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <h2 className="mb-4 text-lg font-semibold text-gray-900 dark:text-white">{t('Order Information')}</h2>
                    <dl className="grid grid-cols-1 gap-4 sm:grid-cols-2 text-sm">
                        <div><dt className="text-gray-500">{t('Order Channel')}</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{t(order.channel === 'manual' ? 'Manual' : order.channel === 'store' ? 'Online Store' : order.channel)}</dd></div>
                        <div><dt className="text-gray-500">{t('Status')}</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{t(statuses[order.status] ?? order.status)}</dd></div>
                        <div className="sm:col-span-2"><dt className="text-gray-500">{t('Notes')}</dt><dd className="mt-1 whitespace-pre-wrap font-medium text-gray-900 dark:text-white">{order.notes || '—'}</dd></div>
                    </dl>
                </section>
            </div>

            <section className="mt-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <h2 className="mb-4 text-lg font-semibold text-gray-900 dark:text-white">{t('Order Products')}</h2>
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[650px] text-start text-sm">
                        <thead className="border-b border-gray-200 text-gray-500 dark:border-gray-700"><tr>
                            <th className="px-3 py-3 font-medium">{t('Product')}</th>
                            <th className="px-3 py-3 font-medium">{t('Quantity')}</th>
                            <th className="px-3 py-3 font-medium">{t('Unit Price')}</th>
                            <th className="px-3 py-3 font-medium">{t('Item Discount')}</th>
                            <th className="px-3 py-3 font-medium">{t('Line Total')}</th>
                        </tr></thead>
                        <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
                            {order.items.map(item => <tr key={item.id}>
                                <td className="px-3 py-4"><div className="font-medium text-gray-900 dark:text-white">{item.product_name}</div><div className="text-xs text-gray-500">{item.product_sku || '—'}</div></td>
                                <td className="px-3 py-4">{item.quantity}</td>
                                <td className="px-3 py-4">{money(item.unit_price)}</td>
                                <td className="px-3 py-4">{money(item.discount_amount)}</td>
                                <td className="px-3 py-4 font-medium">{money(item.line_total)}</td>
                            </tr>)}
                        </tbody>
                    </table>
                </div>
                <div className="ms-auto mt-6 max-w-sm space-y-3 text-sm">
                    <div className="flex justify-between"><span className="text-gray-500">{t('Subtotal')}</span><span>{money(order.subtotal)}</span></div>
                    <div className="flex justify-between"><span className="text-gray-500">{t('Items Discount')}</span><span>{money(order.items_discount_total ?? order.discount_total)}</span></div>
                    <div className="flex justify-between"><span className="text-gray-500">{t('Order Discount')}</span><span>{money(order.order_discount_total ?? 0)}</span></div>
                    {Number(order.delivery_fee) > 0 && <div className="flex justify-between"><span className="text-gray-500">{t('Delivery Fee')}</span><span>{money(order.delivery_fee)}</span></div>}
                    <div className="flex justify-between border-t border-gray-200 pt-3 text-lg font-bold dark:border-gray-700"><span>{t('Grand Total')}</span><span className="text-blue-600 dark:text-blue-400">{money(order.grand_total)}</span></div>
                </div>
            </section>


            <section className="mt-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 className="text-lg font-semibold text-gray-900 dark:text-white">{t('Shipments')}</h2>
                        <p className="mt-1 text-sm text-gray-500">{t('Shipment records linked to this order')}</p>
                    </div>
                    {canCreateShipments && (
                    <Link href={`/orders/${order.id}/shipments/create`} className="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700">
                        + {t('Create Shipment')}
                    </Link>
                )}
                </div>
                {order.shipments.length === 0 ? (
                    <p className="rounded-lg bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-950 dark:text-gray-400">{t('No shipments created for this order yet.')}</p>
                ) : (
                    <div className="space-y-4">
                        {order.shipments.map((shipment) => (
                            <div key={shipment.id} className="rounded-lg border border-gray-200 p-4 dark:border-gray-700">
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p className="font-semibold text-gray-900 dark:text-white">{shipment.delivery_company?.name ?? '—'}</p>
                                        <p className="mt-1 text-xs text-gray-500">{t('Tracking Number')}: {shipment.tracking_number || '—'}</p>
                                    </div>
                                    <span className="rounded-full bg-blue-100 px-3 py-1 text-xs font-medium text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">{t(shipmentStatuses[shipment.status] ?? shipment.status)}</span>
                                </div>
                                <div className="mt-4 grid grid-cols-1 gap-3 text-sm sm:grid-cols-3">
                                    <div><p className="text-gray-500">{t('COD Amount')}</p><p className="mt-1 font-medium">{money(shipment.cod_amount)}</p></div>
                                    <div><p className="text-gray-500">{t('Shipping Fee')}</p><p className="mt-1 font-medium">{money(shipment.shipping_fee)}</p></div>
                                    <div><p className="text-gray-500">{t('Created At')}</p><p className="mt-1 font-medium">{date(shipment.created_at)}</p></div>
                                </div>
                                {shipment.attempts.length > 0 && (
                                    <div className="mt-4 border-t border-gray-100 pt-3 dark:border-gray-700">
                                        <p className="mb-2 text-xs font-semibold text-gray-500">{t('Delivery Attempts')}</p>
                                        <ol className="space-y-2">
                                            {shipment.attempts.map((attempt) => (
                                                <li key={attempt.id} className="rounded-md bg-gray-50 px-3 py-2 text-xs dark:bg-gray-950">
                                                    <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                                                        <span className="font-semibold text-red-600 dark:text-red-400">{t('Attempt')} #{attempt.attempt_number} · {t('Failed')}</span>
                                                        <span className="text-gray-500">{date(attempt.attempted_at)}</span>
                                                        {attempt.creator?.name && <span className="text-gray-500">{attempt.creator.name}</span>}
                                                    </div>
                                                    <p className="mt-1 text-gray-700 dark:text-gray-300">{attempt.failure_reason}</p>
                                                    {attempt.notes && <p className="mt-1 text-gray-500">{attempt.notes}</p>}
                                                </li>
                                            ))}
                                        </ol>
                                    </div>
                                )}
                                {shipment.status_histories.length > 0 && (
                                    <div className="mt-4 border-t border-gray-100 pt-3 dark:border-gray-700">
                                        <p className="mb-2 text-xs font-semibold text-gray-500">{t('Shipment Status History')}</p>
                                        <ol className="space-y-2">
                                            {shipment.status_histories.map((history) => (
                                                <li key={history.id} className="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                                                    <span className="font-medium text-gray-800 dark:text-gray-200">{t(shipmentStatuses[history.to_status] ?? history.to_status)}</span>
                                                    <span className="text-gray-500">{date(history.created_at)}</span>
                                                    {history.notes && <span className="text-gray-500">{history.notes}</span>}
                                                </li>
                                            ))}
                                        </ol>
                                    </div>
                                )}
                                <ShipmentStatusEditor key={`${shipment.id}-${shipment.status}`} shipment={shipment} canUpdate={canUpdateShipments} />
                            </div>
                        ))}
                    </div>
                )}
            </section>

            {canUpdateOrders && (
            <section className="mt-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <h2 className="mb-4 text-lg font-semibold text-gray-900 dark:text-white">{t('Update Order Status')}</h2>
                {availableStatuses.length > 0 ? (
                    <form onSubmit={submitStatus} className="space-y-4">
                        <div>
                            <label htmlFor="status" className="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">{t('New Status')}</label>
                            <select
                                id="status"
                                value={statusForm.data.status}
                                onChange={(event) => statusForm.setData('status', event.target.value)}
                                className="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-950 dark:text-white"
                            >
                                {availableStatuses.map(status => (
                                    <option key={status} value={status}>{t(statuses[status] ?? status)}</option>
                                ))}
                            </select>
                            {statusForm.errors.status && <p className="mt-1 text-sm text-red-600">{statusForm.errors.status}</p>}
                        </div>
                        <div>
                            <label htmlFor="status-notes" className="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">{t('Status Notes')}</label>
                            <textarea
                                id="status-notes"
                                value={statusForm.data.notes}
                                onChange={(event) => statusForm.setData('notes', event.target.value)}
                                rows={3}
                                maxLength={1000}
                                placeholder={t('Add an optional note about this status change')}
                                className="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-950 dark:text-white"
                            />
                            {statusForm.errors.notes && <p className="mt-1 text-sm text-red-600">{statusForm.errors.notes}</p>}
                        </div>
                        <button
                            type="submit"
                            disabled={statusForm.processing || !statusForm.data.status}
                            className="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {statusForm.processing ? t('Updating...') : t('Update Status')}
                        </button>
                    </form>
                ) : (
                    <p className="text-sm text-gray-500 dark:text-gray-400">{t('No further status changes allowed')}</p>
                )}
            </section>
            )}

            <section className="mt-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <h2 className="mb-4 text-lg font-semibold text-gray-900 dark:text-white">{t('Status History')}</h2>
                {order.status_histories.length === 0 ? <p className="text-sm text-gray-500">{t('No status history')}</p> : (
                    <ol className="space-y-4">
                        {order.status_histories.map(history => <li key={history.id} className="border-s-2 border-blue-500 ps-4">
                            <p className="font-medium text-gray-900 dark:text-white">{t(statuses[history.new_status] ?? history.new_status)}</p>
                            <p className="mt-1 text-xs text-gray-500">{date(history.created_at)}{history.changed_by?.name ? ` · ${history.changed_by.name}` : ''}</p>
                            {history.notes && <p className="mt-1 text-sm text-gray-600 dark:text-gray-300">{history.notes}</p>}
                        </li>)}
                    </ol>
                )}
            </section>
        </AppLayout>
    );
}
