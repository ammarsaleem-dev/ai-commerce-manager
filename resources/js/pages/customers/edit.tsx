import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '../../layouts/app-layout';
import { useTranslation } from '../../hooks/use-translation';

interface Customer {
    id: number;
    name: string;
    phone: string;
    alternate_phone: string | null;
    province: string | null;
    city: string | null;
    address: string | null;
    notes: string | null;
    is_active: boolean;
}

interface EditCustomerProps {
    customer: Customer;
}

export default function CustomerEdit({ customer }: EditCustomerProps) {
    const { t } = useTranslation();

    const { data, setData, put, processing, errors } = useForm({
        name: customer.name,
        phone: customer.phone ?? '',
        alternate_phone: customer.alternate_phone ?? '',
        province: customer.province ?? '',
        city: customer.city ?? '',
        address: customer.address ?? '',
        notes: customer.notes ?? '',
        is_active: customer.is_active,
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        put(`/customers/${customer.id}`);
    };

    const inputClass =
        'w-full rounded-lg border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-900 dark:text-white';

    const labelClass =
        'mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300';

    return (
        <AppLayout title={t('Edit Customer')}>
            <Head title={t('Edit Customer')} />

            <div className="mb-6">
                <Link
                    href="/customers"
                    className="text-sm text-blue-600 hover:underline dark:text-blue-400"
                >
                    ← {t('Back to Customers')}
                </Link>

                <h1 className="mt-3 text-2xl font-bold text-gray-900 dark:text-white">
                    {t('Edit Customer')}
                </h1>

                <p className="mt-1 text-sm text-gray-500">
                    {customer.name}
                </p>
            </div>

            <form onSubmit={handleSubmit} className="w-full">
                <div className="w-full rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                        {/* Customer Name */}
                        <div>
                            <label className={labelClass}>
                                {t('Customer Name')} *
                            </label>

                            <input
                                type="text"
                                value={data.name}
                                onChange={(e) =>
                                    setData('name', e.target.value)
                                }
                                className={inputClass}
                                required
                            />

                            {errors.name && (
                                <p className="mt-1 text-sm text-red-600">
                                    {errors.name}
                                </p>
                            )}
                        </div>

                        {/* Phone */}
                        <div>
                            <label className={labelClass}>
                                {t('Phone')} *
                            </label>

                            <input
                                type="text"
                                value={data.phone}
                                onChange={(e) =>
                                    setData('phone', e.target.value)
                                }
                                className={inputClass}
                                required
                            />

                            {errors.phone && (
                                <p className="mt-1 text-sm text-red-600">
                                    {errors.phone}
                                </p>
                            )}
                        </div>

                        {/* Alternate Phone */}
                        <div>
                            <label className={labelClass}>
                                {t('Alternate Phone')}
                            </label>

                            <input
                                type="text"
                                value={data.alternate_phone}
                                onChange={(e) =>
                                    setData('alternate_phone', e.target.value)
                                }
                                className={inputClass}
                            />

                            {errors.alternate_phone && (
                                <p className="mt-1 text-sm text-red-600">
                                    {errors.alternate_phone}
                                </p>
                            )}
                        </div>

                        {/* Province */}
                        <div>
                            <label className={labelClass}>
                                {t('Province')}
                            </label>

                            <input
                                type="text"
                                value={data.province}
                                onChange={(e) =>
                                    setData('province', e.target.value)
                                }
                                className={inputClass}
                            />

                            {errors.province && (
                                <p className="mt-1 text-sm text-red-600">
                                    {errors.province}
                                </p>
                            )}
                        </div>

                        {/* City */}
                        <div>
                            <label className={labelClass}>
                                {t('City')}
                            </label>

                            <input
                                type="text"
                                value={data.city}
                                onChange={(e) =>
                                    setData('city', e.target.value)
                                }
                                className={inputClass}
                            />

                            {errors.city && (
                                <p className="mt-1 text-sm text-red-600">
                                    {errors.city}
                                </p>
                            )}
                        </div>

                        {/* Address */}
                        <div>
                            <label className={labelClass}>
                                {t('Address')}
                            </label>

                            <input
                                type="text"
                                value={data.address}
                                onChange={(e) =>
                                    setData('address', e.target.value)
                                }
                                className={inputClass}
                            />

                            {errors.address && (
                                <p className="mt-1 text-sm text-red-600">
                                    {errors.address}
                                </p>
                            )}
                        </div>

                        {/* Notes */}
                        <div className="md:col-span-2">
                            <label className={labelClass}>
                                {t('Notes')}
                            </label>

                            <textarea
                                rows={4}
                                value={data.notes}
                                onChange={(e) =>
                                    setData('notes', e.target.value)
                                }
                                className={inputClass}
                            />

                            {errors.notes && (
                                <p className="mt-1 text-sm text-red-600">
                                    {errors.notes}
                                </p>
                            )}
                        </div>

                        {/* Active */}
                        <div className="md:col-span-2">
                            <label className="flex items-center gap-3 text-sm text-gray-700 dark:text-gray-300">
                                <input
                                    type="checkbox"
                                    checked={data.is_active}
                                    onChange={(e) =>
                                        setData('is_active', e.target.checked)
                                    }
                                    className="h-4 w-4 rounded border-gray-300 text-blue-600"
                                />

                                {t('Active')}
                            </label>
                        </div>
                    </div>

                    {/* Actions */}
                    <div className="mt-8 flex items-center justify-end gap-3 border-t border-gray-200 pt-5 dark:border-gray-800">
                        <Link
                            href="/customers"
                            className="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                        >
                            {t('Cancel')}
                        </Link>

                        <button
                            type="submit"
                            disabled={processing}
                            className="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                        >
                            {processing
                                ? t('Saving...')
                                : t('Update Customer')}
                        </button>
                    </div>
                </div>
            </form>
        </AppLayout>
    );
}