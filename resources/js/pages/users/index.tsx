import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../../layouts/app-layout';
import { useTranslation } from '../../hooks/use-translation';

interface Employee {
    id: number;
    name: string;
    username: string;
    email: string;
    is_active: boolean;
    expires_at: string | null;
    primary_role: {
        id: number;
        name: string;
        slug: string;
    } | null;
    created_at: string;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface UsersPageProps {
    users: {
        data: Employee[];
        links: PaginationLink[];
    };
    filters: {
        search: string;
    };
}

export default function UsersIndex({ users, filters }: UsersPageProps) {
    const { t } = useTranslation();
    const [search, setSearch] = useState(filters.search ?? '');

    const handleSearch = (event: React.FormEvent) => {
        event.preventDefault();

        router.get(
            '/users',
            { search },
            {
                preserveState: true,
                replace: true,
                preserveScroll: true,
            },
        );
    };

    return (
        <AppLayout title={t('Employees')}>
            <Head title={t('Employees')} />

            <div className="mb-6">
                <h1 className="text-2xl font-bold">{t('Employees')}</h1>
                <p className="mt-1 text-sm text-gray-500">
                    {t('Manage employee accounts')}
                </p>
            </div>

            <div className="mb-5">
                <form onSubmit={handleSearch} className="flex max-w-lg gap-2">
                    <input
                        type="text"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder={t('Search employees...')}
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
                                <th className="px-5 py-4">{t('Employee')}</th>
                                <th className="px-5 py-4">{t('Username')}</th>
                                <th className="px-5 py-4">{t('Email')}</th>
                                <th className="px-5 py-4">{t('Primary Role')}</th>
                                <th className="px-5 py-4">{t('Status')}</th>
                                <th className="px-5 py-4">{t('Expiration Date')}</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
                            {users.data.length > 0 ? (
                                users.data.map((user) => (
                                    <tr
                                        key={user.id}
                                        className="text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800/50"
                                    >
                                        <td className="px-5 py-4 font-medium">{user.name}</td>
                                        <td className="px-5 py-4">@{user.username}</td>
                                        <td className="px-5 py-4">{user.email}</td>
                                        <td className="px-5 py-4">
                                            {user.primary_role?.name ?? '—'}
                                        </td>
                                        <td className="px-5 py-4">
                                            <span
                                                className={`rounded-full px-3 py-1 text-xs font-medium ${
                                                    user.is_active
                                                        ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300'
                                                        : 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300'
                                                }`}
                                            >
                                                {user.is_active ? t('Active') : t('Inactive')}
                                            </span>
                                        </td>
                                        <td className="px-5 py-4">
                                            {user.expires_at
                                                ? new Date(user.expires_at).toLocaleDateString()
                                                : t('Never')}
                                        </td>
                                    </tr>
                                ))
                            ) : (
                                <tr>
                                    <td colSpan={6} className="px-5 py-12 text-center text-gray-500">
                                        {t('No employees found')}
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <div className="flex flex-wrap gap-2 border-t border-gray-200 p-4 dark:border-gray-800">
                    {users.links.map((link, index) => (
                        <Link
                            key={index}
                            href={link.url ?? '#'}
                            preserveScroll
                            className={`rounded-lg border px-3 py-2 text-sm ${
                                link.active
                                    ? 'border-blue-600 bg-blue-600 text-white'
                                    : 'border-gray-200 hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800'
                            } ${!link.url ? 'pointer-events-none opacity-40' : ''}`}
                            dangerouslySetInnerHTML={{ __html: link.label }}
                        />
                    ))}
                </div>
            </div>
        </AppLayout>
    );
}
