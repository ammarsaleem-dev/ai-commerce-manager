import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../../layouts/app-layout';
import { useTranslation } from '../../hooks/use-translation';

interface Category {
    id: number;
    parent_id: number | null;
    name: string;
    description: string | null;
    is_active: boolean;
    parent: {
        id: number;
        name: string;
    } | null;
    products_count: number;
    children_count: number;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface CategoriesPageProps {
    categories: {
        data: Category[];
        links: PaginationLink[];
    };
    filters: {
        search: string | null;
    };
}

export default function CategoriesIndex({
    categories,
    filters,
}: CategoriesPageProps) {
    const { t } = useTranslation();
    const auth = (usePage().props as { auth?: Record<string, boolean> }).auth;
    const canCreate = Boolean(auth?.can_categories_create);
    const canUpdate = Boolean(auth?.can_categories_update);
    const canDelete = Boolean(auth?.can_categories_delete);

    const [search, setSearch] = useState(filters.search ?? '');

    const handleSearch = (e: React.FormEvent) => {
        e.preventDefault();

        router.get(
            '/categories',
            { search },
            {
                preserveState: true,
                replace: true,
                preserveScroll: true,
            },
        );
    };

    const handleDelete = (category: Category) => {
        const confirmed = window.confirm(
            t('Are you sure you want to delete this category?'),
        );

        if (confirmed) {
            router.delete(`/categories/${category.id}`);
        }
    };

    return (
        <AppLayout title={t('Categories')}>
            <Head title={t('Categories')} />

            <div className="mb-6 flex items-center justify-between">
                <div>
                    <h1 className="text-2xl font-bold">
                        {t('Categories')}
                    </h1>

                    <p className="mt-1 text-sm text-gray-500">
                        {t('Manage your categories')}
                    </p>
                </div>

                {canCreate && (
<Link
                    href="/categories/create"
                    className="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:bg-blue-700 hover:shadow-md active:translate-y-0 active:scale-95"
                >
                    + {t('Add Category')}
                </Link>
)}
            </div>

            <div className="mb-5">
                <form
                    onSubmit={handleSearch}
                    className="flex max-w-lg gap-2"
                >
                    <input
                        type="text"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder={t('Search categories...')}
                        className="w-full rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:ring-blue-900/30"
                    />

                    <button
                        type="submit"
                        className="rounded-lg bg-gray-800 px-5 py-2 text-sm font-medium text-white transition hover:bg-gray-700 dark:bg-gray-700 dark:hover:bg-gray-600"
                    >
                        {t('Search')}
                    </button>
                </form>
            </div>

            <div className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div className="overflow-x-auto">
                    <table className="w-full text-start text-sm">
                        <thead className="bg-gray-50 text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                            <tr>
                                <th className="px-5 py-4">
                                    {t('Category Name')}
                                </th>

                                <th className="px-5 py-4">
                                    {t('Parent Category')}
                                </th>

                                <th className="px-5 py-4">
                                    {t('Products')}
                                </th>

                                <th className="px-5 py-4">
                                    {t('Subcategories')}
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
                            {categories.data.length > 0 ? (
                                categories.data.map((category) => (
                                    <tr
                                        key={category.id}
                                        className="text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800/50"
                                    >
                                        <td className="px-5 py-4 font-medium">
                                            <div className="flex items-center gap-2">
                                                {category.parent_id !== null && (
                                                    <span className="text-gray-400">
                                                        ↳
                                                    </span>
                                                )}

                                                <span>
                                                    {category.name}
                                                </span>
                                            </div>
                                        </td>

                                        <td className="px-5 py-4">
                                            {category.parent?.name ?? '—'}
                                        </td>

                                        <td className="px-5 py-4">
                                            <span className="rounded-full bg-blue-100 px-3 py-1 text-xs font-medium text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">
                                                {category.products_count}
                                            </span>
                                        </td>

                                        <td className="px-5 py-4">
                                            <span className="rounded-full bg-purple-100 px-3 py-1 text-xs font-medium text-purple-700 dark:bg-purple-900/40 dark:text-purple-300">
                                                {category.children_count}
                                            </span>
                                        </td>

                                        <td className="px-5 py-4">
                                            <span
                                                className={`rounded-full px-3 py-1 text-xs ${
                                                    category.is_active
                                                        ? 'bg-green-100 text-green-700'
                                                        : 'bg-red-100 text-red-700'
                                                }`}
                                            >
                                                {category.is_active
                                                    ? t('Active')
                                                    : t('Inactive')}
                                            </span>
                                        </td>

                                        <td className="px-5 py-4">
                                            <div className="flex items-center gap-2">
                                                {canUpdate && (
<Link
                                                    href={`/categories/${category.id}/edit`}
                                                    className="inline-flex items-center rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 transition-colors hover:border-blue-300 hover:bg-blue-100 hover:text-blue-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 dark:border-blue-800 dark:bg-blue-900/20 dark:text-blue-300 dark:hover:border-blue-700 dark:hover:bg-blue-900/40 dark:hover:text-blue-200"
                                                >
                                                    {t('Edit')}
                                                </Link>
)}

                                                {canDelete && (
<button
                                                    type="button"
                                                    onClick={() => handleDelete(category)}
                                                    className="inline-flex items-center rounded-lg border border-red-200 px-3 py-1.5 text-sm font-medium text-red-700 transition hover:bg-red-50 dark:border-red-800 dark:text-red-400 dark:hover:bg-red-900/30"
                                                >
                                                    {t('Delete')}
                                                </button>
)}
                                            </div>
                                        </td>
                                    </tr>
                                ))
                            ) : (
                                <tr>
                                    <td
                                        colSpan={6}
                                        className="px-5 py-12 text-center text-gray-500"
                                    >
                                        {t('No categories found')}
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <div className="flex flex-wrap gap-2 border-t border-gray-200 p-4 dark:border-gray-800">
                    {categories.links.map((link, index) => (
                        <Link
                            key={index}
                            href={link.url ?? '#'}
                            preserveScroll
                            className={`rounded-lg border px-3 py-2 text-sm ${
                                link.active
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