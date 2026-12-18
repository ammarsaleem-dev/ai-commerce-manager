import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '../../layouts/app-layout';
import { useTranslation } from '../../hooks/use-translation';

type Effect = 'allow' | 'deny' | null;
type EditableEffect = 'allow' | 'deny' | 'not_set';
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
interface PermissionInput {
    id: number;
    effect: EditableEffect;
    expires_at: string | null;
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

function toLocalDateTime(timestamp: string): string {
    const date = new Date(timestamp);

    if (Number.isNaN(date.getTime())) return '';

    const localDate = new Date(date.getTime() - date.getTimezoneOffset() * 60_000);

    return localDate.toISOString().slice(0, 16);
}

export default function EmployeePermissions({ employee, permissions }: Props) {
    const { t } = useTranslation();
    const { data, setData, put, transform, processing, errors } = useForm<{ permissions: PermissionInput[] }>({
        permissions: permissions.map((permission) => ({
            id: permission.id,
            effect: permission.direct_effect ?? 'not_set',
            expires_at: permission.direct_expires_at ? toLocalDateTime(permission.direct_expires_at) : '',
        })),
    });

    const groups = permissions.reduce<Record<string, PermissionRecord[]>>((result, permission) => {
        (result[permission.module] ??= []).push(permission);
        return result;
    }, {});

    const updateRule = (id: number, field: 'effect' | 'expires_at', value: string) => {
        setData('permissions', data.permissions.map((rule) => {
            if (rule.id !== id) return rule;

            if (field === 'effect') {
                const effect = value as EditableEffect;

                return {
                    ...rule,
                    effect,
                    expires_at: effect === 'not_set' ? '' : rule.expires_at,
                };
            }

            return { ...rule, expires_at: value };
        }));
    };

    const handleSubmit = (event: React.FormEvent) => {
        event.preventDefault();
        transform((formData) => ({
            ...formData,
            permissions: formData.permissions.map((rule) => ({
                ...rule,
                expires_at: rule.expires_at ? new Date(rule.expires_at).toISOString() : null,
            })),
        }));
        put(`/users/${employee.id}/permissions`, { preserveScroll: true });
    };

    const badge = (effect: string | null) => {
        const styles = effect === 'allow'
            ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300'
            : effect === 'deny'
                ? 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300'
                : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300';
        const label = effect === 'allow' ? 'Allow' : effect === 'deny' ? 'Deny' : 'Not Set';
        return <span className={`rounded-full px-2.5 py-1 text-xs font-semibold ${styles}`}>{t(label)}</span>;
    };

    const inputClass = 'w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-900 dark:text-white';

    return (
        <AppLayout title={t('Employee Permissions')}>
            <Head title={t('Employee Permissions')} />
            <form onSubmit={handleSubmit} className="space-y-6">
                <div>
                    <Link href="/users" className="text-sm font-medium text-blue-600 hover:text-blue-700 dark:text-blue-400">
                        ← {t('Back to Employees')}
                    </Link>
                    <h1 className="mt-3 text-2xl font-bold text-gray-900 dark:text-white">{t('Employee Permissions')}</h1>
                    <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">{t('Manage direct and role-based permissions for this employee.')}</p>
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
                    <p className="mt-1">{t('Not Set removes the direct rule and lets assigned roles determine the result.')}</p>
                    <p className="mt-1">{t('Allow requires permissions.assign. Deny and removing a direct rule require permissions.revoke.')}</p>
                </div>

                {Object.entries(groups).map(([module, items]) => (
                    <section key={module} className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                        <div className="border-b border-gray-200 bg-gray-50 px-5 py-4 dark:border-gray-800 dark:bg-gray-950">
                            <h2 className="font-semibold capitalize text-gray-900 dark:text-white">{t(module)}</h2>
                        </div>
                        <div className="divide-y divide-gray-100 dark:divide-gray-800">
                            {items.map((permission) => {
                                const rule = data.permissions.find((item) => item.id === permission.id);
                                return (
                                    <div key={permission.id} className="space-y-3 px-5 py-4">
                                        <div className="flex flex-wrap items-center justify-between gap-3">
                                            <div>
                                                <p className="font-medium text-gray-900 dark:text-white">{t(permission.action)}</p>
                                                <p className="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{permission.name}</p>
                                                {permission.description && <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">{permission.description}</p>}
                                            </div>
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="text-xs text-gray-500">{t('Current Effective Result')}:</span>
                                                {badge(permission.effective_effect)}
                                            </div>
                                        </div>
                                        <div className="grid gap-3 md:grid-cols-2">
                                            <div>
                                                <label className="mb-1.5 block text-xs font-semibold text-gray-600 dark:text-gray-300">{t('Direct Rule')}</label>
                                                <select
                                                    value={rule?.effect ?? 'not_set'}
                                                    onChange={(event) => updateRule(permission.id, 'effect', event.target.value)}
                                                    className={inputClass}
                                                >
                                                    <option value="not_set">{t('Not Set')}</option>
                                                    <option value="allow">{t('Allow')}</option>
                                                    <option value="deny">{t('Deny')}</option>
                                                </select>
                                                {errors[`permissions.${data.permissions.findIndex((item) => item.id === permission.id)}.effect`] && (
                                                    <p className="mt-1 text-xs text-red-600">{errors[`permissions.${data.permissions.findIndex((item) => item.id === permission.id)}.effect`]}</p>
                                                )}
                                            </div>
                                            <div>
                                                <label className="mb-1.5 block text-xs font-semibold text-gray-600 dark:text-gray-300">{t('Optional Expiration')}</label>
                                                <input
                                                    type="datetime-local"
                                                    value={rule?.expires_at ?? ''}
                                                    disabled={!rule || rule.effect === 'not_set'}
                                                    onChange={(event) => updateRule(permission.id, 'expires_at', event.target.value)}
                                                    className={`${inputClass} disabled:cursor-not-allowed disabled:opacity-50`}
                                                />
                                                {errors[`permissions.${data.permissions.findIndex((item) => item.id === permission.id)}.expires_at`] && (
                                                    <p className="mt-1 text-xs text-red-600">{errors[`permissions.${data.permissions.findIndex((item) => item.id === permission.id)}.expires_at`]}</p>
                                                )}
                                            </div>
                                        </div>
                                        <div className="rounded-lg bg-gray-50 p-3 dark:bg-gray-950">
                                            <p className="mb-2 text-xs font-semibold text-gray-500 dark:text-gray-400">{t('Role Rules')}</p>
                                            {permission.role_rules.length ? (
                                                <div className="flex flex-wrap gap-2">
                                                    {permission.role_rules.map((roleRule) => (
                                                        <span key={roleRule.id} className="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-2 py-1 text-xs dark:border-gray-700 dark:bg-gray-900">
                                                            <span>{roleRule.name}</span>{badge(roleRule.effect)}
                                                        </span>
                                                    ))}
                                                </div>
                                            ) : <span className="text-xs text-gray-500">{t('No role rule')}</span>}
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    </section>
                ))}

                <div className="sticky bottom-4 flex flex-wrap items-center justify-end gap-3 rounded-xl border border-gray-200 bg-white/95 p-4 shadow-lg backdrop-blur dark:border-gray-700 dark:bg-gray-900/95">
                    <Link href="/users" className="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                        {t('Cancel')}
                    </Link>
                    <button
                        type="submit"
                        disabled={processing}
                        className="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {processing ? t('Saving...') : t('Save Direct Permissions')}
                    </button>
                </div>
            </form>
        </AppLayout>
    );
}
