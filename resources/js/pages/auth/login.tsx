import { Head, useForm, usePage } from '@inertiajs/react';
import { useTranslation } from '../../hooks/use-translation';

type LoginForm = {
    username: string;
    password: string;
    remember: boolean;
};

export default function Login() {
    const { t, direction } = useTranslation();
    const page = usePage();
    const success = (page.props as { flash?: { success?: string } }).flash?.success;
    const { data, setData, post, processing, errors } = useForm<LoginForm>({
        username: '',
        password: '',
        remember: false,
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        post('/login');
    };

    const inputClass =
        'w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm text-gray-900 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-900 dark:text-white';

    return (
        <>
            <Head title={t('Login')} />
            <main
                dir={direction}
                className="flex min-h-screen items-center justify-center bg-gray-100 px-4 py-10 dark:bg-gray-950"
            >
                <div className="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-8 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <div className="mb-8 text-center">
                        <div className="mb-3 text-3xl">🛍️</div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">
                            AI Commerce
                        </h1>
                        <p className="mt-2 text-sm text-gray-500 dark:text-gray-400">
                            {t('Sign in to your account')}
                        </p>
                    </div>

                    {success && (
                        <div className="mb-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950/30 dark:text-green-300">
                            {t(success)}
                        </div>
                    )}

                    <form onSubmit={submit} className="space-y-5">
                        <div>
                            <label className="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                {t('Username')}
                            </label>
                            <input
                                autoFocus
                                autoComplete="username"
                                className={inputClass}
                                value={data.username}
                                onChange={(event) => setData('username', event.target.value)}
                            />
                            {errors.username && (
                                <p className="mt-1.5 text-sm text-red-600">{errors.username}</p>
                            )}
                        </div>

                        <div>
                            <label className="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                {t('Password')}
                            </label>
                            <input
                                type="password"
                                autoComplete="current-password"
                                className={inputClass}
                                value={data.password}
                                onChange={(event) => setData('password', event.target.value)}
                            />
                            {errors.password && (
                                <p className="mt-1.5 text-sm text-red-600">{errors.password}</p>
                            )}
                        </div>

                        <label className="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                            <input
                                type="checkbox"
                                checked={data.remember}
                                onChange={(event) => setData('remember', event.target.checked)}
                                className="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                            />
                            {t('Remember me')}
                        </label>

                        <button
                            type="submit"
                            disabled={processing}
                            className="w-full rounded-lg bg-blue-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {processing ? t('Signing in...') : t('Login')}
                        </button>
                    </form>
                </div>
            </main>
        </>
    );
}
