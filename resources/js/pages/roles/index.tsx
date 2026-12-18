import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { useForm } from '@inertiajs/react';
import AppLayout from '../../layouts/app-layout';
import { useTranslation } from '../../hooks/use-translation';

interface RoleRecord {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    is_system: boolean;
    users_count: number;
    primary_users_count: number;
    permissions_count: number;
}
interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}
interface RolesPageProps {
    roles: {
        data: RoleRecord[];
        links: PaginationLink[];
        from: number | null;
        to: number | null;
        total: number;
    };
    filters: { search: string };
    summary: { total: number; system: number; custom: number };
    auth: { can_create_roles?: boolean; can_update_roles?: boolean; can_delete_roles?: boolean };
}

export default function RolesIndex({ roles, filters, summary, auth }: RolesPageProps) {
    const { t } = useTranslation();
    const [search, setSearch] = useState(filters.search);
    const roleForm = useForm({ name: '', description: '' });


    const [editingRoleId, setEditingRoleId] = useState<number | null>(null);
    const editRoleForm = useForm({ name: '', description: '' });

    const startEditingRole = (role: RoleRecord) => {
        setEditingRoleId(role.id);
        editRoleForm.setData({
            name: role.name,
            description: role.description ?? '',
        });
        editRoleForm.clearErrors();
    };

    const cancelEditingRole = () => {
        setEditingRoleId(null);
        editRoleForm.reset();
        editRoleForm.clearErrors();
    };

    const deleteRole = (role: RoleRecord) => {
        if (!window.confirm(t('Are you sure you want to delete this custom role?'))) return;

        router.delete('/roles/' + role.id, { preserveScroll: true });
    };

    const updateRole = (event: React.FormEvent) => {
        event.preventDefault();
        if (editingRoleId === null) return;

        editRoleForm.put('/roles/' + editingRoleId, {
            preserveScroll: true,
            onSuccess: () => cancelEditingRole(),
        });
    };

    const createRole = (event: React.FormEvent) => {
        event.preventDefault();
        roleForm.post('/roles', {
            preserveScroll: true,
            onSuccess: () => roleForm.reset(),
        });
    };

    const handleSearch = (event: React.FormEvent) => {
        event.preventDefault();
        router.get('/roles', { search }, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const cards = [
        { label: 'Total Roles', value: summary.total, icon: '🛡️' },
        { label: 'System Roles', value: summary.system, icon: '🔒' },
        { label: 'Custom Roles', value: summary.custom, icon: '⚙️' },
    ];

    return (
        <AppLayout title={t('Roles')}>
            <Head title={t('Roles')} />
            <div className="space-y-6">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white">{t('Roles')}</h1>
                    <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">{t('Manage system and custom roles')}</p>
                </div>

                {auth?.can_create_roles && (
                    <section className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                        <div className="mb-4">
                            <h2 className="text-lg font-semibold text-gray-900 dark:text-white">{t('Create Custom Role')}</h2>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">{t('Add a role for a specific job or responsibility.')}</p>
                        </div>
                        <form onSubmit={createRole} className="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label htmlFor="role-name" className="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">{t('Role Name')}</label>
                                <input id="role-name" value={roleForm.data.name} onChange={(event) => roleForm.setData('name', event.target.value)}
                                    className="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 outline-none focus:border-blue-500 dark:border-gray-700 dark:bg-gray-950 dark:text-white"
                                    maxLength={100} required />
                                {roleForm.errors.name && <p className="mt-1 text-sm text-red-600">{roleForm.errors.name}</p>}
                            </div>
                            <div>
                                <label htmlFor="role-description" className="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">{t('Description')}</label>
                                <input id="role-description" value={roleForm.data.description} onChange={(event) => roleForm.setData('description', event.target.value)}
                                    className="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 outline-none focus:border-blue-500 dark:border-gray-700 dark:bg-gray-950 dark:text-white"
                                    maxLength={1000} />
                                {roleForm.errors.description && <p className="mt-1 text-sm text-red-600">{roleForm.errors.description}</p>}
                            </div>
                            <div className="md:col-span-2">
                                <button type="submit" disabled={roleForm.processing}
                                    className="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60">
                                    {roleForm.processing ? t('Creating...') : t('Create Role')}
                                </button>
                            </div>
                        </form>
                    </section>
                )}

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    {cards.map((card) => (
                        <div key={card.label} className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                            <div className="flex items-center justify-between">
                                <p className="text-sm font-medium text-gray-500 dark:text-gray-400">{t(card.label)}</p>
                                <span className="text-xl">{card.icon}</span>
                            </div>
                            <p className="mt-3 text-3xl font-bold text-gray-900 dark:text-white">{card.value.toLocaleString()}</p>
                        </div>
                    ))}
                </div>

                {editingRoleId !== null && (
                    <section className="rounded-xl border border-blue-200 bg-blue-50/60 p-5 shadow-sm dark:border-blue-900 dark:bg-blue-950/30">
                        <div className="mb-4">
                            <h2 className="text-lg font-semibold text-gray-900 dark:text-white">{t('Edit Custom Role')}</h2>
                            <p className="mt-1 text-sm text-gray-600 dark:text-gray-400">{t('Update the role name or description. Existing permission rules and employee assignments will remain unchanged.')}</p>
                        </div>
                        <form onSubmit={updateRole} className="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label htmlFor="edit-role-name" className="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">{t('Role Name')}</label>
                                <input id="edit-role-name" value={editRoleForm.data.name}
                                    onChange={(event) => editRoleForm.setData('name', event.target.value)}
                                    className="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 outline-none focus:border-blue-500 dark:border-gray-700 dark:bg-gray-950 dark:text-white"
                                    maxLength={100} required />
                                {editRoleForm.errors.name && <p className="mt-1 text-sm text-red-600">{editRoleForm.errors.name}</p>}
                            </div>
                            <div>
                                <label htmlFor="edit-role-description" className="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">{t('Description')}</label>
                                <input id="edit-role-description" value={editRoleForm.data.description}
                                    onChange={(event) => editRoleForm.setData('description', event.target.value)}
                                    className="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 outline-none focus:border-blue-500 dark:border-gray-700 dark:bg-gray-950 dark:text-white"
                                    maxLength={1000} />
                                {editRoleForm.errors.description && <p className="mt-1 text-sm text-red-600">{editRoleForm.errors.description}</p>}
                            </div>
                            <div className="flex flex-wrap gap-2 md:col-span-2">
                                <button type="submit" disabled={editRoleForm.processing}
                                    className="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60">
                                    {editRoleForm.processing ? t('Saving...') : t('Save Changes')}
                                </button>
                                <button type="button" onClick={cancelEditingRole}
                                    className="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-100 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                                    {t('Cancel')}
                                </button>
                            </div>
                        </form>
                    </section>
                )}

                <section className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <form onSubmit={handleSearch} className="flex max-w-xl gap-2">
                        <input
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder={t('Search roles...')}
                            className="min-w-0 flex-1 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 outline-none focus:border-blue-500 dark:border-gray-700 dark:bg-gray-950 dark:text-white"
                        />
                        <button type="submit" className="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700">
                            {t('Search')}
                        </button>
                    </form>
                </section>

                <section className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 px-5 py-4 dark:border-gray-800">
                        <h2 className="text-lg font-semibold text-gray-900 dark:text-white">{t('Role List')}</h2>
                        <p className="text-sm text-gray-500 dark:text-gray-400">
                            {roles.from ?? 0}–{roles.to ?? 0} {t('of records')} {roles.total.toLocaleString()}
                        </p>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[760px] text-start text-sm">
                            <thead className="bg-gray-50 text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-950 dark:text-gray-400">
                                <tr>
                                    <th className="px-5 py-3">{t('Role')}</th>
                                    <th className="px-5 py-3">{t('Type')}</th>
                                    <th className="px-5 py-3">{t('Employees')}</th>
                                    <th className="px-5 py-3">{t('Permissions')}</th>
                                    <th className="px-5 py-3">{t('Description')}</th>
                                    {(auth?.can_update_roles || auth?.can_delete_roles) && <th className="px-5 py-3">{t('Actions')}</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
                                {roles.data.map((role) => (
                                    <tr key={role.id} className="align-top hover:bg-gray-50/70 dark:hover:bg-gray-800/40">
                                        <td className="px-5 py-4">
                                            <p className="font-semibold text-gray-900 dark:text-white">{t(role.name)}</p>
                                            <p className="mt-1 font-mono text-xs text-gray-500">{role.slug}</p>
                                        </td>
                                        <td className="px-5 py-4">
                                            <span className={'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ' + (role.is_system
                                                ? 'bg-amber-50 text-amber-700 dark:bg-amber-950 dark:text-amber-300'
                                                : 'bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-300')}>
                                                {role.is_system ? t('System') : t('Custom')}
                                            </span>
                                        </td>
                                        <td className="px-5 py-4 font-semibold text-gray-700 dark:text-gray-300">{role.users_count}</td>
                                        <td className="px-5 py-4 font-semibold text-gray-700 dark:text-gray-300">{role.permissions_count}</td>
                                        <td className="max-w-sm px-5 py-4 text-gray-600 dark:text-gray-400">{role.description ? t(role.description) : '—'}</td>
                                        {(auth?.can_update_roles || auth?.can_delete_roles) && <td className="px-5 py-4">
                                            <div className="flex flex-col items-start gap-2">
                                                {auth?.can_update_roles && <Link href={`/roles/${role.id}/permissions`} className="font-medium text-blue-600 hover:text-blue-700 dark:text-blue-400">{t('Manage Permissions')}</Link>}
                                                {!role.is_system && (
                                                    <>
                                                    {auth?.can_update_roles && (
                                                        <button type="button" onClick={() => startEditingRole(role)}
                                                            className="font-medium text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white">
                                                            {t('Edit')}
                                                        </button>
                                                    )}
                                                    {auth?.can_delete_roles && (
                                                        role.users_count === 0 && role.primary_users_count === 0 ? (
                                                            <button type="button" onClick={() => deleteRole(role)}
                                                                className="font-medium text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300">
                                                                {t('Delete')}
                                                            </button>
                                                        ) : (
                                                            <span className="text-xs text-gray-500 dark:text-gray-400">
                                                                {t('Cannot delete a role assigned to employees.')}
                                                            </span>
                                                        )
                                                    )}
                                                    </>
                                                )}
                                            </div>
                                        </td>}
                                    </tr>
                                ))}
                                {roles.data.length === 0 && (
                                    <tr><td colSpan={auth?.can_update_roles || auth?.can_delete_roles ? 6 : 5} className="px-5 py-12 text-center text-gray-500">{t('No roles found')}</td></tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    {roles.links.length > 3 && (
                        <div className="flex flex-wrap items-center justify-center gap-1 border-t border-gray-200 p-4 dark:border-gray-800">
                            {roles.links.map((link, index) => (
                                <Link key={index} href={link.url ?? '#'} preserveScroll
                                    className={'rounded-lg px-3 py-2 text-sm ' + (link.active
                                        ? 'bg-blue-600 text-white'
                                        : 'border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800')
                                        + (!link.url ? ' pointer-events-none opacity-40' : '')}>
                                    {link.label.replace('&laquo;', '‹').replace('&raquo;', '›')}
                                </Link>
                            ))}
                        </div>
                    )}
                </section>
            </div>
        </AppLayout>
    );
}
