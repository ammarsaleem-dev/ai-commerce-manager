import AppLayout from '../layouts/app-layout';
import { useTranslation } from '../hooks/use-translation';

interface DashboardProps {
    stats: {
        products: number;
        categories: number;
        orders: number;
        customers: number;
        suppliers: number;
    };
}

export default function Dashboard({ stats }: DashboardProps) {
    const { t } = useTranslation();

    const cards = [
        { title: 'Products', value: stats.products, icon: '📦' },
        { title: 'Categories', value: stats.categories, icon: '🗂️' },
        { title: 'Orders', value: stats.orders, icon: '🛒' },
        { title: 'Customers', value: stats.customers, icon: '👥' },
        { title: 'Suppliers', value: stats.suppliers, icon: '🏭' },
    ];

    return (
        <AppLayout title={t('Dashboard')}>
            <div className="mb-6">
                <h1 className="text-2xl font-bold">
                    {t('Welcome')}
                </h1>

                <p className="mt-2 text-gray-500">
                    AI Commerce Manager
                </p>
            </div>

            <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-5">
                {cards.map((card) => (
                    <div
                        key={card.title}
                        className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition-all duration-200 hover:-translate-y-1 hover:shadow-md dark:border-gray-800 dark:bg-gray-900"
                    >
                        <div className="mb-4 text-3xl">
                            {card.icon}
                        </div>

                        <p className="text-sm text-gray-500">
                            {t(card.title)}
                        </p>

                        <p className="mt-2 text-2xl font-bold">
                            {card.value.toLocaleString()}
                        </p>
                    </div>
                ))}
            </div>
        </AppLayout>
    );
}