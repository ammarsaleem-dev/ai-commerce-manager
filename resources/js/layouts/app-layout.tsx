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
                                    <Link
                                        key={item.label}
                                        href={href}
                                        className={className}
                                    >
                                        <span>{item.icon}</span>
                                        <span>{t(item.label)}</span>
                                    </Link>
                                );
                            }

                            return (
                                <div
                                    key={item.label}
                                    className={`${className} cursor-not-allowed text-gray-400`}
                                >
                                    <span>{item.icon}</span>
                                    <span>{t(item.label)}</span>
                                </div>
                            );
                        })}
                    </nav>
                </aside>

                <main className="min-w-0 flex-1">
                    <header className="flex h-16 items-center justify-between border-b border-gray-200 bg-white px-6 dark:border-gray-800 dark:bg-gray-900">
                        <h2 className="font-semibold">{title}</h2>

                        <div className="flex items-center gap-3">
                            {user && (
                                <div className="hidden text-end sm:block">
                                    <p className="text-sm font-semibold text-gray-800 dark:text-gray-100">
                                        {user.name}
                                    </p>
                                    <p className="text-xs text-gray-500 dark:text-gray-400">
                                        @{user.username}
                                    </p>
                                </div>
                            )}

                            <Link
                                href="/account/password"
                                className="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"
                            >
                                {t('Change Password')}
                            </Link>

                            <button
                                type="button"
                                onClick={() => router.post('/logout')}
                                className="rounded-lg border border-red-200 px-3 py-2 text-sm font-medium text-red-600 transition hover:bg-red-50 dark:border-red-900 dark:text-red-400 dark:hover:bg-red-950"
                            >
                                {t('Logout')}
                            </button>

                            <button
                                type="button"
                                onClick={switchLanguage}
                                className="rounded-lg border border-gray-300 px-4 py-2 text-sm hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800"
                            >
                                {locale === 'ar' ? 'English' : 'العربية'}
                            </button>
                        </div>
                    </header>

                    <section className="p-6">
                        {flash?.success && (
                            <div className="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-300" role="status">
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