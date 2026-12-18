import { Head, Link, router, usePage } from '@inertiajs/react';
import { useTranslation } from '../hooks/use-translation';

interface AppLayoutProps {
    title: string;
    children: React.ReactNode;
}

export default function AppLayout({ title, children }: AppLayoutProps) {
    const { t, locale, direction } = useTranslation();
    const page = usePage();
    const currentUrl = page.url;
    const props = page.props as {
        auth?: {
            user?: {
                name?: string;
                username?: string;
            } | null;
            can_view_activity_logs?: boolean;
            can_view_roles?: boolean;
        };
        flash?: { success?: string };
    };
    const user = props.auth?.user;
    const flash = props.flash;
    const displayName = user?.name?.trim() || user?.username || 'User';
    const initials = displayName
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join('');
    const menuItems = [
        { label: 'Dashboard', icon: '📊' },
        { label: 'Products', icon: '📦' },
        { label: 'Categories', icon: '🗂️' },
        { label: 'Suppliers', icon: '🏭' },
        { label: 'Delivery Companies', icon: '🚚' },
        { label: 'Delivery Rates', icon: '💰' },
        { label: 'Customers', icon: '👥' },
        { label: 'Orders', icon: '🛒' },
        { label: 'Shipments', icon: '🚚' },
        { label: 'Reports', icon: '📈' },
        { label: 'Employees', icon: '🧑‍💼' },
        ...(props.auth?.can_view_roles ? [{ label: 'Roles', icon: '🛡️' }] : []),
        ...(props.auth?.can_view_activity_logs ? [{ label: 'Activity Log', icon: '📋' }] : []),
        { label: 'Settings', icon: '⚙️' },
    ];

    const switchLanguage = () => {
        router.post(`/language/${locale === 'ar' ? 'en' : 'ar'}`);
    };

    return (
        <>
            <Head title={title} />

            <div
                dir={direction}
                className="flex min-h-screen bg-gray-100 text-gray-800 dark:bg-gray-950 dark:text-gray-100"
            >
                <aside className="w-64 shrink-0 border-e border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
                    <h1 className="mb-8 text-xl font-bold text-blue-600">
                        AI Commerce
                    </h1>

                    <nav className="space-y-2">
                        {menuItems.map((item) => {
                            const menuRoutes: Record<string, string> = {
                                Dashboard: '/dashboard',
                                Products: '/products',
                                Categories: '/categories',
                                Suppliers: '/suppliers',
                                'Delivery Companies': '/delivery-companies',
                                'Delivery Rates': '/delivery-rates',
                                Customers: '/customers',
                                Orders: '/orders',
                                Employees: '/users',
                                'Activity Log': '/activity-logs',
                                Roles: '/roles',
                            };
                            const href = menuRoutes[item.label] ?? null;

                            const isActive = href !== null &&
                                (currentUrl === href || currentUrl.startsWith(`${href}/`));

                            const className = `flex items-center gap-3 rounded-lg px-3 py-3 text-sm transition ${isActive
                                ? 'bg-blue-50 text-blue-600 dark:bg-gray-800'
                                : 'hover:bg-blue-50 hover:text-blue-600 dark:hover:bg-gray-800'
                                }`;

                            if (href) {
                                return (
                                    <Link key={item.label} href={href} className={className}>
                                        <span>{item.icon}</span>
                                        <span>{t(item.label)}</span>
                                    </Link>
                                );
                            }

                            return (
                                <div key={item.label} className={`${className} cursor-not-allowed text-gray-400`}>
                                    <span>{item.icon}</span>
                                    <span>{t(item.label)}</span>
                                </div>
                            );
                        })}
                    </nav>
                </aside>

                <main className="min-w-0 flex-1">
                    <header className="sticky top-0 z-20 flex min-h-20 flex-wrap items-center justify-between gap-4 border-b border-gray-200 bg-white/95 px-4 py-3 backdrop-blur sm:px-6 dark:border-gray-800 dark:bg-gray-900/95">
                        <div className="min-w-0">
                            <p className="text-xs font-medium uppercase tracking-wider text-gray-400">{t('Workspace')}</p>
                            <h2 className="truncate text-lg font-bold text-gray-900 dark:text-white">{title}</h2>
                        </div>

                        <div className="flex flex-wrap items-center gap-2 sm:gap-3">
                            {user && (
                                <details className="group relative">
                                    <summary
                                        className="flex cursor-pointer list-none items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 py-1.5 ps-2 pe-3 transition hover:border-blue-200 hover:bg-blue-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 dark:border-gray-700 dark:bg-gray-800/70 dark:hover:border-gray-600 dark:hover:bg-gray-800 [&::-webkit-details-marker]:hidden"
                                        aria-label={t('User menu')}
                                    >
                                        <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-blue-600 to-indigo-600 text-sm font-bold text-white shadow-sm">
                                            {initials || 'U'}
                                        </div>
                                        <div className="min-w-0 text-start">
                                            <p className="max-w-36 truncate text-sm font-bold text-gray-900 dark:text-white sm:max-w-48">
                                                {displayName}
                                            </p>
                                            <p className="max-w-36 truncate text-xs text-gray-500 dark:text-gray-400 sm:max-w-48">
                                                @{user.username}
                                            </p>
                                        </div>
                                        <svg viewBox="0 0 20 20" fill="currentColor" className="h-4 w-4 shrink-0 text-gray-400 transition group-open:rotate-180">
                                            <path fillRule="evenodd" d="M5.22 7.47a.75.75 0 011.06 0L10 11.19l3.72-3.72a.75.75 0 111.06 1.06l-4.25 4.25a.75.75 0 01-1.06 0L5.22 8.53a.75.75 0 010-1.06z" clipRule="evenodd" />
                                        </svg>
                                    </summary>

                                    <div className="absolute end-0 top-full z-30 mt-2 w-64 overflow-hidden rounded-2xl border border-gray-200 bg-white p-2 shadow-xl ring-1 ring-black/5 dark:border-gray-700 dark:bg-gray-900 dark:ring-white/10">
                                        <div className="border-b border-gray-100 px-3 py-2.5 dark:border-gray-800">
                                            <p className="truncate text-sm font-semibold text-gray-900 dark:text-white">{displayName}</p>
                                            <p className="truncate text-xs text-gray-500 dark:text-gray-400">@{user.username}</p>
                                        </div>
                                        <Link
                                            href="/account/password"
                                            className={`mt-2 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition ${
                                                currentUrl.startsWith('/account/password')
                                                    ? 'bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300'
                                                    : 'text-gray-700 hover:bg-gray-50 hover:text-blue-700 dark:text-gray-200 dark:hover:bg-gray-800'
                                            }`}
                                        >
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" className="h-5 w-5 shrink-0">
                                                <rect x="4" y="10" width="16" height="11" rx="2" />
                                                <path strokeLinecap="round" strokeLinejoin="round" d="M8 10V7a4 4 0 118 0v3" />
                                            </svg>
                                            <span>{t('Change Password')}</span>
                                        </Link>
                                        <button
                                            type="button"
                                            onClick={() => router.post('/logout')}
                                            className="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-start text-sm font-medium text-red-600 transition hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950/40"
                                        >
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" className="h-5 w-5 shrink-0">
                                                <path strokeLinecap="round" strokeLinejoin="round" d="M10 17l5-5-5-5m5 5H3m9-9h6a2 2 0 012 2v14a2 2 0 01-2 2h-6" />
                                            </svg>
                                            <span>{t('Logout')}</span>
                                        </button>
                                    </div>
                                </details>
                            )}

                            <button
                                type="button"
                                onClick={switchLanguage}
                                className="h-11 rounded-xl border border-gray-200 bg-white px-3 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"
                            >
                                {locale === 'ar' ? 'English' : 'العربية'}
                            </button>
                        </div>
                    </header>

                    <section className="p-4 sm:p-6">
                        {flash?.success && (
                            <div className="mb-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-300" role="status">
                                {t(flash.success)}
                            </div>
                        )}
                        {children}
                    </section>
                </main>
            </div>
        </>
    );
}
