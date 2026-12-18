import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '../../layouts/app-layout';
import { useTranslation } from '../../hooks/use-translation';

interface RoleInfo {
    id: number;
    name: string;
    slug: string;
    is_system: boolean;
}
interface PermissionRecord {
    id: number;
    name: string;
    module: string;
    action: string;
    description: string | null;
    effect: 'allow' | 'deny' | null;
    is_sensitive: boolean;
}
interface Props {
    role: RoleInfo;
    permissions: PermissionRecord[];
    isSuperAdmin: boolean;
}

export default function RolePermissions({ role, permissions, isSuperAdmin }: Props) {
    const { t } = useTranslation();
    const form = useForm({
        permissions: permissions
            .filter((permission) => permission.effect !== null)
            .map((permission) => ({ id: permission.id, effect: permission.effect as 'allow' | 'deny' })),
    });

    const selectedEffect = (permissionId: number) =>
        form.data.permissions.find((rule) => rule.id === permissionId)?.effect ?? '';

    const setEffect = (permissionId: number, effect: string) => {
        const remaining = form.data.permissions.filter((rule) => rule.id !== permissionId);
        if (effect === 'allow' || effect === 'deny') {
            form.setData('permissions', [...remaining, { id: permissionId, effect }]);
        } else {
            form.setData('permissions', remaining);
        }
    };

    const groups = permissions.reduce<Record<string, PermissionRecord[]>>((result, permission) => {
        (result[permission.module] ??= []).push(permission);
        return result;
    }, {});

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.put(`/roles/${role.id}/permissions`, { preserveScroll: true });
    };

    return (
        <AppLayout title={t('Manage Role Permissions')}>
            <Head title={t('Manage Role Permissions')} />
            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <Link href="/roles" className="text-sm font-medium text-blue-600 hover:text-blue-700 dark:text-blue-400">
                            ← {t('Back to Roles')}
                        </Link>
                        <h1 className="mt-2 text-2xl font-bold text-gray-900 dark:text-white">{t('Manage Role Permissions')}</h1>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            {role.name} <span className="font-mono">({role.slug})</span>
                            {role.is_system ? ` · ${t('System Role')}` : ` · ${t('Custom Role')}`}
                        </p>
                    </div>
                    <button type="button" onClick={() => form.put(`/roles/${role.id}/permissions`, { preserveScroll: true })} disabled={form.processing}
                        className="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:opacity-60">
                        {form.processing ? t('Saving...') : t('Save Permissions')}
                    </button>
                </div>

                <div className="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-200">
                    <p className="font-semibold">{t('Permission Rules')}</p>
                    <p className="mt-1">{t('Allow grants this permission. Deny explicitly blocks it. Not Set removes this role rule.')}</p>
                    <p className="mt-1">{t('Direct user permissions take priority; among role rules, any Deny overrides Allow.')}</p>
                </div>

                {!isSuperAdmin && (
                    <div className="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                        {t('Only Super Admin can change sensitive permissions such as granting or revoking permissions.')}
                    </div>
                )}

                <form onSubmit={submit} className="space-y-5">
                    {Object.entries(groups).map(([module, items]) => (
                        <section key={module} className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                            <div className="border-b border-gray-200 bg-gray-50 px-5 py-4 dark:border-gray-800 dark:bg-gray-950">
                                <h2 className="font-semibold capitalize text-gray-900 dark:text-white">{t(module)}</h2>
                            </div>
                            <div className="divide-y divide-gray-100 dark:divide-gray-800">
                                {items.map((permission) => (
                                    <div key={permission.id} className="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                                        <div>
                                            <p className="font-medium text-gray-900 dark:text-white">{t(permission.action)}</p>
                                            <p className="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{permission.name}</p>
                                        </div>
                                        <select value={selectedEffect(permission.id)}
                                            onChange={(event) => setEffect(permission.id, event.target.value)}
                                            disabled={permission.is_sensitive && !isSuperAdmin}
                                            title={permission.is_sensitive && !isSuperAdmin ? t('Only Super Admin can change this permission.') : undefined}
                                            className="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 sm:w-44 disabled:cursor-not-allowed disabled:opacity-60 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                                            <option value="">{t('Not Set')}</option>
                                            <option value="allow">{t('Allow')}</option>
                                            <option value="deny">{t('Deny')}</option>
                                        </select>
                                    </div>
                                ))}
                            </div>
                        </section>
                    ))}
                    <div className="flex justify-end">
                        <button type="submit" disabled={form.processing}
                            className="rounded-lg bg-blue-600 px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:opacity-60">
                            {form.processing ? t('Saving...') : t('Save Permissions')}
                        </button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
