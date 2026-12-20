import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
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

interface RoleOption {
    id: number;
    name: string;
    slug: string;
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
    roles: RoleOption[];
    filters: {
        search: string;
    };
    isSuperAdmin: boolean;
    currentUserId: number;
    flash?: {
        invitation_url?: string | null;
    };
}

export default function UsersIndex({ users, roles, filters, isSuperAdmin, currentUserId }: UsersPageProps) {
    const { t } = useTranslation();
    const page = usePage();
    const flash = (page.props as unknown as UsersPageProps).flash;
    const canDeactivateUsers = Boolean(
        (page.props as { auth?: { can_deactivate_users?: boolean } }).auth?.can_deactivate_users,
    );
    const auth = (page.props as { auth?: { can_create_users?: boolean; can_update_users?: boolean } }).auth;
    const canCreateUsers = Boolean(auth?.can_create_users);
    const canUpdateUsers = Boolean(auth?.can_update_users);
    const invitationUrl = flash?.invitation_url ?? '';
    const [search, setSearch] = useState(filters.search ?? '');
    const [copied, setCopied] = useState(false);

    const {
        data,
        setData,
        post,
        processing,
        errors,
        reset,
    } = useForm({
        name: '',
        username: '',
        email: '',
        role_id: roles[0]?.id.toString() ?? '',
    });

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

    const handleInvitationSubmit = (event: React.FormEvent) => {
        event.preventDefault();

        post('/users/invitations', {
            preserveScroll: true,
            onSuccess: () => {
                reset('name', 'username', 'email');
                setCopied(false);
            },
        });
    };

    const handleCopyInvitation = async () => {
        if (!invitationUrl) return;

        try {
            await navigator.clipboard.writeText(invitationUrl);
            setCopied(true);
        } catch {
            setCopied(false);
        }
    };


    const handleAccountStatusChange = (user: Employee) => {
        const action = user.is_active ? 'deactivate' : 'reactivate';
        const message = user.is_active
            ? t('Are you sure you want to deactivate this employee account?')
            : t('Are you sure you want to reactivate this employee account?');

        if (!window.confirm(message)) return;

        router.patch(`/users/${user.id}/${action}`, {}, {
            preserveScroll: true,
        });
    };

    const inputClass =
        'w-full rounded-lg border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-900 dark:text-white';
    const labelClass =
        'mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300';

    return (
        <AppLayout title={t('Employees')}>
            <Head title={t('Employees')} />

            <div className="mb-6">
                <h1 className="text-2xl font-bold text-gray-900 dark:text-white">
                    {t('Employees')}
                </h1>
                <p className="mt-1 text-sm text-gray-500">
                    {t('Manage employee accounts')}
                </p>
            </div>

            {canCreateUsers && (
                <div className="mb-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <div className="mb-5">
                    <h2 className="text-lg font-semibold text-gray-900 dark:text-white">
                        {t('Invite Employee')}
                    </h2>
                    <p className="mt-1 text-sm text-gray-500">
                        {t('Create an invitation link for a new employee')}
                    </p>
                </div>

                <form onSubmit={handleInvitationSubmit}>
                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                        <div>
                            <label className={labelClass}>{t('Employee Name')} *</label>
                            <input
                                type="text"
                                value={data.name}
                                onChange={(event) => setData('name', event.target.value)}
                                className={inputClass}
                                required
                            />
                            {errors.name && <p className="mt-1 text-sm text-red-600">{errors.name}</p>}
                        </div>

                        <div>
                            <label className={labelClass}>{t('Username')} *</label>
                            <input
                                type="text"
                                value={data.username}
                                onChange={(event) => setData('username', event.target.value)}
                                className={inputClass}
                                autoComplete="off"
                                required
                            />
                            {errors.username && <p className="mt-1 text-sm text-red-600">{errors.username}</p>}
                        </div>

                        <div>
                            <label className={labelClass}>{t('Email')} *</label>
                            <input
                                type="email"
                                value={data.email}
                                onChange={(event) => setData('email', event.target.value)}
                                className={inputClass}
                                required
                            />
                            {errors.email && <p className="mt-1 text-sm text-red-600">{errors.email}</p>}
                        </div>

                        <div>
                            <label className={labelClass}>{t('Role')} *</label>
                            <select
                                value={data.role_id}
                                onChange={(event) => setData('role_id', event.target.value)}
                                className={inputClass}
                                required
                            >
                                {roles.map((role) => (
                                    <option key={role.id} value={role.id}>
                                        {t(role.name)}
                                    </option>
                                ))}
                            </select>
                            {errors.role_id && <p className="mt-1 text-sm text-red-600">{errors.role_id}</p>}
                        </div>
                    </div>

                    <div className="mt-6 flex justify-end">
                        <button
                            type="submit"
                            disabled={processing || roles.length === 0}
                            className="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {processing ? t('Creating invitation...') : t('Create Invitation')}
                        </button>
                    </div>
                </form>

                {invitationUrl && (
                    <div className="mt-6 rounded-lg border border-green-200 bg-green-50 p-4 dark:border-green-900 dark:bg-green-950/30">
                        <p className="mb-2 text-sm font-semibold text-green-800 dark:text-green-300">
                            {t('Invitation created successfully')}
                        </p>
                        <p className="mb-3 text-sm text-green-700 dark:text-green-400">
                            {t('This link expires in 7 days and can only be used once.')}
                        </p>
                        <div className="flex flex-col gap-2 sm:flex-row">
                            <input
                                type="text"
                                value={invitationUrl}
                                readOnly
                                dir="ltr"
                                className="min-w-0 flex-1 rounded-lg border border-green-300 bg-white px-3 py-2 text-left text-sm text-gray-800 dark:border-green-800 dark:bg-gray-900 dark:text-gray-100"
                            />
                            <button
                                type="button"
                                onClick={handleCopyInvitation}
                                className="rounded-lg bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800"
                            >
                                {copied ? t('Copied') : t('Copy Link')}
                            </button>
                        </div>
                    </div>
                )}
                </div>
            )}
            
            <div className="mb-5">
                <form onSubmit={handleSearch} className="flex max-w-lg gap-2">
                    <input
                        type="text"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder={t('Search employees...')}
                        className={inputClass}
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
                                <th className="px-5 py-4">{t('Actions')}</th>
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
                                        <td className="px-5 py-4">
                                            {user.id !== currentUserId &&
                                                user.primary_role?.slug !== 'super-admin' &&
                                                (isSuperAdmin || user.primary_role?.slug !== 'admin') && (
                                                    <div className="flex flex-wrap items-center gap-2">
{canUpdateUsers && (
                                                        <>
                                                        <Link
                                                            href={`/users/${user.id}/permissions`}
                                                            className="inline-flex items-center rounded-lg border border-violet-200 px-3 py-1.5 text-sm font-medium text-violet-700 transition hover:bg-violet-50 dark:border-violet-900 dark:text-violet-300 dark:hover:bg-violet-950/40"
                                                        >
                                                            {t('View Permissions')}
                                                        </Link>
                                                        <Link
                                                            href={`/users/${user.id}/edit`}
                                                            className="inline-flex items-center rounded-lg border border-blue-200 px-3 py-1.5 text-sm font-medium text-blue-700 transition hover:bg-blue-50 dark:border-blue-900 dark:text-blue-300 dark:hover:bg-blue-950/40"
                                                        >
                                                            {t('Edit')}
                                                        </Link>
                                                        </>
                                                        )}
                                                        {canDeactivateUsers && (
                                                            <button
                                                                type="button"
                                                                onClick={() => handleAccountStatusChange(user)}
                                                                className={`inline-flex items-center rounded-lg border px-3 py-1.5 text-sm font-medium transition ${
                                                                    user.is_active
                                                                        ? 'border-red-200 text-red-700 hover:bg-red-50 dark:border-red-900 dark:text-red-300 dark:hover:bg-red-950/40'
                                                                        : 'border-green-200 text-green-700 hover:bg-green-50 dark:border-green-900 dark:text-green-300 dark:hover:bg-green-950/40'
                                                                }`}
                                                            >
                                                                {user.is_active ? t('Deactivate') : t('Reactivate')}
                                                            </button>
                                                        )}
                                                    </div>
                                                )}
                                        </td>
                                    </tr>
                                ))
                            ) : (
                                <tr>
                                    <td colSpan={7} className="px-5 py-12 text-center text-gray-500">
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
