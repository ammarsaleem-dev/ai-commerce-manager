import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '../../layouts/app-layout';
import { useTranslation } from '../../hooks/use-translation';

interface Employee {
    id: number;
    name: string;
    username: string;
    email: string;
    primary_role_id: number | null;
    expires_at: string | null;
}

interface RoleOption {
    id: number;
    name: string;
    slug: string;
}

interface EditEmployeeProps {
    employee: Employee;
    roles: RoleOption[];
}

export default function EditEmployee({ employee, roles }: EditEmployeeProps) {
    const { t } = useTranslation();

    const { data, setData, put, processing, errors } = useForm({
        name: employee.name,
        username: employee.username,
        email: employee.email,
        role_id: employee.primary_role_id?.toString() ?? roles[0]?.id.toString() ?? '',
        expires_at: employee.expires_at ?? '',
    });

    const inputClass =
        'w-full rounded-lg border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-900 dark:text-white';
    const labelClass =
        'mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300';

    const handleSubmit = (event: React.FormEvent) => {
        event.preventDefault();
        put(`/users/${employee.id}`, { preserveScroll: true });
    };

    return (
        <AppLayout title={t('Edit Employee')}>
            <Head title={t('Edit Employee')} />

            <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white">
                        {t('Edit Employee')}
                    </h1>
                    <p className="mt-1 text-sm text-gray-500">
                        {t('Update employee account information')}
                    </p>
                </div>
                <Link
                    href="/users"
                    className="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"
                >
                    {t('Back to Employees')}
                </Link>
            </div>

            <div className="max-w-3xl rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <form onSubmit={handleSubmit} className="space-y-5">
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
                            <label className={labelClass}>{t('Primary Role')} *</label>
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

                        <div className="md:col-span-2">
                            <label className={labelClass}>{t('Account Expiration')}</label>
                            <input
                                type="datetime-local"
                                value={data.expires_at}
                                onChange={(event) => setData('expires_at', event.target.value)}
                                className={inputClass}
                            />
                            <p className="mt-1 text-xs text-gray-500">
                                {t('Leave empty for no expiration date')}
                            </p>
                            {errors.expires_at && <p className="mt-1 text-sm text-red-600">{errors.expires_at}</p>}
                        </div>
                    </div>

                    <div className="flex flex-wrap justify-end gap-3 border-t border-gray-100 pt-5 dark:border-gray-800">
                        <Link
                            href="/users"
                            className="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-100 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"
                        >
                            {t('Cancel')}
                        </Link>
                        <button
                            type="submit"
                            disabled={processing || roles.length === 0}
                            className="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {processing ? t('Saving...') : t('Save Changes')}
                        </button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
