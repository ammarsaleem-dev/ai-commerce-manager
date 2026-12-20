import { Head, Link, router, usePage } from '@inertiajs/react';
import { useTranslation } from '../../hooks/use-translation';
import AppLayout from '../../layouts/app-layout';

interface Supplier {
    id: number;
    name: string;
    phone: string | null;
    email: string | null;
    city: string | null;
    is_active: boolean;
    products_count: number;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface SuppliersPageProps {
    suppliers: {
        data: Supplier[];
        links: PaginationLink[];
    };
    filters: {
        search: string | null;
    };
}

export default function SuppliersIndex({
    suppliers,
    filters,
}: SuppliersPageProps) {
    const { t } = useTranslation();
    const auth = (usePage().props as { auth?: Record<string, boolean> }).auth;
    const canCreate = Boolean(auth?.can_suppliers_create);
    const canUpdate = Boolean(auth?.can_suppliers_update);

    const handleSearch = (value: string) => {
        router.get(
            '/suppliers',
            { search: value || undefined },
            {
                preserveState: true,
                replace: true,
                preserveScroll: true,
            },
        );
    };

    return (
        <AppLayout title={t('Suppliers')}>
            <div className="mb-6 flex items-center justify-between">
                <div>
                    <h1 className="text-2xl font-bold">
                        {t('Suppliers')}
                    </h1>

                    <p className="mt-1 text-sm text-gray-500">
                        {t('Manage your suppliers')}
                    </p>
                </div>

                {canCreate && (
<Link
                    href="/suppliers/create"
                    className="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:bg-blue-700 hover:shadow-md active:translate-y-0 active:scale-95"                >
                    + {t('Add Supplier')}
                </Link>
)}
            </div>

            <div className="mb-4">
                <input
                    type="text"
                    defaultValue={filters.search ?? ''}
                    onChange={(event) => handleSearch(event.target.value)}
                    placeholder={t('Search suppliers...')}
                    className="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm text-gray-900 outline-none focus:border-blue-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white md:w-80"
                />
            </div>

            <div className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div className="overflow-x-auto">
                    <table className="w-full text-start text-sm">
                        <thead className="bg-gray-50 text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                            <tr>
                                <th className="px-5 py-4">{t('Name')}</th>
                                <th className="px-5 py-4">{t('Phone')}</th>
                                <th className="px-5 py-4">{t('Email')}</th>
                                <th className="px-5 py-4">{t('City')}</th>
                                <th className="px-5 py-4">{t('Products')}</th>
                                <th className="px-5 py-4">{t('Status')}</th>
                                <th className="px-5 py-4">{t('Actions')}</th>
                            </tr>
                        </thead>

                        <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
                            {suppliers.data.length > 0 ? (
                                suppliers.data.map((supplier) => (
                                    <tr
                                        key={supplier.id}
                                        className="text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800/50"
                                    >
                                        <td className="px-5 py-4 font-medium">
                                            {supplier.name}
                                        </td>

                                        <td className="px-5 py-4">
                                            {supplier.phone ?? '—'}
                                        </td>

                                        <td className="px-5 py-4">
                                            {supplier.email ?? '—'}
                                        </td>

                                        <td className="px-5 py-4">
                                            {supplier.city ?? '—'}
                                        </td>

                                        <td className="px-5 py-4">
                                            <span className="rounded-full bg-blue-100 px-3 py-1 text-xs font-medium text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">
                                                {supplier.products_count}
                                            </span>
                                        </td>

                                        <td className="px-5 py-4">
                                            <span
                                                className={`rounded-full px-3 py-1 text-xs ${supplier.is_active
                                                        ? 'bg-green-100 text-green-700'
                                                        : 'bg-red-100 text-red-700'
                                                    }`}
                                            >
                                                {supplier.is_active
                                                    ? t('Active')
                                                    : t('Inactive')}
                                            </span>
                                        </td>

                                        <td className="px-5 py-4">
                                            {canUpdate && (
<Link
                                                href={`/suppliers/${supplier.id}/edit`}
                                                className="inline-flex items-center rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 transition-colors hover:border-blue-300 hover:bg-blue-100 hover:text-blue-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 dark:border-blue-800 dark:bg-blue-900/20 dark:text-blue-300 dark:hover:border-blue-700 dark:hover:bg-blue-900/40 dark:hover:text-blue-200"
                                            >
                                                {t('Edit')}
                                            </Link>
)}
                                        </td>
                                    </tr>
                                ))
                            ) : (
                                <tr>
                                    <td
                                        colSpan={7}
                                        className="px-5 py-12 text-center text-gray-500"
                                    >
                                        {t('No suppliers found')}
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <div className="flex flex-wrap gap-2 border-t border-gray-200 p-4 dark:border-gray-800">
                    {suppliers.links.map((link, index) => (
                        <Link
                            key={index}
                            href={link.url ?? '#'}
                            preserveScroll
                            className={`rounded-lg border px-3 py-2 text-sm ${link.active
                                    ? 'border-blue-600 bg-blue-600 text-white'
                                    : 'border-gray-200 hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800'
                                } ${!link.url ? 'pointer-events-none opacity-40' : ''}`}
                            dangerouslySetInnerHTML={{
                                __html: link.label,
                            }}
                        />
                    ))}
                </div>
            </div>
        </AppLayout>
    );
}