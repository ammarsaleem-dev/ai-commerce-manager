import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../../layouts/app-layout';
import { useTranslation } from '../../hooks/use-translation';

interface PasswordForm {
    current_password: string;
    password: string;
    password_confirmation: string;
}

function EyeIcon({ visible }: { visible: boolean }) {
    return visible ? (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" className="h-5 w-5">
            <path strokeLinecap="round" strokeLinejoin="round" d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8" />
            <path strokeLinecap="round" strokeLinejoin="round" d="M9.9 5.2A10.8 10.8 0 0112 5c5 0 8.5 4.5 9.5 7-.4 1.1-1.3 2.5-2.7 3.7M6.2 6.2C3.9 7.7 2.7 10 2.5 12c.6 1.6 2.2 4 5.1 5.8A10 10 0 0012 19c1.2 0 2.3-.2 3.3-.6" />
        </svg>
    ) : (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" className="h-5 w-5">
            <path strokeLinecap="round" strokeLinejoin="round" d="M2.5 12S6 5 12 5s9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7z" />
            <circle cx="12" cy="12" r="2.5" />
        </svg>
    );
}

export default function ChangePassword() {
    const { t, direction } = useTranslation();
    const [visibleFields, setVisibleFields] = useState<Record<string, boolean>>({});
    const { data, setData, put, processing, errors, reset } = useForm<PasswordForm>({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const fields: { key: keyof PasswordForm; label: string; autoComplete: string; placeholder: string }[] = [
        { key: 'current_password', label: t('Current Password'), autoComplete: 'current-password', placeholder: t('Enter your current password') },
        { key: 'password', label: t('New Password'), autoComplete: 'new-password', placeholder: t('Create a strong new password') },
        { key: 'password_confirmation', label: t('Confirm New Password'), autoComplete: 'new-password', placeholder: t('Enter the new password again') },
    ];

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

            <div className="mx-auto max-w-5xl">
                <div className="mb-7 flex flex-wrap items-center justify-between gap-4">
                    <div className="flex items-center gap-4">
                        <div className="flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-600 text-white shadow-lg shadow-blue-600/20">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" className="h-7 w-7">
                                <rect x="4" y="10" width="16" height="11" rx="2" />
                                <path strokeLinecap="round" strokeLinejoin="round" d="M8 10V7a4 4 0 118 0v3m-4 4v3" />
                            </svg>
                        </div>
                        <div>
                            <h1 className="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">{t('Change Password')}</h1>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">{t('Update your account password securely.')}</p>
                        </div>
                    </div>
                    <Link
                        href="/dashboard"
                        className="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-sm transition hover:border-gray-300 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" className="h-4 w-4">
                            <path strokeLinecap="round" strokeLinejoin="round" d={direction === 'rtl' ? 'M19 12H5m7 7l-7-7 7-7' : 'M5 12h14m-7-7l7 7-7 7'} />
                        </svg>
                        {t('Back to Dashboard')}
                    </Link>
                </div>

                <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
                    <section className="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                        <div className="border-b border-gray-100 px-6 py-5 dark:border-gray-800 sm:px-8">
                            <h2 className="text-base font-bold text-gray-900 dark:text-white">{t('Password Details')}</h2>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">{t('For your security, confirm your current password first.')}</p>
                        </div>

                        <form onSubmit={submit} className="space-y-5 px-6 py-6 sm:px-8">
                            {fields.map((field, index) => (
                                <div key={field.key}>
                                    <label htmlFor={field.key} className="mb-2 flex items-center gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
                                        <span className="flex h-6 w-6 items-center justify-center rounded-lg bg-gray-100 text-xs font-bold text-gray-500 dark:bg-gray-800 dark:text-gray-400">{index + 1}</span>
                                        {field.label}
                                        <span className="text-red-500">*</span>
                                    </label>
                                    <div className="relative">
                                        <input
                                            id={field.key}
                                            type={visibleFields[field.key] ? 'text' : 'password'}
                                            autoComplete={field.autoComplete}
                                            value={data[field.key]}
                                            onChange={(event) => setData(field.key, event.target.value)}
                                            placeholder={field.placeholder}
                                            className="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-900 outline-none transition placeholder:text-gray-400 hover:border-gray-300 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 dark:border-gray-700 dark:bg-gray-950 dark:text-white dark:placeholder:text-gray-600 dark:hover:border-gray-600 dark:focus:bg-gray-950"
                                            required
                                            aria-invalid={Boolean(errors[field.key])}
                                        />
                                        <button
                                            type="button"
                                            onClick={() => setVisibleFields((current) => ({ ...current, [field.key]: !current[field.key] }))}
                                            className="absolute inset-y-0 end-3 flex items-center text-gray-400 transition hover:text-gray-700 dark:hover:text-gray-200"
                                            aria-label={visibleFields[field.key] ? t('Hide password') : t('Show password')}
                                        >
                                            <EyeIcon visible={Boolean(visibleFields[field.key])} />
                                        </button>
                                    </div>
                                    {errors[field.key] && <p className="mt-2 text-sm font-medium text-red-600">{errors[field.key]}</p>}
                                </div>
                            ))}

                            <div className="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-5 dark:border-gray-800">
                                <p className="text-xs text-gray-500 dark:text-gray-400">{t('Your password is stored securely using encryption.')}</p>
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-blue-600/20 transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-500/20 disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    {processing ? t('Saving...') : t('Update Password')}
                                    {!processing && <span aria-hidden="true">✓</span>}
                                </button>
                            </div>
                        </form>
                    </section>

                    <aside className="space-y-4">
                        <div className="rounded-2xl border border-blue-100 bg-gradient-to-br from-blue-50 to-indigo-50 p-5 dark:border-blue-900/60 dark:from-blue-950/50 dark:to-indigo-950/30">
                            <div className="mb-4 flex h-11 w-11 items-center justify-center rounded-xl bg-blue-600 text-white shadow-md shadow-blue-600/20">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" className="h-5 w-5">
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M12 3l8 4v5c0 4.5-3.2 7.5-8 9-4.8-1.5-8-4.5-8-9V7l8-4z" />
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M9 12l2 2 4-4" />
                                </svg>
                            </div>
                            <h3 className="font-bold text-gray-900 dark:text-white">{t('Password Security')}</h3>
                            <p className="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-300">{t('Password policy reminder')}</p>
                        </div>

                        <div className="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
                            <h3 className="font-bold text-gray-900 dark:text-white">{t('Security Tips')}</h3>
                            <ul className="mt-3 space-y-3 text-sm leading-6 text-gray-600 dark:text-gray-400">
                                <li className="flex gap-2"><span className="mt-0.5 text-emerald-500">✓</span><span>{t('Use a unique password that you do not use elsewhere.')}</span></li>
                                <li className="flex gap-2"><span className="mt-0.5 text-emerald-500">✓</span><span>{t('Never share your password with anyone.')}</span></li>
                                <li className="flex gap-2"><span className="mt-0.5 text-emerald-500">✓</span><span>{t('Avoid using personal information in your password.')}</span></li>
                            </ul>
                        </div>
                    </aside>
                </div>
            </div>
        </AppLayout>
    );
}
