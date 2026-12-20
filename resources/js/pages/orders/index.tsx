import { Head, Link, router, usePage } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import AppLayout from '../../layouts/app-layout';
import { useTranslation } from '../../hooks/use-translation';

interface Order {
    id: number;
    order_number: string;
    customer_name: string;
    customer_phone: string;
    status: string;
    channel: string;
    grand_total: string;
    items_count: number;
    created_at: string;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginatedOrders {
    data: Order[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    total: number;
}

interface Props {
    orders: PaginatedOrders;
    filters: { search?: string | null };
}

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

const channels: Record<string, string> = {
    manual: 'Manual',
    whatsapp: 'WhatsApp',
    instagram: 'Instagram',
    store: 'Online Store',
};

export default function OrdersIndex({ orders, filters }: Props) {
    const { t } = useTranslation();
    const auth = (usePage().props as { auth?: Record<string, boolean> }).auth;
    const canCreate = Boolean(auth?.can_orders_create);
    const [search, setSearch] = useState(filters.search ?? '');

    const handleSearch = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get('/orders', { search }, {
            preserveState: true,
            replace: true,
        });
    };

    const formatPrice = (price: string) =>
        `${Number(price).toLocaleString()} د.ع`;

    const formatDate = (date: string) =>
        new Date(date).toLocaleDateString();

    const statusClass = (status: string) => {
        if (status === 'completed') return 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300';
        if (status === 'cancelled' || status === 'returned') return 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300';
        if (status === 'shipped' || status === 'ready_to_ship') return 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-300';
        if (status === 'confirmed' || status === 'preparing') return 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300';
        return 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300';
    };

    return (
        <AppLayout title={t('Orders')}>
            <Head title={t('Orders')} />

            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white">
                        {t('Orders')}
                    </h1>
                    <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        {t('Manage your orders')}
                    </p>
                </div>

                {canCreate && (
<Link
                    href="/orders/create"
                    className="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700"
                >
                    + {t('Create Order')}
                </Link>
)}
            </div>

            <div className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <form onSubmit={handleSearch} className="mb-5 flex flex-wrap gap-3">
                    <input
                        type="search"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder={t('Search orders...')}
                        className="min-w-0 flex-1 rounded-lg border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-950 dark:text-white"
                    />
                    <button
                        type="submit"
                        className="rounded-lg bg-gray-800 px-5 py-2.5 text-sm font-medium text-white hover:bg-gray-700 dark:bg-gray-700 dark:hover:bg-gray-600"
                    >
                        {t('Search')}
                    </button>
                    {filters.search && (
                        <button
                            type="button"
                            onClick={() => {
                                setSearch('');
                                router.get('/orders');
                            }}
                            className="rounded-lg border border-gray-300 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                        >
                            {t('Clear')}
                        </button>
                    )}
                </form>

                <div className="mb-4 text-sm text-gray-500 dark:text-gray-400">
                    {t('Total Orders')}: {orders.total}
                </div>

                {orders.data.length === 0 ? (
                    <div className="rounded-lg border border-dashed border-gray-300 px-4 py-14 text-center dark:border-gray-700">
                        <p className="font-medium text-gray-700 dark:text-gray-300">
                            {t('No orders found')}
                        </p>
                        <p className="mt-1 text-sm text-gray-500">
                            {t('Create your first order to get started')}
                        </p>
                        {canCreate && (
<Link
                            href="/orders/create"
                            className="mt-4 inline-flex rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"
                        >
                            + {t('Create Order')}
                        </Link>
)}
                    </div>
                ) : (
                    <>
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[850px] text-start text-sm">
                                <thead className="border-b border-gray-200 text-gray-500 dark:border-gray-700 dark:text-gray-400">
                                    <tr>
                                        <th className="px-3 py-3 font-medium">{t('Order Number')}</th>
                                        <th className="px-3 py-3 font-medium">{t('Customer')}</th>
                                        <th className="px-3 py-3 font-medium">{t('Order Channel')}</th>
                                        <th className="px-3 py-3 font-medium">{t('Items')}</th>
                                        <th className="px-3 py-3 font-medium">{t('Grand Total')}</th>
                                        <th className="px-3 py-3 font-medium">{t('Status')}</th>
                                        <th className="px-3 py-3 font-medium">{t('Date')}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
                                    {orders.data.map((order) => (
                                        <tr key={order.id} className="text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800/50">
                                            <td className="px-3 py-4 font-semibold text-blue-600 dark:text-blue-400">
                                                <Link href={`/orders/${order.id}`} className="hover:underline">{order.order_number}</Link>
                                            </td>
                                            <td className="px-3 py-4">
                                                <div className="font-medium text-gray-900 dark:text-white">{order.customer_name}</div>
                                                <div className="mt-1 text-xs text-gray-500">{order.customer_phone}</div>
                                            </td>
                                            <td className="px-3 py-4">{t(channels[order.channel] ?? order.channel)}</td>
                                            <td className="px-3 py-4">{order.items_count}</td>
                                            <td className="px-3 py-4 font-medium">{formatPrice(order.grand_total)}</td>
                                            <td className="px-3 py-4">
                                                <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium ${statusClass(order.status)}`}>
                                                    {t(statuses[order.status] ?? order.status)}
                                                </span>
                                            </td>
                                            <td className="px-3 py-4 whitespace-nowrap">{formatDate(order.created_at)}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <div className="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-4 dark:border-gray-800">
                            <p className="text-sm text-gray-500 dark:text-gray-400">
                                {t('Page')} {orders.current_page} {t('of')} {orders.last_page}
                            </p>
                            <div className="flex flex-wrap gap-1">
                                {orders.links.map((link, index) => (
                                    <button
                                        key={index}
                                        type="button"
                                        disabled={!link.url}
                                        onClick={() => link.url && router.visit(link.url, { preserveScroll: true })}
                                        className={`min-w-9 rounded-lg px-3 py-2 text-sm disabled:cursor-not-allowed disabled:opacity-40 ${link.active
                                            ? 'bg-blue-600 text-white'
                                            : 'border border-gray-200 text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800'
                                        }`}
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                    />
                                ))}
                            </div>
                        </div>
                    </>
                )}
            </div>
        </AppLayout>
    );
}
