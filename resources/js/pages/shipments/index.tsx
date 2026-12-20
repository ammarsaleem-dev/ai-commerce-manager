import { Head, Link, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import AppLayout from '../../layouts/app-layout';
import { useTranslation } from '../../hooks/use-translation';

interface Shipment {
    id: number;
    order_id: number;
    tracking_number: string | null;
    status: string;
    recipient_name: string;
    recipient_phone: string;
    delivery_company: { id: number; name: string } | null;
    order: { id: number; order_number: string } | null;
    shipping_fee: string;
    created_at: string;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginatedShipments {
    data: Shipment[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    total: number;
}

interface Props {
    shipments: PaginatedShipments;
    filters: { search?: string | null };
}

const statuses: Record<string, string> = {
    pending: 'Pending',
    picked_up: 'Picked Up',
    in_transit: 'In Transit',
    out_for_delivery: 'Out for Delivery',
    delivery_failed: 'Delivery Failed',
    delivered: 'Delivered',
    returned: 'Returned',
    cancelled: 'Cancelled',
};

export default function ShipmentsIndex({ shipments, filters }: Props) {
    const { t } = useTranslation();
    const [search, setSearch] = useState(filters.search ?? '');

    const handleSearch = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get('/shipments', { search }, {
            preserveState: true,
            replace: true,
        });
    };

    const formatPrice = (price: string) => `${Number(price).toLocaleString()} د.ع`;
    const formatDate = (date: string) => new Date(date).toLocaleDateString();

    const statusClass = (status: string) => {
        if (status === 'delivered') return 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300';
        if (status === 'cancelled' || status === 'returned' || status === 'delivery_failed') return 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300';
        if (status === 'picked_up' || status === 'in_transit' || status === 'out_for_delivery') return 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300';
        return 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300';
    };

    return (
        <AppLayout title={t('Shipments')}>
            <Head title={t('Shipments')} />

            <div className="mb-6">
                <h1 className="text-2xl font-bold text-gray-900 dark:text-white">{t('Shipments')}</h1>
                <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">{t('Manage your shipments')}</p>
            </div>

            <div className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <form onSubmit={handleSearch} className="mb-5 flex flex-wrap gap-3">
                    <input
                        type="search"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder={t('Search shipments...')}
                        className="min-w-0 flex-1 rounded-lg border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-950 dark:text-white"
                    />
                    <button type="submit" className="rounded-lg bg-gray-800 px-5 py-2.5 text-sm font-medium text-white hover:bg-gray-700 dark:bg-gray-700 dark:hover:bg-gray-600">
                        {t('Search')}
                    </button>
                    {filters.search && (
                        <button type="button" onClick={() => { setSearch(''); router.get('/shipments'); }} className="rounded-lg border border-gray-300 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800">
                            {t('Clear')}
                        </button>
                    )}
                </form>

                <div className="mb-4 text-sm text-gray-500 dark:text-gray-400">
                    {t('Total Shipments')}: {shipments.total}
                </div>

                {shipments.data.length === 0 ? (
                    <div className="rounded-lg border border-dashed border-gray-300 px-4 py-14 text-center dark:border-gray-700">
                        <p className="font-medium text-gray-700 dark:text-gray-300">{t('No shipments found')}</p>
                    </div>
                ) : (
                    <>
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[900px] text-start text-sm">
                                <thead className="border-b border-gray-200 text-gray-500 dark:border-gray-700 dark:text-gray-400">
                                    <tr>
                                        <th className="px-3 py-3 font-medium">{t('Order Number')}</th>
                                        <th className="px-3 py-3 font-medium">{t('Recipient')}</th>
                                        <th className="px-3 py-3 font-medium">{t('Delivery Company')}</th>
                                        <th className="px-3 py-3 font-medium">{t('Tracking Number')}</th>
                                        <th className="px-3 py-3 font-medium">{t('Status')}</th>
                                        <th className="px-3 py-3 font-medium">{t('Shipping Fee')}</th>
                                        <th className="px-3 py-3 font-medium">{t('Shipment Date')}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
                                    {shipments.data.map((shipment) => (
                                        <tr key={shipment.id} className="text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800/50">
                                            <td className="px-3 py-4 font-semibold text-blue-600 dark:text-blue-400">
                                                <Link href={`/orders/${shipment.order_id}`} className="hover:underline">
                                                    {shipment.order?.order_number ?? `#${shipment.order_id}`}
                                                </Link>
                                            </td>
                                            <td className="px-3 py-4">
                                                <div className="font-medium text-gray-900 dark:text-white">{shipment.recipient_name}</div>
                                                <div className="mt-1 text-xs text-gray-500">{shipment.recipient_phone}</div>
                                            </td>
                                            <td className="px-3 py-4">{shipment.delivery_company?.name ?? '—'}</td>
                                            <td className="px-3 py-4">{shipment.tracking_number || '—'}</td>
                                            <td className="px-3 py-4">
                                                <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${statusClass(shipment.status)}`}>
                                                    {t(statuses[shipment.status] ?? shipment.status)}
                                                </span>
                                            </td>
                                            <td className="px-3 py-4">{formatPrice(shipment.shipping_fee)}</td>
                                            <td className="px-3 py-4">{formatDate(shipment.created_at)}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <div className="mt-5 flex flex-wrap items-center justify-between gap-3">
                            <p className="text-sm text-gray-500 dark:text-gray-400">
                                {t('Page')} {shipments.current_page} {t('of')} {shipments.last_page}
                            </p>
                            <div className="flex flex-wrap gap-1">
                                {shipments.links.map((link, index) => (
                                    <button
                                        key={index}
                                        type="button"
                                        disabled={!link.url}
                                        onClick={() => link.url && router.visit(link.url, { preserveScroll: true })}
                                        className={`rounded-lg px-3 py-2 text-sm ${link.active ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700'} disabled:cursor-not-allowed disabled:opacity-50`}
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
