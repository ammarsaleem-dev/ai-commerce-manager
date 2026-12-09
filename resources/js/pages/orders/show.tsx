import { Head, Link } from '@inertiajs/react';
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
    discount_total: string;
    delivery_fee: string;
    grand_total: string;
    notes: string | null;
    created_at: string;
    items: OrderItem[];
    status_histories: StatusHistory[];
}

export default function OrderShow({ order }: { order: Order }) {
    const { t } = useTranslation();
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
                    <div className="flex justify-between"><span className="text-gray-500">{t('Items Discount')}</span><span>{money(order.discount_total)}</span></div>
                    <div className="flex justify-between"><span className="text-gray-500">{t('Delivery Fee')}</span><span>{money(order.delivery_fee)}</span></div>
                    <div className="flex justify-between border-t border-gray-200 pt-3 text-lg font-bold dark:border-gray-700"><span>{t('Grand Total')}</span><span className="text-blue-600 dark:text-blue-400">{money(order.grand_total)}</span></div>
                </div>
            </section>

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
