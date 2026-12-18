import { Head, Link } from '@inertiajs/react';
import AppLayout from '../../layouts/app-layout';
import { useTranslation } from '../../hooks/use-translation';

type Effect = 'allow' | 'deny' | null;
interface RoleInfo { id: number; name: string; slug: string; }
interface PermissionRecord {
    id: number;
    name: string;
    module: string;
    action: string;
    description: string | null;
    direct_effect: Effect;
    direct_expires_at: string | null;
    role_rules: Array<RoleInfo & { effect: 'allow' | 'deny' }>;
    effective_effect: 'allow' | 'deny' | 'not_set';
    effective_source: 'direct' | 'role' | 'none';
}
interface Props {
    employee: {
        id: number;
        name: string;
        username: string;
        email: string;
        primary_role: RoleInfo | null;
        roles: RoleInfo[];
    };
    permissions: PermissionRecord[];
}

export default function EmployeePermissions({ employee, permissions }: Props) {
    const { t } = useTranslation();
    const groups = permissions.reduce<Record<string, PermissionRecord[]>>((result, permission) => {
        (result[permission.module] ??= []).push(permission);
        return result;
    }, {});
    const badge = (effect: string | null) => {
        const styles = effect === 'allow'
            ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300'
            : effect === 'deny'
                ? 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300'
                : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300';
        const label = effect === 'allow' ? 'Allow' : effect === 'deny' ? 'Deny' : 'Not Set';
        return <span className={`rounded-full px-2.5 py-1 text-xs font-semibold ${styles}`}>{t(label)}</span>;
    };

    return (
        <AppLayout title={t('Employee Permissions')}>
            <Head title={t('Employee Permissions')} />
            <div className="space-y-6">
                <div>
                    <Link href="/users" className="text-sm font-medium text-blue-600 hover:text-blue-700 dark:text-blue-400">
                        ← {t('Back to Employees')}
                    </Link>
                    <h1 className="mt-3 text-2xl font-bold text-gray-900 dark:text-white">{t('Employee Permissions')}</h1>
                    <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">{t('View direct and role-based permissions for this employee.')}</p>
                </div>

                <section className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <div className="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h2 className="text-lg font-semibold text-gray-900 dark:text-white">{employee.name}</h2>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">@{employee.username} · {employee.email}</p>
                        </div>
                        <div className="text-sm text-gray-600 dark:text-gray-300">
                            <span className="font-medium">{t('Primary Role')}:</span> {employee.primary_role?.name ?? '—'}
                        </div>
                    </div>
                    <div className="mt-4 flex flex-wrap items-center gap-2">
                        <span className="text-sm font-medium text-gray-600 dark:text-gray-300">{t('Assigned Roles')}:</span>
                        {employee.roles.length ? employee.roles.map((role) => (
                            <span key={role.id} className="rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700 dark:bg-blue-950/50 dark:text-blue-300">{role.name}</span>
                        )) : <span className="text-sm text-gray-500">—</span>}
                    </div>
                </section>

                <div className="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-200">
                    <p className="font-semibold">{t('Permission Evaluation')}</p>
                    <p className="mt-1">{t('Direct Deny takes priority over Direct Allow. If there is no direct rule, any role Deny overrides role Allow.')}</p>
                    <p className="mt-1">{t('This page is read-only. No permission changes can be made here.')}</p>
                </div>

                {Object.entries(groups).map(([module, items]) => (
                    <section key={module} className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                        <div className="border-b border-gray-200 bg-gray-50 px-5 py-4 dark:border-gray-800 dark:bg-gray-950">
                            <h2 className="font-semibold capitalize text-gray-900 dark:text-white">{t(module)}</h2>
                        </div>
                        <div className="divide-y divide-gray-100 dark:divide-gray-800">
                            {items.map((permission) => (
                                <div key={permission.id} className="space-y-3 px-5 py-4">
                                    <div className="flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <p className="font-medium text-gray-900 dark:text-white">{t(permission.action)}</p>
                                            <p className="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{permission.name}</p>
                                            {permission.description && <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">{permission.description}</p>}
                                        </div>
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="text-xs text-gray-500">{t('Effective')}:</span>
                                            {badge(permission.effective_effect)}
                                        </div>
                                    </div>
                                    <div className="grid gap-3 text-sm md:grid-cols-2">
                                        <div className="rounded-lg bg-gray-50 p-3 dark:bg-gray-950">
                                            <p className="mb-2 text-xs font-semibold text-gray-500 dark:text-gray-400">{t('Direct Permission')}</p>
                                            <div className="flex flex-wrap items-center gap-2">
                                                {badge(permission.direct_effect)}
                                                {permission.direct_expires_at && <span className="text-xs text-gray-500">{t('Expires')}: {new Date(permission.direct_expires_at).toLocaleString()}</span>}
                                            </div>
                                        </div>
                                        <div className="rounded-lg bg-gray-50 p-3 dark:bg-gray-950">
                                            <p className="mb-2 text-xs font-semibold text-gray-500 dark:text-gray-400">{t('Role Permissions')}</p>
                                            {permission.role_rules.length ? (
                                                <div className="flex flex-wrap gap-2">
                                                    {permission.role_rules.map((rule) => (
                                                        <span key={rule.id} className="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-2 py-1 text-xs dark:border-gray-700 dark:bg-gray-900">
                                                            <span>{rule.name}</span>{badge(rule.effect)}
                                                        </span>
                                                    ))}
                                                </div>
                                            ) : <span className="text-xs text-gray-500">{t('No role rule')}</span>}
                                        </div>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </section>
                ))}
            </div>
        </AppLayout>
    );
}
