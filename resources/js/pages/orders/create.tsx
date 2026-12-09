import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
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
}

interface Product {
    id: number;
    name: string;
    sku: string;
    selling_price: string;
}

interface OrderItem {
    product_id: number | '';
    quantity: number;
    unit_price: number;
    discount_amount: number;
}

interface OrderFormData {
    customer_id: number | null;
    customer_name: string;
    customer_phone: string;
    customer_alternate_phone: string;
    province: string;
    city: string;
    address: string;
    channel: string;
    notes: string;
    discount_total: number;
    delivery_fee: number;
    items: OrderItem[];
}

interface Props {
    customers: Customer[];
    products: Product[];
}

export default function OrderCreate({ customers, products }: Props) {
    const { t } = useTranslation();

    const [customerMode, setCustomerMode] = useState<'existing' | 'new'>(
        'existing',
    );

    const { data, setData, post, processing, errors } =
        useForm<OrderFormData>({
            customer_id: null,
            customer_name: '',
            customer_phone: '',
            customer_alternate_phone: '',
            province: '',
            city: '',
            address: '',
            channel: 'manual',
            notes: '',
            discount_total: 0,
            delivery_fee: 0,
            items: [
                {
                    product_id: '',
                    quantity: 1,
                    unit_price: 0,
                    discount_amount: 0,
                },
            ],
        });

    const inputClass =
        'w-full rounded-lg border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-900 dark:text-white';

    const labelClass =
        'mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300';

    const formatPrice = (price: number) =>
        `${price.toLocaleString()} د.ع`;

    const subtotal = data.items.reduce(
        (sum, item) => sum + item.quantity * item.unit_price,
        0,
    );

    const itemsDiscount = data.items.reduce(
        (sum, item) => sum + item.discount_amount,
        0,
    );

    const totalDiscount = itemsDiscount + data.discount_total;

    const grandTotal =
        subtotal - totalDiscount + data.delivery_fee;

    const handleCustomerChange = (customerId: string) => {
        const customer = customers.find(
            (item) => item.id === Number(customerId),
        );

        setData({
            ...data,
            customer_id: customer?.id ?? null,
            customer_name: customer?.name ?? '',
            customer_phone: customer?.phone ?? '',
            customer_alternate_phone: customer?.alternate_phone ?? '',
            province: customer?.province ?? '',
            city: customer?.city ?? '',
            address: customer?.address ?? '',
        });
    };

    const handleCustomerModeChange = (
        mode: 'existing' | 'new',
    ) => {
        setCustomerMode(mode);

        setData({
            ...data,
            customer_id: null,
            customer_name: '',
            customer_phone: '',
            customer_alternate_phone: '',
            province: '',
            city: '',
            address: '',
        });
    };

    const updateItem = (
        index: number,
        field: keyof OrderItem,
        value: number | '',
    ) => {
        const updatedItems = [...data.items];

        updatedItems[index] = {
            ...updatedItems[index],
            [field]: value,
        };

        setData('items', updatedItems);
    };

    const selectProduct = (
        index: number,
        productId: string,
    ) => {
        const product = products.find(
            (item) => item.id === Number(productId),
        );

        const updatedItems = [...data.items];

        updatedItems[index] = {
            ...updatedItems[index],
            product_id: product?.id ?? '',
            unit_price: product
                ? Number(product.selling_price)
                : 0,
        };

        setData('items', updatedItems);
    };

    const addItem = () => {
        setData('items', [
            ...data.items,
            {
                product_id: '',
                quantity: 1,
                unit_price: 0,
                discount_amount: 0,
            },
        ]);
    };

    const removeItem = (index: number) => {
        if (data.items.length === 1) return;

        setData(
            'items',
            data.items.filter((_, itemIndex) => itemIndex !== index),
        );
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        post('/orders');
    };

    return (
        <AppLayout title={t('Create Order')}>
            <Head title={t('Create Order')} />

            <div className="mb-6">
                <Link
                    href="/dashboard"
                    className="text-sm text-blue-600 hover:underline dark:text-blue-400"
                >
                    ← {t('Back to Dashboard')}
                </Link>

                <h1 className="mt-3 text-2xl font-bold text-gray-900 dark:text-white">
                    {t('Create Order')}
                </h1>

                <p className="mt-1 text-sm text-gray-500">
                    {t('Create a new customer order')}
                </p>
            </div>

            <form onSubmit={handleSubmit} className="space-y-6">

                {/* Customer Information */}
                <div className="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">

                    <h2 className="mb-5 text-lg font-semibold text-gray-900 dark:text-white">
                        {t('Customer Information')}
                    </h2>

                    <div className="mb-5 flex flex-wrap gap-3">

                        <button
                            type="button"
                            onClick={() =>
                                handleCustomerModeChange('existing')
                            }
                            className={`rounded-lg px-4 py-2 text-sm font-medium ${
                                customerMode === 'existing'
                                    ? 'bg-blue-600 text-white'
                                    : 'border border-gray-300 text-gray-700 dark:border-gray-700 dark:text-gray-300'
                            }`}
                        >
                            {t('Existing Customer')}
                        </button>

                        <button
                            type="button"
                            onClick={() =>
                                handleCustomerModeChange('new')
                            }
                            className={`rounded-lg px-4 py-2 text-sm font-medium ${
                                customerMode === 'new'
                                    ? 'bg-blue-600 text-white'
                                    : 'border border-gray-300 text-gray-700 dark:border-gray-700 dark:text-gray-300'
                            }`}
                        >
                            {t('New Customer')}
                        </button>

                    </div>

                    {customerMode === 'existing' && (
                        <div className="mb-5">
                            <label className={labelClass}>
                                {t('Select Customer')} *
                            </label>

                            <select
                                value={data.customer_id ?? ''}
                                onChange={(e) =>
                                    handleCustomerChange(e.target.value)
                                }
                                className={inputClass}
                                required
                            >
                                <option value="">
                                    {t('Choose Customer')}
                                </option>

                                {customers.map((customer) => (
                                    <option
                                        key={customer.id}
                                        value={customer.id}
                                    >
                                        {customer.name} - {customer.phone}
                                    </option>
                                ))}
                            </select>

                            {errors.customer_id && (
                                <p className="mt-1 text-sm text-red-600">
                                    {errors.customer_id}
                                </p>
                            )}
                        </div>
                    )}

                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2">

                        {customerMode === 'new' && (
                            <>
                                <div>
                                    <label className={labelClass}>
                                        {t('Customer Name')} *
                                    </label>

                                    <input
                                        type="text"
                                        value={data.customer_name}
                                        onChange={(e) =>
                                            setData(
                                                'customer_name',
                                                e.target.value,
                                            )
                                        }
                                        className={inputClass}
                                        required
                                    />

                                    {errors.customer_name && (
                                        <p className="mt-1 text-sm text-red-600">
                                            {errors.customer_name}
                                        </p>
                                    )}
                                </div>

                                <div>
                                    <label className={labelClass}>
                                        {t('Phone')} *
                                    </label>

                                    <input
                                        type="text"
                                        value={data.customer_phone}
                                        onChange={(e) =>
                                            setData(
                                                'customer_phone',
                                                e.target.value,
                                            )
                                        }
                                        className={inputClass}
                                        required
                                    />

                                    {errors.customer_phone && (
                                        <p className="mt-1 text-sm text-red-600">
                                            {errors.customer_phone}
                                        </p>
                                    )}
                                </div>
                            </>
                        )}

                        <div>
                            <label className={labelClass}>
                                {t('Alternate Phone')}
                            </label>

                            <input
                                type="text"
                                value={data.customer_alternate_phone}
                                onChange={(e) =>
                                    setData(
                                        'customer_alternate_phone',
                                        e.target.value,
                                    )
                                }
                                className={inputClass}
                            />
                        </div>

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
                        </div>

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
                        </div>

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
                        </div>

                    </div>
                </div>

                {/* Order Information */}
                <div className="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">

                    <h2 className="mb-5 text-lg font-semibold text-gray-900 dark:text-white">
                        {t('Order Information')}
                    </h2>

                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2">

                        <div>
                            <label className={labelClass}>
                                {t('Order Channel')}
                            </label>

                            <select
                                value={data.channel}
                                onChange={(e) =>
                                    setData('channel', e.target.value)
                                }
                                className={inputClass}
                            >
                                <option value="manual">
                                    {t('Manual')}
                                </option>

                                <option value="whatsapp">
                                    WhatsApp
                                </option>

                                <option value="instagram">
                                    Instagram
                                </option>

                                <option value="store">
                                    {t('Online Store')}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label className={labelClass}>
                                {t('Delivery Fee')}
                            </label>

                            <input
                                type="number"
                                min="0"
                                value={data.delivery_fee}
                                onChange={(e) =>
                                    setData(
                                        'delivery_fee',
                                        Number(e.target.value),
                                    )
                                }
                                className={inputClass}
                            />
                        </div>

                    </div>
                </div>

                {/* Products */}
                <div className="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">

                    <div className="mb-5 flex items-center justify-between">

                        <h2 className="text-lg font-semibold text-gray-900 dark:text-white">
                            {t('Order Products')}
                        </h2>

                        <button
                            type="button"
                            onClick={addItem}
                            className="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"
                        >
                            + {t('Add Product')}
                        </button>

                    </div>

                    <div className="space-y-5">

                        {data.items.map((item, index) => (
                            <div
                                key={index}
                                className="rounded-lg border border-gray-200 p-4 dark:border-gray-700"
                            >

                                <div className="mb-4 flex items-center justify-between">

                                    <h3 className="font-medium text-gray-800 dark:text-gray-200">
                                        {t('Product')} #{index + 1}
                                    </h3>

                                    <button
                                        type="button"
                                        onClick={() => removeItem(index)}
                                        disabled={data.items.length === 1}
                                        className="text-sm text-red-600 hover:text-red-700 disabled:opacity-30"
                                    >
                                        {t('Remove')}
                                    </button>

                                </div>

                                <div className="grid grid-cols-1 gap-4 md:grid-cols-4">

                                    <div className="md:col-span-2">
                                        <label className={labelClass}>
                                            {t('Product')} *
                                        </label>

                                        <select
                                            value={item.product_id}
                                            onChange={(e) =>
                                                selectProduct(
                                                    index,
                                                    e.target.value,
                                                )
                                            }
                                            className={inputClass}
                                            required
                                        >
                                            <option value="">
                                                {t('Choose Product')}
                                            </option>

                                            {products.map((product) => (
                                                <option
                                                    key={product.id}
                                                    value={product.id}
                                                >
                                                    {product.name} ({product.sku})
                                                </option>
                                            ))}
                                        </select>
                                    </div>

                                    <div>
                                        <label className={labelClass}>
                                            {t('Quantity')}
                                        </label>

                                        <input
                                            type="number"
                                            min="0.001"
                                            step="0.001"
                                            value={item.quantity}
                                            onChange={(e) =>
                                                updateItem(
                                                    index,
                                                    'quantity',
                                                    Number(e.target.value),
                                                )
                                            }
                                            className={inputClass}
                                            required
                                        />
                                    </div>

                                    <div>
                                        <label className={labelClass}>
                                            {t('Unit Price')}
                                        </label>

                                        <input
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            value={item.unit_price}
                                            onChange={(e) =>
                                                updateItem(
                                                    index,
                                                    'unit_price',
                                                    Number(e.target.value),
                                                )
                                            }
                                            className={inputClass}
                                            required
                                        />
                                    </div>

                                    <div>
                                        <label className={labelClass}>
                                            {t('Item Discount')}
                                        </label>

                                        <input
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            value={item.discount_amount}
                                            onChange={(e) =>
                                                updateItem(
                                                    index,
                                                    'discount_amount',
                                                    Number(e.target.value),
                                                )
                                            }
                                            className={inputClass}
                                        />
                                    </div>

                                    <div className="flex items-end">
                                        <div>
                                            <p className="text-xs text-gray-500">
                                                {t('Line Total')}
                                            </p>

                                            <p className="mt-1 font-semibold text-gray-900 dark:text-white">
                                                {formatPrice(
                                                    item.quantity *
                                                        item.unit_price -
                                                        item.discount_amount,
                                                )}
                                            </p>
                                        </div>
                                    </div>

                                </div>

                            </div>
                        ))}

                    </div>

                    {errors.items && (
                        <p className="mt-3 text-sm text-red-600">
                            {errors.items}
                        </p>
                    )}

                </div>

                {/* Notes and Summary */}
                <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">

                    <div className="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">

                        <h2 className="mb-5 text-lg font-semibold text-gray-900 dark:text-white">
                            {t('Additional Information')}
                        </h2>

                        <label className={labelClass}>
                            {t('Notes')}
                        </label>

                        <textarea
                            rows={5}
                            value={data.notes}
                            onChange={(e) =>
                                setData('notes', e.target.value)
                            }
                            className={inputClass}
                        />

                    </div>

                    <div className="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">

                        <h2 className="mb-5 text-lg font-semibold text-gray-900 dark:text-white">
                            {t('Order Summary')}
                        </h2>

                        <div className="space-y-4">

                            <div className="flex justify-between text-sm text-gray-600 dark:text-gray-300">
                                <span>{t('Subtotal')}</span>
                                <span>{formatPrice(subtotal)}</span>
                            </div>

                            <div className="flex justify-between text-sm text-gray-600 dark:text-gray-300">
                                <span>{t('Items Discount')}</span>
                                <span>{formatPrice(itemsDiscount)}</span>
                            </div>

                            <div>
                                <label className={labelClass}>
                                    {t('Order Discount')}
                                </label>

                                <input
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    value={data.discount_total}
                                    onChange={(e) =>
                                        setData(
                                            'discount_total',
                                            Number(e.target.value),
                                        )
                                    }
                                    className={inputClass}
                                />
                            </div>

                            <div className="flex justify-between text-sm text-gray-600 dark:text-gray-300">
                                <span>{t('Delivery Fee')}</span>
                                <span>{formatPrice(data.delivery_fee)}</span>
                            </div>

                            <div className="border-t border-gray-200 pt-4 dark:border-gray-700">

                                <div className="flex justify-between text-lg font-bold text-gray-900 dark:text-white">
                                    <span>{t('Grand Total')}</span>

                                    <span className="text-blue-600 dark:text-blue-400">
                                        {formatPrice(grandTotal)}
                                    </span>
                                </div>

                            </div>

                        </div>

                    </div>

                </div>

                {/* Actions */}
                <div className="flex items-center justify-end gap-3">

                    <Link
                        href="/dashboard"
                        className="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                    >
                        {t('Cancel')}
                    </Link>

                    <button
                        type="submit"
                        disabled={
                            processing ||
                            grandTotal < 0 ||
                            (customerMode === 'existing' &&
                                !data.customer_id)
                        }
                        className="rounded-lg bg-blue-600 px-6 py-2.5 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                    >
                        {processing
                            ? t('Saving...')
                            : t('Create Order')}
                    </button>

                </div>

            </form>
        </AppLayout>
    );
}