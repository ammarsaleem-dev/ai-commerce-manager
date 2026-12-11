import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '../../layouts/app-layout';
import { useTranslation } from '../../hooks/use-translation';

interface DeliveryCompanyOption {
    id: number;
    name: string;
    is_active: boolean;
}

interface DeliveryRateFormProps {
    deliveryCompanies: DeliveryCompanyOption[];
}

export default function DeliveryRateCreate({ deliveryCompanies }: DeliveryRateFormProps) {
    const { t } = useTranslation();
    const { data, setData, post, processing, errors } = useForm({
        delivery_company_id: deliveryCompanies[0]?.id.toString() ?? '',
        province: '',
        city: '',
        fee: '',
        is_active: true,
    });

    const handleSubmit = (event: React.FormEvent) => {
        event.preventDefault();
        post('/delivery-rates');
    };

    const inputClass = 'w-full rounded-lg border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-900 dark:text-white';
    const labelClass = 'mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300';

    return (
        <AppLayout title={t('Add Delivery Rate')}>
            <Head title={t('Add Delivery Rate')} />
            <div className="mb-6">
                <Link href="/delivery-rates" className="text-sm text-blue-600 hover:underline dark:text-blue-400">
                    ← {t('Back to Delivery Rates')}
                </Link>
                <h1 className="mt-3 text-2xl font-bold text-gray-900 dark:text-white">{t('Add Delivery Rate')}</h1>
                <p className="mt-1 text-sm text-gray-500">{t('Enter delivery rate information')}</p>
            </div>

            {deliveryCompanies.length === 0 ? (
                <div className="rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200">
                    {t('No delivery companies found')}. <Link href="/delivery-companies/create" className="font-semibold underline">{t('Add Delivery Company')}</Link>
                </div>
            ) : (
                <form onSubmit={handleSubmit}>
                    <div className="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                        <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <div>
                                <label className={labelClass}>{t('Delivery Company')} *</label>
                                <select value={data.delivery_company_id} onChange={(event) => setData('delivery_company_id', event.target.value)} className={inputClass} required>
                                    <option value="">{t('Select delivery company')}</option>
                                    {deliveryCompanies.map((company) => (
                                        <option key={company.id} value={company.id}>{company.name}{company.is_active ? '' : ` (${t('Inactive')})`}</option>
                                    ))}
                                </select>
                                {errors.delivery_company_id && <p className="mt-1 text-sm text-red-600">{errors.delivery_company_id}</p>}
                            </div>
                            <div>
                                <label className={labelClass}>{t('Province')} *</label>
                                <input type="text" value={data.province} onChange={(event) => setData('province', event.target.value)} className={inputClass} required maxLength={100} />
                                {errors.province && <p className="mt-1 text-sm text-red-600">{errors.province}</p>}
                            </div>
                            <div>
                                <label className={labelClass}>{t('City (optional)')}</label>
                                <input type="text" value={data.city} onChange={(event) => setData('city', event.target.value)} className={inputClass} maxLength={100} />
                                <p className="mt-1 text-xs text-gray-500">{t('Leave empty to set a default price for the entire province.')}</p>
                                {errors.city && <p className="mt-1 text-sm text-red-600">{errors.city}</p>}
                            </div>
                            <div>
                                <label className={labelClass}>{t('Fee (IQD)')} *</label>
                                <input type="number" min="0" step="1" value={data.fee} onChange={(event) => setData('fee', event.target.value)} className={inputClass} required />
                                {errors.fee && <p className="mt-1 text-sm text-red-600">{errors.fee}</p>}
                            </div>
                            <div className="md:col-span-2">
                                <label className="flex items-center gap-3 text-sm text-gray-700 dark:text-gray-300">
                                    <input type="checkbox" checked={data.is_active} onChange={(event) => setData('is_active', event.target.checked)} className="h-4 w-4 rounded border-gray-300 text-blue-600" />
                                    {t('Active')}
                                </label>
                                {errors.is_active && <p className="mt-1 text-sm text-red-600">{errors.is_active}</p>}
                            </div>
                        </div>
                        <div className="mt-8 flex items-center justify-end gap-3 border-t border-gray-200 pt-5 dark:border-gray-800">
                            <Link href="/delivery-rates" className="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800">{t('Cancel')}</Link>
                            <button type="submit" disabled={processing} className="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50">{processing ? t('Saving...') : t('Save Delivery Rate')}</button>
                        </div>
                    </div>
                </form>
            )}
        </AppLayout>
    );
}
