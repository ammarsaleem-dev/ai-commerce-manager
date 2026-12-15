import { Head, useForm } from '@inertiajs/react';
import { useTranslation } from '../../hooks/use-translation';

interface Invitation {
    name: string;
    username: string;
    email: string;
    role: string;
}

interface AcceptInvitationProps {
    invitation: Invitation;
}

interface PasswordForm {
    password: string;
    password_confirmation: string;
}

export default function AcceptInvitation({ invitation }: AcceptInvitationProps) {
    const { t, direction } = useTranslation();
    const { data, setData, post, processing, errors } = useForm<PasswordForm>({
        password: '',
        password_confirmation: '',
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        post('/invitations/' + window.location.pathname.split('/').pop());
    };

    const inputClass =
        'w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm text-gray-900 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-900 dark:text-white';

    return (
        <>
            <Head title={t('Accept Employee Invitation')} />
            <main
                dir={direction}
                className="flex min-h-screen items-center justify-center bg-gray-100 px-4 py-10 dark:bg-gray-950"
            >
                <div className="w-full max-w-lg rounded-2xl border border-gray-200 bg-white p-8 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <div className="mb-8 text-center">
                        <div className="mb-3 text-3xl">🛍️</div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">
                            {t('Accept Employee Invitation')}
                        </h1>
                        <p className="mt-2 text-sm text-gray-500 dark:text-gray-400">
                            {t('Set a password to activate your employee account.')}
                        </p>
                    </div>

                    <div className="mb-6 space-y-3 rounded-xl bg-gray-50 p-4 text-sm dark:bg-gray-800">
                        <div className="flex justify-between gap-4">
                            <span className="text-gray-500 dark:text-gray-400">{t('Employee Name')}</span>
                            <span className="font-medium text-gray-900 dark:text-white">{invitation.name}</span>
                        </div>
                        <div className="flex justify-between gap-4">
                            <span className="text-gray-500 dark:text-gray-400">{t('Username')}</span>
                            <span dir="ltr" className="font-medium text-gray-900 dark:text-white">{invitation.username}</span>
                        </div>
                        <div className="flex justify-between gap-4">
                            <span className="text-gray-500 dark:text-gray-400">{t('Email')}</span>
                            <span dir="ltr" className="font-medium text-gray-900 dark:text-white">{invitation.email}</span>
                        </div>
                        <div className="flex justify-between gap-4">
                            <span className="text-gray-500 dark:text-gray-400">{t('Role')}</span>
                            <span className="font-medium text-gray-900 dark:text-white">{t(invitation.role)}</span>
                        </div>
                    </div>

                    <form onSubmit={submit} className="space-y-5">
                        <div>
                            <label className="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                {t('Create Password')} *
                            </label>
                            <input
                                type="password"
                                autoComplete="new-password"
                                value={data.password}
                                onChange={(event) => setData('password', event.target.value)}
                                className={inputClass}
                                required
                            />
                            {errors.password && <p className="mt-1.5 text-sm text-red-600">{errors.password}</p>}
                        </div>

                        <div>
                            <label className="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                {t('Confirm Password')} *
                            </label>
                            <input
                                type="password"
                                autoComplete="new-password"
                                value={data.password_confirmation}
                                onChange={(event) => setData('password_confirmation', event.target.value)}
                                className={inputClass}
                                required
                            />
                        </div>

                        <button
                            type="submit"
                            disabled={processing}
                            className="w-full rounded-lg bg-blue-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {processing ? t('Setting up account...') : t('Accept Invitation')}
                        </button>
                    </form>
                </div>
            </main>
        </>
    );
}
