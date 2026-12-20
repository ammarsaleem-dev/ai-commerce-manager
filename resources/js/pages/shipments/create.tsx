import { Head, Link, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../../layouts/app-layout';
import { useTranslation } from '../../hooks/use-translation';

interface Order {
    id: number;
    order_number: string;
    customer_name: string;
    customer_phone: string;
    province: string | null;
    city: string | null;
    address: string | null;
    grand_total: string;
}

interface DeliveryCompany {
    id: number;
    name: string;
}

interface DeliveryRate {
    id: number;
    delivery_company_id: number;
    province: string;
    city: string;
    fee: number;
}

interface Props {
    order: Order;
    deliveryCompanies: DeliveryCompany[];
    deliveryRates: DeliveryRate[];
}

export default function ShipmentCreate({ order, deliveryCompanies, deliveryRates }: Props) {
    const { t } = useTranslation();
    const auth = (usePage().props as { auth?: { can_delivery_companies_create?: boolean } }).auth;
    const canCreateDeliveryCompanies = Boolean(auth?.can_delivery_companies_create);
    const { data, setData, post, processing, errors } = useForm({
        delivery_company_id: deliveryCompanies[0]?.id.toString() ?? '',
        tracking_number: '',
        cod_amount: order.grand_total,
        shipping_fee: '',
        notes: '',
    });

    const selectedCompanyId = Number(data.delivery_company_id);
    const selectedRate =
        deliveryRates.find((rate) => rate.delivery_company_id === selectedCompanyId && rate.city === order.city) ??
        deliveryRates.find((rate) => rate.delivery_company_id === selectedCompanyId && rate.city === '');

    const handleSubmit = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post(`/orders/${order.id}/shipments`, { preserveScroll: true });
    };

    const inputClass = 'w-full rounded-lg border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-900 dark:text-white';
    const labelClass = 'mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300';
    const money = (value: string | number) => `${Number(value).toLocaleString()} د.ع`;

    return (
        <AppLayout title={t('Create Shipment')}>
            <Head title={t('Create Shipment')} />
            <div className="mb-6">
                <Link href={`/orders/${order.id}`} className="text-sm text-blue-600 hover:underline dark:text-blue-400">
                    ← {t('Back to Order')}
                </Link>
                <h1 className="mt-3 text-2xl font-bold text-gray-900 dark:text-white">{t('Create Shipment')}</h1>
                <p className="mt-1 text-sm text-gray-500">{order.order_number} · {order.customer_name}</p>
            </div>

            <form onSubmit={handleSubmit} className="space-y-6">
                <section className="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <h2 className="mb-4 text-lg font-semibold text-gray-900 dark:text-white">{t('Recipient Information')}</h2>
                    <div className="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                        <div><p className="text-gray-500">{t('Customer')}</p><p className="mt-1 font-medium text-gray-900 dark:text-white">{order.customer_name}</p></div>
                        <div><p className="text-gray-500">{t('Phone')}</p><p className="mt-1 font-medium text-gray-900 dark:text-white">{order.customer_phone}</p></div>
                        <div><p className="text-gray-500">{t('Province')}</p><p className="mt-1 font-medium text-gray-900 dark:text-white">{order.province || '—'}</p></div>
                        <div><p className="text-gray-500">{t('City')}</p><p className="mt-1 font-medium text-gray-900 dark:text-white">{order.city || '—'}</p></div>
                        <div className="sm:col-span-2"><p className="text-gray-500">{t('Address')}</p><p className="mt-1 font-medium text-gray-900 dark:text-white">{order.address || '—'}</p></div>
                    </div>
                    <p className="mt-4 rounded-lg bg-blue-50 p-3 text-sm text-blue-800 dark:bg-blue-950 dark:text-blue-200">
                        {t('Recipient details will be saved as a snapshot from this order.')}
                    </p>
                </section>

                <section className="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <h2 className="mb-4 text-lg font-semibold text-gray-900 dark:text-white">{t('Shipment Information')}</h2>
                    {deliveryCompanies.length === 0 ? (
                        <div className="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200">
                            {t('No active delivery companies available')}. {canCreateDeliveryCompanies && <Link href="/delivery-companies/create" className="font-semibold underline">{t('Add Delivery Company')}</Link>}
                        </div>
                    ) : (
                        <>
                            <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                                <div>
                                    <label className={labelClass}>{t('Delivery Company')} *</label>
                                    <select required value={data.delivery_company_id} onChange={(event) => setData('delivery_company_id', event.target.value)} className={inputClass}>
                                        {deliveryCompanies.map((company) => <option key={company.id} value={company.id}>{company.name}</option>)}
                                    </select>
                                    {errors.delivery_company_id && <p className="mt-1 text-sm text-red-600">{errors.delivery_company_id}</p>}
                                </div>
                                <div>
                                    <label className={labelClass}>{t('Tracking Number')}</label>
                                    <input value={data.tracking_number} onChange={(event) => setData('tracking_number', event.target.value)} className={inputClass} maxLength={255} />
                                    {errors.tracking_number && <p className="mt-1 text-sm text-red-600">{errors.tracking_number}</p>}
                                </div>
                                <div>
                                    <label className={labelClass}>{t('COD Amount (IQD)')} *</label>
                                    <input type="number" min="0" step="0.01" required value={data.cod_amount} onChange={(event) => setData('cod_amount', event.target.value)} className={inputClass} />
                                    <p className="mt-1 text-xs text-gray-500">{t('Defaults to the order grand total.')}</p>
                                    {errors.cod_amount && <p className="mt-1 text-sm text-red-600">{errors.cod_amount}</p>}
                                </div>
                                <div>
                                    <label className={labelClass}>{t('Shipping Fee (IQD)')}</label>
                                    <input type="number" min="0" step="1" value={selectedRate ? String(selectedRate.fee) : data.shipping_fee} onChange={(event) => setData('shipping_fee', event.target.value)} readOnly={Boolean(selectedRate)} required={!selectedRate} className={inputClass} />
                                    {selectedRate ? (
                                        <p className="mt-1 text-xs text-green-600">{t('Applied delivery rate')}: {money(selectedRate.fee)}</p>
                                    ) : (
                                        <p className="mt-1 text-xs text-amber-600">{t('No matching rate found. Enter the shipping fee manually.')}</p>
                                    )}
                                    {errors.shipping_fee && <p className="mt-1 text-sm text-red-600">{errors.shipping_fee}</p>}
                                </div>
                                <div className="md:col-span-2">
                                    <label className={labelClass}>{t('Notes')}</label>
                                    <textarea rows={3} maxLength={2000} value={data.notes} onChange={(event) => setData('notes', event.target.value)} className={inputClass} />
                                    {errors.notes && <p className="mt-1 text-sm text-red-600">{errors.notes}</p>}
                                </div>
                            </div>
                            <div className="mt-8 flex items-center justify-end gap-3 border-t border-gray-200 pt-5 dark:border-gray-800">
                                <Link href={`/orders/${order.id}`} className="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800">{t('Cancel')}</Link>
                                <button type="submit" disabled={processing} className="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">{processing ? t('Saving...') : t('Create Shipment')}</button>
                            </div>
                        </>
                    )}
                </section>
            </form>
        </AppLayout>
    );
}
