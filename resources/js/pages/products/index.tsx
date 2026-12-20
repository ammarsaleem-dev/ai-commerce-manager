import { Head, Link, usePage } from '@inertiajs/react';
import AppLayout from '../../layouts/app-layout';
import { useTranslation } from '../../hooks/use-translation';

interface Product {
    id: number;
    name: string;
    sku: string;
    selling_price: string;
    lowest_purchase_price: string | null;
    suppliers_count: number;
    is_active: boolean;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface ProductsPageProps {
    products: {
        data: Product[];
        links: PaginationLink[];
    };
}

export default function ProductsIndex({ products }: ProductsPageProps) {
    const { t } = useTranslation();
    const auth = (usePage().props as { auth?: { can_create_products?: boolean; can_update_products?: boolean } }).auth;
    const canCreateProducts = Boolean(auth?.can_create_products);
    const canUpdateProducts = Boolean(auth?.can_update_products);

    const formatPrice = (price: string | null) => {
        if (price === null) return '—';

        return `${Number(price).toLocaleString()} د.ع`;
    };

    return (
        <AppLayout title={t('Products')}>
            <div className="mb-6 flex items-center justify-between">
                <div>
                    <h1 className="text-2xl font-bold">
                        {t('Products')}
                    </h1>

                    <p className="mt-1 text-sm text-gray-500">
                        {t('Manage your products')}
                    </p>
                </div>

                {canCreateProducts && (
                    <Link
                        href="/products/create"
                        className="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"
                    >
                        + {t('Add Product')}
                    </Link>
                )}
            </div>

            <div className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div className="overflow-x-auto">
                    <table className="w-full text-start text-sm">
                        <thead className="bg-gray-50 text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                            <tr>
                                <th className="px-5 py-4">
                                    {t('SKU')}
                                </th>

                                <th className="px-5 py-4">
                                    {t('Product Name')}
                                </th>

                                <th className="px-5 py-4">
                                    {t('Selling Price')}
                                </th>

                                <th className="px-5 py-4">
                                    {t('Lowest Purchase Price')}
                                </th>

                                <th className="px-5 py-4">
                                    {t('Suppliers')}
                                </th>

                                <th className="px-5 py-4">
                                    {t('Status')}
                                </th>
                                <th className="px-5 py-4">
                                    {t('Actions')}
                                </th>
                            </tr>
                        </thead>

                        <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
                            {products.data.length > 0 ? (
                                products.data.map((product) => (
                                    <tr
                                        key={product.id}
                                        className="text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800/50"
                                    >
                                        <td className="px-5 py-4 font-medium">
                                            {product.sku}
                                        </td>

                                        <td className="px-5 py-4 font-medium">
                                            {product.name}
                                        </td>

                                        <td className="px-5 py-4">
                                            {formatPrice(product.selling_price)}
                                        </td>

                                        <td className="px-5 py-4 font-semibold text-green-700 dark:text-green-400">
                                            {formatPrice(product.lowest_purchase_price)}
                                        </td>

                                        <td className="px-5 py-4">
                                            <span className="rounded-full bg-blue-100 px-3 py-1 text-xs font-medium text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">
                                                {product.suppliers_count}
                                            </span>
                                        </td>

                                        <td className="px-5 py-4">
                                            <span
                                                className={`rounded-full px-3 py-1 text-xs ${product.is_active
                                                    ? 'bg-green-100 text-green-700'
                                                    : 'bg-red-100 text-red-700'
                                                    }`}
                                            >
                                                {product.is_active
                                                    ? t('Active')
                                                    : t('Inactive')}
                                            </span>
                                        </td>
                                        <td className="px-5 py-4">
                                            {canUpdateProducts && (
                                                <Link
                                                    href={`/products/${product.id}/edit`}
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
                                        {t('No products found')}
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <div className="flex flex-wrap gap-2 border-t border-gray-200 p-4 dark:border-gray-800">
                    {products.links.map((link, index) => (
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