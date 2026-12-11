import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '../../layouts/app-layout';
import { useTranslation } from '../../hooks/use-translation';

interface DeliveryCompany {
    id: number;
    name: string;
    phone: string | null;
    email: string | null;
    contact_person: string | null;
    address: string | null;
    notes: string | null;
    is_active: boolean;
}

interface EditDeliveryCompanyProps {
    deliveryCompany: DeliveryCompany;
}

export default function DeliveryCompanyEdit({ deliveryCompany }: EditDeliveryCompanyProps) {
    const { t } = useTranslation();

    const { data, setData, put, processing, errors } = useForm({
        name: deliveryCompany.name,
        phone: deliveryCompany.phone ?? '',
        email: deliveryCompany.email ?? '',
        contact_person: deliveryCompany.contact_person ?? '',
        address: deliveryCompany.address ?? '',
        notes: deliveryCompany.notes ?? '',
        is_active: deliveryCompany.is_active,
    });

    const handleSubmit = (event: React.FormEvent) => {
        event.preventDefault();
        put(`/delivery-companies/${deliveryCompany.id}`);
    };

    const inputClass =
        'w-full rounded-lg border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-900 dark:text-white';
    const labelClass =
        'mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300';

    return (
        <AppLayout title={t('Edit Delivery Company')}>
            <Head title={t('Edit Delivery Company')} />

            <div className="mb-6">
                <Link
                    href="/delivery-companies"
                    className="text-sm text-blue-600 hover:underline dark:text-blue-400"
                >
                    ← {t('Back to Delivery Companies')}
                </Link>
                <h1 className="mt-3 text-2xl font-bold text-gray-900 dark:text-white">
                    {t('Edit Delivery Company')}
                </h1>
                <p className="mt-1 text-sm text-gray-500">{deliveryCompany.name}</p>
            </div>

            <form onSubmit={handleSubmit}>
                <div className="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                        <div>
                            <label className={labelClass}>{t('Delivery Company Name')} *</label>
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
                            <label className={labelClass}>{t('Phone')}</label>
                            <input
                                type="text"
                                value={data.phone}
                                onChange={(event) => setData('phone', event.target.value)}
                                className={inputClass}
                            />
                            {errors.phone && <p className="mt-1 text-sm text-red-600">{errors.phone}</p>}
                        </div>

                        <div>
                            <label className={labelClass}>{t('Email')}</label>
                            <input
                                type="email"
                                value={data.email}
                                onChange={(event) => setData('email', event.target.value)}
                                className={inputClass}
                            />
                            {errors.email && <p className="mt-1 text-sm text-red-600">{errors.email}</p>}
                        </div>

                        <div>
                            <label className={labelClass}>{t('Contact Person')}</label>
                            <input
                                type="text"
                                value={data.contact_person}
                                onChange={(event) => setData('contact_person', event.target.value)}
                                className={inputClass}
                            />
                            {errors.contact_person && <p className="mt-1 text-sm text-red-600">{errors.contact_person}</p>}
                        </div>

                        <div className="md:col-span-2">
                            <label className={labelClass}>{t('Address')}</label>
                            <input
                                type="text"
                                value={data.address}
                                onChange={(event) => setData('address', event.target.value)}
                                className={inputClass}
                            />
                            {errors.address && <p className="mt-1 text-sm text-red-600">{errors.address}</p>}
                        </div>

                        <div className="md:col-span-2">
                            <label className={labelClass}>{t('Notes')}</label>
                            <textarea
                                rows={4}
                                value={data.notes}
                                onChange={(event) => setData('notes', event.target.value)}
                                className={inputClass}
                            />
                            {errors.notes && <p className="mt-1 text-sm text-red-600">{errors.notes}</p>}
                        </div>

                        <div className="md:col-span-2">
                            <label className="flex items-center gap-3 text-sm text-gray-700 dark:text-gray-300">
                                <input
                                    type="checkbox"
                                    checked={data.is_active}
                                    onChange={(event) => setData('is_active', event.target.checked)}
                                    className="h-4 w-4 rounded border-gray-300 text-blue-600"
                                />
                                {t('Active')}
                            </label>
                        </div>
                    </div>

                    <div className="mt-8 flex items-center justify-end gap-3 border-t border-gray-200 pt-5 dark:border-gray-800">
                        <Link
                            href="/delivery-companies"
                            className="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                        >
                            {t('Cancel')}
                        </Link>
                        <button
                            type="submit"
                            disabled={processing}
                            className="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                        >
                            {processing ? t('Saving...') : t('Update Delivery Company')}
                        </button>
                    </div>
                </div>
            </form>
        </AppLayout>
    );
}
