import { useEffect, useState } from 'react';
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
    const [isDarkMode, setIsDarkMode] = useState(false);

    useEffect(() => {
        setIsDarkMode(document.documentElement.classList.contains('dark'));
    }, []);

    const toggleDarkMode = () => {
        const nextIsDarkMode = !document.documentElement.classList.contains('dark');
        document.documentElement.classList.toggle('dark', nextIsDarkMode);
        localStorage.setItem('ai-commerce-theme', nextIsDarkMode ? 'dark' : 'light');
        setIsDarkMode(nextIsDarkMode);
    };
    const props = page.props as {
        auth?: {
            user?: {
                name?: string;
                username?: string;
            } | null;
            can_view_activity_logs?: boolean;
            can_view_roles?: boolean;
            [permission: string]: boolean | { name?: string; username?: string } | null | undefined;
        };
        flash?: { success?: string; error?: string };
    };
    const user = props.auth?.user;
    const flash = props.flash;
    const menuPermissions: Record<string, string> = {
        Dashboard: 'can_view_dashboard',
        Products: 'can_view_products',
        Categories: 'can_view_categories',
        Suppliers: 'can_view_suppliers',
        'Delivery Companies': 'can_view_delivery_companies',
        'Delivery Rates': 'can_view_delivery_rates',
        Customers: 'can_view_customers',
        Orders: 'can_view_orders',
        Shipments: 'can_view_shipments',
        Employees: 'can_view_users',
    };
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
    ].filter((item) => {
        const permission = menuPermissions[item.label];
        return !permission || props.auth?.[permission] === true;
    });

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
                                Shipments: '/shipments',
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

                        <div className="ms-auto flex flex-wrap items-center gap-2 sm:gap-3">
                            <span aria-hidden="true" className="text-gray-300 dark:text-gray-700">|</span>
                            <button type="button" onClick={switchLanguage} className="rounded-lg px-2 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800">{locale === 'ar' ? 'English' : 'العربية'}</button>

                            <span aria-hidden="true" className="text-gray-300 dark:text-gray-700">|</span>
                            <button type="button" onClick={toggleDarkMode} aria-label={t(isDarkMode ? 'Light Mode' : 'Dark Mode')} title={t(isDarkMode ? 'Light Mode' : 'Dark Mode')} className="inline-flex items-center gap-2 rounded-lg px-2 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800">
                                {isDarkMode ? <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" className="h-5 w-5"><circle cx="12" cy="12" r="4" /><path strokeLinecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42" /></svg> : <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" className="h-5 w-5"><path strokeLinecap="round" strokeLinejoin="round" d="M20.5 15.5A8.5 8.5 0 018.5 3.5a8.5 8.5 0 1012 12z" /></svg>}
                                <span className="hidden sm:inline">{t(isDarkMode ? 'Light Mode' : 'Dark Mode')}</span>
                            </button>
                            {user && (
                                <details className="group relative">
                                    <summary className="flex cursor-pointer list-none items-center gap-2 rounded-lg px-2 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-100 hover:text-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 dark:text-gray-200 dark:hover:bg-gray-800 dark:hover:text-blue-300 [&::-webkit-details-marker]:hidden" aria-label={t('User menu')}>
                                        <span className="max-w-40 truncate">{user.username}</span>
                                        <svg viewBox="0 0 20 20" fill="currentColor" className="h-4 w-4 shrink-0 text-gray-400 transition group-open:rotate-180"><path fillRule="evenodd" d="M5.22 7.47a.75.75 0 011.06 0L10 11.19l3.72-3.72a.75.75 0 111.06 1.06l-4.25 4.25a.75.75 0 01-1.06 0L5.22 8.53a.75.75 0 010-1.06z" clipRule="evenodd" /></svg>
                                    </summary>
                                    <div className="absolute end-0 top-full z-30 mt-2 w-56 overflow-hidden rounded-2xl border border-gray-200 bg-white p-2 shadow-xl ring-1 ring-black/5 dark:border-gray-700 dark:bg-gray-900 dark:ring-white/10">
                                        <div className="border-b border-gray-100 px-3 py-2.5 dark:border-gray-800"><p className="truncate text-sm font-semibold text-gray-900 dark:text-white">{user.username}</p></div>
                                        <Link href="/account/password" className={`mt-2 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition ${currentUrl.startsWith('/account/password') ? 'bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300' : 'text-gray-700 hover:bg-gray-50 hover:text-blue-700 dark:text-gray-200 dark:hover:bg-gray-800'}`}>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" className="h-5 w-5 shrink-0"><rect x="4" y="10" width="16" height="11" rx="2" /><path strokeLinecap="round" strokeLinejoin="round" d="M8 10V7a4 4 0 118 0v3" /></svg>
                                            <span>{t('Change Password')}</span>
                                        </Link>
                                        <button type="button" onClick={() => router.post('/logout')} className="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-start text-sm font-medium text-red-600 transition hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950/40">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" className="h-5 w-5 shrink-0"><path strokeLinecap="round" strokeLinejoin="round" d="M10 17l5-5-5-5m5 5H3m9-9h6a2 2 0 012 2v14a2 2 0 01-2 2h-6" /></svg>
                                            <span>{t('Logout')}</span>
                                        </button>
                                    </div>
                                </details>
                            )}
                        </div>
                    </header>

                    <section className="p-4 sm:p-6">
                        {flash?.success && (
                            <div className="mb-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-300" role="status">
                                {t(flash.success)}
                            </div>
                        )}
                        {flash?.error && (
                            <div className="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-300" role="alert">
                                {t(flash.error)}
                            </div>
                        )}
                        {children}
                    </section>
                </main>
            </div>
        </>
    );
}
