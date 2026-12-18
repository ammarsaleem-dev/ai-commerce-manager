import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '../../layouts/app-layout';
import { useTranslation } from '../../hooks/use-translation';

interface PasswordForm {
    current_password: string;
    password: string;
    password_confirmation: string;
}

export default function ChangePassword() {
    const { t } = useTranslation();
    const { data, setData, put, processing, errors, reset } = useForm<PasswordForm>({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const inputClass =
        'w-full rounded-lg border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-900 dark:text-white';
    const labelClass = 'mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300';

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        put('/account/password', {
            preserveScroll: true,
            onSuccess: () => reset(),
        });
    };

    return (
        <AppLayout title={t('Change Password')}>
            <Head title={t('Change Password')} />

            <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white">{t('Change Password')}</h1>
                    <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        {t('Update your account password securely.')}
                    </p>
                </div>
                <Link
                    href="/dashboard"
                    className="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"
                >
                    {t('Back to Dashboard')}
                </Link>
            </div>

            <div className="max-w-2xl rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <form onSubmit={submit} className="space-y-5">
                    <div>
                        <label className={labelClass}>{t('Current Password')} *</label>
                        <input
                            type="password"
                            autoComplete="current-password"
                            value={data.current_password}
                            onChange={(event) => setData('current_password', event.target.value)}
                            className={inputClass}
                            required
                        />
                        {errors.current_password && <p className="mt-1 text-sm text-red-600">{errors.current_password}</p>}
                    </div>

                    <div>
                        <label className={labelClass}>{t('New Password')} *</label>
                        <input
                            type="password"
                            autoComplete="new-password"
                            value={data.password}
                            onChange={(event) => setData('password', event.target.value)}
                            className={inputClass}
                            required
                        />
                        {errors.password && <p className="mt-1 text-sm text-red-600">{errors.password}</p>}
                    </div>

                    <div>
                        <label className={labelClass}>{t('Confirm New Password')} *</label>
                        <input
                            type="password"
                            autoComplete="new-password"
                            value={data.password_confirmation}
                            onChange={(event) => setData('password_confirmation', event.target.value)}
                            className={inputClass}
                            required
                        />
                    </div>

                    <div className="rounded-lg bg-blue-50 p-4 text-sm text-blue-800 dark:bg-blue-950 dark:text-blue-200">
                        {t('Password policy reminder')}
                    </div>

                    <div className="flex justify-end border-t border-gray-100 pt-5 dark:border-gray-800">
                        <button
                            type="submit"
                            disabled={processing}
                            className="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {processing ? t('Saving...') : t('Update Password')}
                        </button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
